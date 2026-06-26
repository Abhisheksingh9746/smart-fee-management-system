<?php
require_once "../database/db.php";
requireRole('admin');

$message = ''; $msg_type = '';

// ── Add Fee Type ──────────────────────────────
if (isset($_POST['add_fee'])) {
    $name   = trim($_POST['name']);
    $amount = (float)$_POST['amount'];
    $desc   = trim($_POST['description']);
    $ins = $conn->prepare("INSERT INTO fee_types (name,amount,description) VALUES (?,?,?)");
    $ins->bind_param("sds",$name,$amount,$desc);
    $ins->execute();
    $message = "✅ Fee type added."; $msg_type = "success";
}

// ── Delete Fee Type ───────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Check if used in payments
    $used = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM payments WHERE fee_type_id=$id"))[0];
    if ($used > 0) {
        $message = "❌ Cannot delete — this fee type has payment records."; $msg_type = "danger";
    } else {
        mysqli_query($conn,"DELETE FROM fee_types WHERE id=$id");
        $message = "Fee type removed."; $msg_type = "warning";
    }
}

$fees = mysqli_query($conn,"SELECT * FROM fee_types ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fee Structure — SFMS</title>
  <link rel="stylesheet" href="/style/style.css">
</head>
<body>
<div class="wrapper">

  <div class="sidebar">
    <div class="sidebar-brand"><div class="icon">🏫</div><h3>SFMS</h3><p>Admin Panel</p></div>
    <div class="sidebar-menu">
      <div class="section-label">Main</div>
      <a href="dashboard.php"><span class="menu-icon">📊</span> Dashboard</a>
      <a href="manage_students.php"><span class="menu-icon">👨‍🎓</span> Manage Students</a>
      <a href="manage_fees.php" class="active"><span class="menu-icon">💰</span> Fee Structure</a>
      <div class="section-label">Account</div>
      <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <h4>💰 Fee Structure</h4>
      <div class="topbar-right">
        <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <span class="badge role-admin">Admin</span>
      </div>
    </div>

    <div class="page-content">
      <?php if($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
      <?php endif; ?>

      <!-- Add Fee Form -->
      <div class="card">
        <div class="card-header"><h5>➕ Add New Fee Type</h5></div>
        <div class="card-body">
          <form method="POST">
            <div style="display:grid;grid-template-columns:2fr 1fr 2fr auto;gap:12px;align-items:end;">
              <div class="form-group" style="margin:0">
                <label>Fee Name *</label>
                <input type="text" name="name" placeholder="e.g. Monthly Tuition" required>
              </div>
              <div class="form-group" style="margin:0">
                <label>Amount (Rs.) *</label>
                <input type="number" name="amount" placeholder="1500" min="1" required>
              </div>
              <div class="form-group" style="margin:0">
                <label>Description</label>
                <input type="text" name="description" placeholder="Short description">
              </div>
              <button type="submit" name="add_fee" class="btn btn-primary">Add Fee</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Fee Types List -->
      <div class="card">
        <div class="card-header"><h5>📋 Current Fee Types</h5></div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>#</th><th>Fee Name</th><th>Amount</th><th>Description</th><th>Added</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php $i=1; while($f = mysqli_fetch_assoc($fees)): ?>
                <tr>
                  <td><?= $i++ ?></td>
                  <td><strong><?= htmlspecialchars($f['name']) ?></strong></td>
                  <td><strong style="color:#1a3c6e">Rs. <?= number_format($f['amount']) ?></strong></td>
                  <td><?= htmlspecialchars($f['description']) ?></td>
                  <td><?= date('M d, Y', strtotime($f['created_at'])) ?></td>
                  <td>
                    <a href="?delete=<?= $f['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirmAction('Delete this fee type?')">🗑️ Delete</a>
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
<script src="/javascript/main.js"></script>
</body>
</html>