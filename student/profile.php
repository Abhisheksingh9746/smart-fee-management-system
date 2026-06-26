<?php
require_once '/database/db.php';
requireRole('student');

// Get student info
$uid     = $_SESSION['user_id'];
$student = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT u.full_name, u.email, s.id AS student_id, s.roll_no,
            s.class_name, s.guardian_name, s.guardian_email, s.phone, s.address
     FROM users u JOIN students s ON u.id=s.user_id WHERE u.id=$uid"
));

if (!$student) { session_destroy(); header("Location: ../index.php"); exit(); }

$sid = $student['student_id'];

// Payment history
$payments = mysqli_query($conn,
    "SELECT p.*, ft.name AS fee_name, acc.full_name AS collected_by_name
     FROM payments p
     JOIN fee_types ft ON p.fee_type_id=ft.id
     JOIN users acc    ON p.collected_by=acc.id
     WHERE p.student_id=$sid
     ORDER BY p.paid_date DESC"
);

// Summary
$total_paid = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE student_id=$sid"
))[0];
$total_txn = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM payments WHERE student_id=$sid"
))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Fee History — SFMS</title>
  <link rel="stylesheet" href="/style/style.css">
</head>
<body>
<div class="wrapper">

  <div class="sidebar">
    <div class="sidebar-brand"><div class="icon">🏫</div><h3>SFMS</h3><p>Student Panel</p></div>
    <div class="sidebar-menu">
      <div class="section-label">Main</div>
      <a href="dashboard.php" class="active"><span class="menu-icon">💳</span> My Fee History</a>
      <div class="section-label">Account</div>
      <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
    </div>
    <!-- Student Info in sidebar -->
    <div style="padding:16px;border-top:1px solid rgba(255,255,255,0.1);font-size:12px;color:rgba(255,255,255,0.7);">
      <div style="margin-bottom:4px;">🎓 <?= htmlspecialchars($student['class_name']) ?></div>
      <div>🪪 <?= htmlspecialchars($student['roll_no']) ?></div>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <h4>💳 My Fee Payment History</h4>
      <div class="topbar-right">
        <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <span class="badge role-student">Student</span>
      </div>
    </div>

    <div class="page-content">

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue">🪪</div>
          <div class="stat-info">
            <h3><?= htmlspecialchars($student['roll_no']) ?></h3>
            <p>Roll Number</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">🎓</div>
          <div class="stat-info">
            <h3><?= htmlspecialchars($student['class_name']) ?></h3>
            <p>Class / Semester</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">💵</div>
          <div class="stat-info">
            <h3>Rs. <?= number_format($total_paid) ?></h3>
            <p>Total Fee Paid</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">🧾</div>
          <div class="stat-info">
            <h3><?= $total_txn ?></h3>
            <p>Total Receipts</p>
          </div>
        </div>
      </div>

      <!-- Profile info -->
      <div class="card">
        <div class="card-header"><h5>👤 My Profile</h5></div>
        <div class="card-body">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:14px;">
            <div><strong>Name:</strong> <?= htmlspecialchars($student['full_name']) ?></div>
            <div><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></div>
            <div><strong>Phone:</strong> <?= htmlspecialchars($student['phone'] ?: '—') ?></div>
            <div><strong>Address:</strong> <?= htmlspecialchars($student['address'] ?: '—') ?></div>
            <div><strong>Guardian:</strong> <?= htmlspecialchars($student['guardian_name'] ?: '—') ?></div>
            <div><strong>Guardian Email:</strong> <?= htmlspecialchars($student['guardian_email'] ?: '—') ?></div>
          </div>
          <div style="margin-top:12px;padding:10px;background:#d1ecf1;border-radius:8px;font-size:13px;color:#0c5460;">
            📧 Fee payment receipts are sent to <strong><?= htmlspecialchars($student['email']) ?></strong>
            <?php if($student['guardian_email']): ?>
              and <strong><?= htmlspecialchars($student['guardian_email']) ?></strong>
            <?php endif; ?> automatically.
          </div>
        </div>
      </div>

      <!-- Payment History -->
      <div class="card">
        <div class="card-header"><h5>🧾 Payment History</h5></div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th><th>Receipt No</th><th>Fee Type</th>
                  <th>Amount Paid</th><th>Payment Date</th>
                  <th>Collected By</th><th>Receipt</th>
                </tr>
              </thead>
              <tbody>
                <?php if(mysqli_num_rows($payments)==0): ?>
                  <tr>
                    <td colspan="7" class="text-center" style="color:#aaa;padding:30px;">
                      <div style="font-size:36px;margin-bottom:8px;">📭</div>
                      No payment records found.<br>
                      <small>Contact accountant office for fee payment.</small>
                    </td>
                  </tr>
                <?php else: ?>
                <?php $i=1; while($p=mysqli_fetch_assoc($payments)): ?>
                <tr>
                  <td><?= $i++ ?></td>
                  <td><strong style="color:#1a3c6e"><?= $p['receipt_no'] ?></strong></td>
                  <td><?= htmlspecialchars($p['fee_name']) ?></td>
                  <td><strong>Rs. <?= number_format($p['amount_paid']) ?></strong></td>
                  <td><?= date('M d, Y', strtotime($p['paid_date'])) ?></td>
                  <td><?= htmlspecialchars($p['collected_by_name']) ?></td>
                  <td>
                    <a href="../accountant/receipt.php?id=<?= $p['id'] ?>"
                       target="_blank" class="btn btn-sm btn-info">🖨️ View</a>
                  </td>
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
<script src="/javascript/main.js"></script>
</body>
</html>