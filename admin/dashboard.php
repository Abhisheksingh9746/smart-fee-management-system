<?php
<?php
require_once "../database/db.php";
requireRole('admin');

// ── Stats ─────────────────────────────────────
$total_students  = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM students"))[0];
$pending_count   = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM users WHERE status='pending' AND role='student'"))[0];
$total_payments  = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM payments"))[0];
$total_collected = mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(SUM(amount_paid),0) FROM payments"))[0];

// ── Recent payments ───────────────────────────
$recent = mysqli_query($conn,
    "SELECT p.receipt_no, p.amount_paid, p.paid_date, u.full_name, ft.name AS fee_name
     FROM payments p
     JOIN students s  ON p.student_id = s.id
     JOIN users u     ON s.user_id    = u.id
     JOIN fee_types ft ON p.fee_type_id = ft.id
     ORDER BY p.created_at DESC LIMIT 8"
);

// ── Pending approvals ─────────────────────────
$pending_list = mysqli_query($conn,
    "SELECT u.id, u.full_name, u.email, u.created_at, s.class_name
     FROM users u JOIN students s ON u.id = s.user_id
     WHERE u.status='pending' AND u.role='student'
     ORDER BY u.created_at DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — SFMS</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">

  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-brand">
      <div class="icon">🏫</div>
      <h3>SFMS</h3>
      <p>Admin Panel</p>
    </div>
    <div class="sidebar-menu">
      <div class="section-label">Main</div>
      <a href="dashboard.php" class="active"><span class="menu-icon">📊</span> Dashboard</a>
      <a href="manage_students.php"><span class="menu-icon">👨‍🎓</span> Manage Students</a>
      <a href="manage_fees.php"><span class="menu-icon">💰</span> Fee Structure</a>
      <div class="section-label">Account</div>
      <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
    </div>
    <div class="sidebar-footer">Logged in as Admin</div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="topbar">
      <h4>📊 Admin Dashboard</h4>
      <div class="topbar-right">
        <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <span class="badge role-admin">Admin</span>
      </div>
    </div>

    <div class="page-content">

      <!-- Stat Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue">👨‍🎓</div>
          <div class="stat-info">
            <h3><?= $total_students ?></h3>
            <p>Total Students</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon yellow">⏳</div>
          <div class="stat-info">
            <h3><?= $pending_count ?></h3>
            <p>Pending Approvals</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">🧾</div>
          <div class="stat-info">
            <h3><?= $total_payments ?></h3>
            <p>Total Payments</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">💵</div>
          <div class="stat-info">
            <h3>Rs. <?= number_format($total_collected) ?></h3>
            <p>Total Collected</p>
          </div>
        </div>
      </div>

      <!-- Pending Approvals -->
      <?php if(mysqli_num_rows($pending_list) > 0): ?>
      <div class="card">
        <div class="card-header">
          <h5>⏳ Pending Student Approvals</h5>
          <a href="manage_students.php" class="btn btn-sm btn-info">View All</a>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Name</th><th>Email</th><th>Class</th>
                  <th>Registered</th><th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php while($r = mysqli_fetch_assoc($pending_list)): ?>
                <tr>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['email']) ?></td>
                  <td><?= htmlspecialchars($r['class_name']) ?></td>
                  <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                  <td>
                    <a href="manage_students.php?approve=<?= $r['id'] ?>"
                       class="btn btn-sm btn-success"
                       onclick="return confirmAction('Approve this student?')">✅ Approve</a>
                    <a href="manage_students.php?reject=<?= $r['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirmAction('Reject this student?')">❌ Reject</a>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Recent Payments -->
      <div class="card">
        <div class="card-header">
          <h5>🧾 Recent Payments</h5>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Receipt No</th><th>Student</th><th>Fee Type</th>
                  <th>Amount</th><th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php if(mysqli_num_rows($recent) === 0): ?>
                  <tr><td colspan="5" class="text-center" style="color:#aaa;padding:20px;">No payments yet.</td></tr>
                <?php else: ?>
                <?php while($r = mysqli_fetch_assoc($recent)): ?>
                <tr>
                  <td><strong><?= $r['receipt_no'] ?></strong></td>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['fee_name']) ?></td>
                  <td><strong>Rs. <?= number_format($r['amount_paid']) ?></strong></td>
                  <td><?= date('M d, Y', strtotime($r['paid_date'])) ?></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /wrapper -->
<script src="../assets/js/main.js"></script>
</body>
</html>