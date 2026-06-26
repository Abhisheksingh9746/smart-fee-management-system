<?php
<?php
require_once "../database/db.php";
requireRole('accountant');

$today_total    = mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE DATE(paid_date)=CURDATE()"))[0];
$month_total    = mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE MONTH(paid_date)=MONTH(NOW()) AND YEAR(paid_date)=YEAR(NOW())"))[0];
$today_count    = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM payments WHERE DATE(paid_date)=CURDATE()"))[0];
$total_count    = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM payments"))[0];

$recent = mysqli_query($conn,
    "SELECT p.*, u.full_name, ft.name AS fee_name, s.roll_no, s.class_name
     FROM payments p
     JOIN students s   ON p.student_id=s.id
     JOIN users u      ON s.user_id=u.id
     JOIN fee_types ft ON p.fee_type_id=ft.id
     WHERE p.collected_by=". $_SESSION['user_id'] ."
     ORDER BY p.created_at DESC LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accountant Dashboard — SFMS</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">

  <div class="sidebar">
    <div class="sidebar-brand"><div class="icon">🏫</div><h3>SFMS</h3><p>Accountant Panel</p></div>
    <div class="sidebar-menu">
      <div class="section-label">Main</div>
      <a href="dashboard.php" class="active"><span class="menu-icon">📊</span> Dashboard</a>
      <a href="collect_fee.php"><span class="menu-icon">💰</span> Collect Fee</a>
      <div class="section-label">Account</div>
      <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <h4>📊 Accountant Dashboard</h4>
      <div class="topbar-right">
        <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <span class="badge role-accountant">Accountant</span>
        <a href="collect_fee.php" class="btn btn-success btn-sm">+ Collect Fee</a>
      </div>
    </div>

    <div class="page-content">

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue">🧾</div>
          <div class="stat-info"><h3><?= $today_count ?></h3><p>Today's Receipts</p></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">💵</div>
          <div class="stat-info"><h3>Rs. <?= number_format($today_total) ?></h3><p>Collected Today</p></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon yellow">📅</div>
          <div class="stat-info"><h3>Rs. <?= number_format($month_total) ?></h3><p>This Month</p></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">📋</div>
          <div class="stat-info"><h3><?= $total_count ?></h3><p>Total Receipts Issued</p></div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5>🧾 Recent Collections</h5>
          <a href="collect_fee.php" class="btn btn-sm btn-primary">+ New Payment</a>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Receipt No</th><th>Student</th><th>Class</th><th>Fee Type</th><th>Amount</th><th>Date</th><th>Receipt</th></tr>
              </thead>
              <tbody>
                <?php if(mysqli_num_rows($recent)==0): ?>
                  <tr><td colspan="7" class="text-center" style="color:#aaa;padding:20px;">No payments collected yet.</td></tr>
                <?php else: ?>
                <?php while($r=mysqli_fetch_assoc($recent)): ?>
                <tr>
                  <td><strong><?= $r['receipt_no'] ?></strong></td>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['class_name']) ?></td>
                  <td><?= htmlspecialchars($r['fee_name']) ?></td>
                  <td><strong>Rs. <?= number_format($r['amount_paid']) ?></strong></td>
                  <td><?= date('M d, Y', strtotime($r['paid_date'])) ?></td>
                  <td><a href="receipt.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-info" target="_blank">🖨️ Print</a></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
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