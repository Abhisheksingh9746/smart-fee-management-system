
<?php
require_once "../database/db.php";
requireRole('accountant');

// ── PHPMailer — simple email send using PHP mail() ──
function sendFeeEmail($student_email, $guardian_email, $student_name, $guardian_name,
                       $fee_name, $amount, $receipt_no, $paid_date, $class_name) {
    $subject = "Fee Payment Receipt — " . $receipt_no;
    $body    = "
Dear $student_name and $guardian_name,

This is to confirm that the following fee payment has been received:

  Student Name : $student_name
  Class        : $class_name
  Fee Type     : $fee_name
  Amount Paid  : Rs. " . number_format($amount) . "
  Receipt No   : $receipt_no
  Payment Date : $paid_date

Please keep this receipt for your records.

Thank you,
Smart Fee Management System
";
    $headers = "From: noreply@sfms.com\r\nContent-Type: text/plain; charset=UTF-8";

    // Send to student
    if ($student_email) @mail($student_email, $subject, $body, $headers);
    // Send to guardian
    if ($guardian_email && $guardian_email !== $student_email)
        @mail($guardian_email, $subject, $body, $headers);
}

$message = ''; $msg_type = ''; $new_payment_id = null;

// ── Collect Fee Submit ────────────────────────
if (isset($_POST['collect_fee'])) {
    $student_id  = (int)$_POST['student_id'];
    $fee_type_id = (int)$_POST['fee_type_id'];
    $amount_paid = (float)$_POST['amount_paid'];
    $paid_date   = $_POST['paid_date'];
    $note        = trim($_POST['note']);
    $coll_by     = (int)$_SESSION['user_id'];

    if ($student_id && $fee_type_id && $amount_paid > 0 && $paid_date) {
        // Generate receipt number
        $last = mysqli_fetch_row(mysqli_query($conn,"SELECT MAX(id) FROM payments"))[0];
        $receipt_no = "SFMS-" . date('Y') . "-" . str_pad(($last+1), 4, '0', STR_PAD_LEFT);

        $ins = $conn->prepare("INSERT INTO payments (student_id,fee_type_id,amount_paid,receipt_no,paid_date,collected_by,note) VALUES (?,?,?,?,?,?,?)");
        $ins->bind_param("iidssss", $student_id, $fee_type_id, $amount_paid, $receipt_no, $paid_date, $coll_by, $note);

        if ($ins->execute()) {
            $new_payment_id = mysqli_insert_id($conn);

            // Get student + guardian info for email
            $sinfo = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT u.full_name, u.email, s.guardian_name, s.guardian_email, s.class_name
                 FROM students s JOIN users u ON s.user_id=u.id WHERE s.id=$student_id"
            ));
            $finfo = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT name FROM fee_types WHERE id=$fee_type_id"
            ));

            // Send email notification
            sendFeeEmail(
                $sinfo['email'], $sinfo['guardian_email'],
                $sinfo['full_name'], $sinfo['guardian_name'],
                $finfo['name'], $amount_paid, $receipt_no,
                date('M d, Y', strtotime($paid_date)), $sinfo['class_name']
            );

            $message  = "✅ Fee collected! Receipt: <strong>$receipt_no</strong>. Email sent to student and guardian.";
            $msg_type = "success";
        } else {
            $message = "❌ Payment failed. Please try again."; $msg_type = "danger";
        }
    } else {
        $message = "⚠️ Please fill all required fields."; $msg_type = "warning";
    }
}

