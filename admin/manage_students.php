<?php
<?php
require_once "../database/db.php";
requireRole('admin');

$message = '';
$msg_type = '';

// ── Approve ───────────────────────────────────
if (isset($_GET['approve'])) {
  $id = (int)$_GET['approve'];
  mysqli_query($conn, "UPDATE users SET status='approved' WHERE id=$id AND role='student'");
  $message = "✅ Student approved successfully.";
  $msg_type = "success";
}

// ── Reject ────────────────────────────────────
if (isset($_GET['reject'])) {
  $id = (int)$_GET['reject'];
  mysqli_query($conn, "UPDATE users SET status='rejected' WHERE id=$id AND role='student'");
  $message = "Student rejected.";
  $msg_type = "warning";
}

// ── Delete ────────────────────────────────────
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='student'");
  $message = "Student removed.";
  $msg_type = "danger";
}

// ── Add Accountant ────────────────────────────
if (isset($_POST['add_accountant'])) {
  $name  = trim($_POST['acc_name']);
  $email = trim($_POST['acc_email']);
  $pass  = hash('sha256', $_POST['acc_password']);
  $chk   = $conn->prepare("SELECT id FROM users WHERE email=?");
  $chk->bind_param("s", $email);
  $chk->execute();
  $chk->store_result();
  if ($chk->num_rows > 0) {
    $message = "Email already exists!";
    $msg_type = "danger";
  } else {
    $ins = $conn->prepare("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,'accountant','approved')");
    $ins->bind_param("sss", $name, $email, $pass);
    $ins->execute();
    $message = "✅ Accountant added.";
    $msg_type = "success";
  }
}

// ── Filter ────────────────────────────────────
$filter = $_GET['filter'] ?? 'all';
$where  = $filter === 'all' ? "" : "AND u.status='$filter'";

$students = mysqli_query(
  $conn,
  "SELECT u.id, u.full_name, u.email, u.status, u.created_at,
            s.roll_no, s.class_name, s.phone, s.guardian_name, s.guardian_email
     FROM users u JOIN students s ON u.id=s.user_id
     WHERE u.role='student' $where ORDER BY u.created_at DESC"
);

$accountants = mysqli_query(
  $conn,
  "SELECT id, full_name, email, created_at FROM users WHERE role='accountant' ORDER BY created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Students — SFMS</title>
  <link rel="stylesheet" href="/style/style.css">
</head>

<body>
  <div class="wrapper">

    <div class="sidebar">
      <div class="sidebar-brand">
        <div class="icon">🏫</div>
        <h3>SFMS</h3>
        <p>Admin Panel</p>
      </div>
      <div class="sidebar-menu">
        <div class="section-label">Main</div>
        <a href="dashboard.php"><span class="menu-icon">📊</span> Dashboard</a>
        <a href="manage_students.php" class="active"><span class="menu-icon">👨‍🎓</span> Manage Students</a>
        <a href="manage_fees.php"><span class="menu-icon">💰</span> Fee Structure</a>
        <div class="section-label">Account</div>
        <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
      </div>
    </div>

    <div class="main-content">
      <div class="topbar">
        <h4>👨‍🎓 Manage Students</h4>
        <div class="topbar-right">
          <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
          <span class="badge role-admin">Admin</span>
        </div>
      </div>

      <div class="page-content">
        <?php if ($message): ?>
          <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
        <?php endif; ?>

        <!-- Filter tabs -->
        <div class="card">
          <div class="card-header">
            <h5>👨‍🎓 Student List</h5>
            <div class="d-flex gap-10">
              <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">All</a>
              <a href="?filter=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-warning' : 'btn-secondary' ?>">Pending</a>
              <a href="?filter=approved" class="btn btn-sm <?= $filter === 'approved' ? 'btn-success' : 'btn-secondary' ?>">Approved</a>
              <a href="?filter=rejected" class="btn btn-sm <?= $filter === 'rejected' ? 'btn-danger' : 'btn-secondary' ?>">Rejected</a>
            </div>
          </div>
          <div class="card-body">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Roll No</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Class</th>
                    <th>Guardian</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (mysqli_num_rows($students) == 0): ?>
                    <tr>
                      <td colspan="7" class="text-center" style="color:#aaa;padding:20px;">No students found.</td>
                    </tr>
                  <?php else: ?>
                    <?php while ($s = mysqli_fetch_assoc($students)): ?>
                      <tr>
                        <td><strong><?= $s['roll_no'] ?></strong></td>
                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['class_name']) ?></td>
                        <td>
                          <?= htmlspecialchars($s['guardian_name']) ?><br>
                          <small style="color:#888"><?= htmlspecialchars($s['guardian_email']) ?></small>
                        </td>
                        <td>
                          <?php
                          $badges = ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger'];
                          echo "<span class='badge badge-" . ($badges[$s['status']] ?? "secondary") . "'>"
                            . ucfirst($s['status']) . "</span>";
                          ?>
                        </td>
                        <td>
                          <?php if ($s['status'] === 'pending'): ?>
                            <a href="?approve=<?= $s['id'] ?>" class="btn btn-sm btn-success"
                              onclick="return confirmAction('Approve?')">✅</a>
                            <a href="?reject=<?= $s['id'] ?>" class="btn btn-sm btn-warning"
                              onclick="return confirmAction('Reject?')">⛔</a>
                          <?php endif; ?>
                          <a href="?delete=<?= $s['id'] ?>&filter=<?= $filter ?>"
                            class="btn btn-sm btn-danger"
                            onclick="return confirmAction('Delete this student permanently?')">🗑️</a>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Add Accountant -->
        <div class="card">
          <div class="card-header">
            <h5>➕ Add Accountant</h5>
          </div>
          <div class="card-body">
            <form method="POST">
              <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:12px;align-items:end;">
                <div class="form-group" style="margin:0">
                  <label>Full Name</label>
                  <input type="text" name="acc_name" placeholder="Accountant name" required>
                </div>
                <div class="form-group" style="margin:0">
                  <label>Email</label>
                  <input type="text" name="acc_email" placeholder="accountant@email.com" required>
                </div>
                <div class="form-group" style="margin:0">
                  <label>Password</label>
                  <input type="password" name="acc_password" placeholder="Password" required>
                </div>
                <button type="submit" name="add_accountant" class="btn btn-primary">Add</button>
              </div>
            </form>

            <!-- Accountant list -->
            <div class="table-wrap" style="margin-top:18px;">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Added</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $i = 1;
                  while ($a = mysqli_fetch_assoc($accountants)): ?>
                    <tr>
                      <td><?= $i++ ?></td>
                      <td><?= htmlspecialchars($a['full_name']) ?></td>
                      <td><?= htmlspecialchars($a['email']) ?></td>
                      <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                      <td>
                        <a href="?delete=<?= $a['id'] ?>" class="btn btn-sm btn-danger"
                          onclick="return confirmAction('Remove accountant?')">🗑️ Remove</a>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
  <script src="../assets/js/main.js"></script>
</body>

</html>