<?php
require_once '../config/db.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: dashboard.php"); exit(); }

$payment = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT p.*, u.full_name, u.email, s.roll_no, s.class_name,
            s.guardian_name, s.guardian_email, s.phone,
            ft.name AS fee_name, ft.amount AS fee_standard,
            acc.full_name AS collected_by_name
     FROM payments p
     JOIN students s   ON p.student_id=s.id
     JOIN users u      ON s.user_id=u.id
     JOIN fee_types ft ON p.fee_type_id=ft.id
     JOIN users acc    ON p.collected_by=acc.id
     WHERE p.id=$id"
));

if (!$payment) { echo "Receipt not found."; exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Receipt <?= $payment['receipt_no'] ?> — SFMS</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    body { background:#f0f4f8; }
    .receipt-wrapper {
      max-width:560px; margin:30px auto; padding:0 16px;
    }
    .action-bar {
      display:flex; gap:10px; margin-bottom:18px; justify-content:center;
    }
  </style>
</head>
<body>

<div class="receipt-wrapper">

  <!-- Action buttons — hidden on print -->
  <div class="action-bar no-print">
    <button onclick="printReceipt()" class="btn btn-primary">🖨️ Print Receipt</button>
    <a href="dashboard.php" class="btn btn-secondary">← Back</a>
  </div>

  <!-- Receipt Box -->
  <div class="receipt-box">

    <div class="receipt-header">
      <div style="font-size:36px;">🏫</div>
      <h2>Smart Fee Management System</h2>
      <p>Official Fee Payment Receipt</p>
    </div>

    <hr class="receipt-divider">

    <div class="receipt-row">
      <span class="label">Receipt No</span>
      <span class="value" style="color:#1a3c6e;"><?= $payment['receipt_no'] ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Payment Date</span>
      <span class="value"><?= date('F d, Y', strtotime($payment['paid_date'])) ?></span>
    </div>

    <hr class="receipt-divider">

    <div class="receipt-row">
      <span class="label">Student Name</span>
      <span class="value"><?= htmlspecialchars($payment['full_name']) ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Roll Number</span>
      <span class="value"><?= htmlspecialchars($payment['roll_no']) ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Class / Semester</span>
      <span class="value"><?= htmlspecialchars($payment['class_name']) ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Guardian Name</span>
      <span class="value"><?= htmlspecialchars($payment['guardian_name']) ?></span>
    </div>

    <hr class="receipt-divider">

    <div class="receipt-row">
      <span class="label">Fee Type</span>
      <span class="value"><?= htmlspecialchars($payment['fee_name']) ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Payment Mode</span>
      <span class="value">Cash (Physical)</span>
    </div>
    <?php if($payment['note']): ?>
    <div class="receipt-row">
      <span class="label">Note</span>
      <span class="value"><?= htmlspecialchars($payment['note']) ?></span>
    </div>
    <?php endif; ?>

    <hr class="receipt-divider">

    <div class="receipt-total">
      <span>Total Amount Paid</span>
      <span>Rs. <?= number_format($payment['amount_paid'], 2) ?></span>
    </div>

    <hr class="receipt-divider">

    <div style="display:flex;justify-content:space-between;margin-top:30px;font-size:13px;color:#555;">
      <div style="text-align:center;">
        <div style="border-top:1px solid #ccc;width:140px;padding-top:8px;margin-top:30px;">
          Student Signature
        </div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:12px;color:#888;margin-bottom:4px;">Collected by</div>
        <div style="font-weight:600;"><?= htmlspecialchars($payment['collected_by_name']) ?></div>
        <div style="border-top:1px solid #ccc;width:140px;padding-top:8px;margin-top:30px;">
          Authorized Signature
        </div>
      </div>
    </div>

    <div class="receipt-footer">
      <p>📧 A copy of this receipt has been sent to the student and guardian email.</p>
      <p style="margin-top:6px;font-size:11px;color:#aaa;">
        This is a computer-generated receipt — Smart Fee Management System &copy; <?= date('Y') ?>
      </p>
    </div>

  </div><!-- /receipt-box -->
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>