// Load students (approved only) and fee types
$students  = mysqli_query($conn,
    "SELECT s.id, u.full_name, s.roll_no, s.class_name
     FROM students s JOIN users u ON s.user_id=u.id
     WHERE u.status='approved' ORDER BY u.full_name"
);
$fee_types = mysqli_query($conn,"SELECT * FROM fee_types ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Collect Fee — SFMS</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">

  <div class="sidebar">
    <div class="sidebar-brand"><div class="icon">🏫</div><h3>SFMS</h3><p>Accountant Panel</p></div>
    <div class="sidebar-menu">
      <div class="section-label">Main</div>
      <a href="dashboard.php"><span class="menu-icon">📊</span> Dashboard</a>
      <a href="collect_fee.php" class="active"><span class="menu-icon">💰</span> Collect Fee</a>
      <div class="section-label">Account</div>
      <a href="../auth/logout.php" onclick="return confirmAction('Logout?')"><span class="menu-icon">🚪</span> Logout</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <h4>💰 Collect Fee</h4>
      <div class="topbar-right">
        <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <span class="badge role-accountant">Accountant</span>
      </div>
    </div>

    <div class="page-content">
      <?php if($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $message ?>
          <?php if($new_payment_id): ?>
            <a href="receipt.php?id=<?= $new_payment_id ?>" target="_blank"
               style="margin-left:10px;font-weight:600;">🖨️ Print Receipt</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="card" style="max-width:640px;margin:0 auto;">
        <div class="card-header"><h5>💰 Record Fee Payment</h5></div>
        <div class="card-body">
          <form method="POST">

            <div class="form-group">
              <label>Select Student *</label>
              <select name="student_id" required onchange="loadFeeAmount()">
                <option value="">-- Select Student --</option>
                <?php while($s=mysqli_fetch_assoc($students)): ?>
                  <option value="<?= $s['id'] ?>"
                    <?= (isset($_POST['student_id']) && $_POST['student_id']==$s['id'])?' selected':'' ?>>
                    <?= htmlspecialchars($s['full_name']) ?>
                    (<?= $s['roll_no'] ?> — <?= $s['class_name'] ?>)
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="form-group">
              <label>Fee Type *</label>
              <select name="fee_type_id" id="fee_type_select" required onchange="loadFeeAmount()">
                <option value="">-- Select Fee Type --</option>
                <?php
                // Reset result pointer
                mysqli_data_seek($fee_types, 0);
                while($f=mysqli_fetch_assoc($fee_types)):
                ?>
                  <option value="<?= $f['id'] ?>" data-amount="<?= $f['amount'] ?>"
                    <?= (isset($_POST['fee_type_id']) && $_POST['fee_type_id']==$f['id'])?' selected':'' ?>>
                    <?= htmlspecialchars($f['name']) ?> — Rs. <?= number_format($f['amount']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="form-group">
              <label>Amount Paid (Rs.) *</label>
              <input type="number" name="amount_paid" id="amount_paid"
                     placeholder="Enter amount" min="1" step="0.01" required
                     value="<?= htmlspecialchars($_POST['amount_paid'] ?? '') ?>">
              <small style="color:#888;font-size:12px;">Standard fee amount auto-filled when fee type selected.</small>
            </div>

            <div class="form-group">
              <label>Payment Date *</label>
              <input type="date" name="paid_date" required
                     value="<?= htmlspecialchars($_POST['paid_date'] ?? date('Y-m-d')) ?>">
            </div>

            <div class="form-group">
              <label>Note <small style="color:#888">(optional)</small></label>
              <input type="text" name="note" placeholder="Any additional note"
                     value="<?= htmlspecialchars($_POST['note'] ?? '') ?>">
            </div>

            <div style="background:#f0f4f8;padding:14px;border-radius:8px;margin-bottom:18px;font-size:13px;color:#555;">
              📧 <strong>Email notification</strong> will be sent automatically to the student and guardian after payment is recorded.
            </div>

            <button type="submit" name="collect_fee" class="btn btn-primary btn-block">
              💰 Record Payment & Send Email
            </button>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
// Auto-fill amount when fee type selected
function loadFeeAmount() {
  var sel    = document.getElementById('fee_type_select');
  var amtInp = document.getElementById('amount_paid');
  if (sel && amtInp) {
    var opt = sel.options[sel.selectedIndex];
    var amt = opt ? opt.getAttribute('data-amount') : '';
    if (amt) amtInp.value = amt;
  }
}
</script>
</body>
</html>