<?php
require_once '../config/db.php';

// Already logged in redirect
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); exit();
}

$message = ''; $msg_type = '';

if (isset($_POST['register'])) {
    $full_name      = trim($_POST['full_name']);
    $email          = trim($_POST['email']);
    $password       = $_POST['password'];
    $confirm        = $_POST['confirm'];
    $class_name     = trim($_POST['class_name']);
    $phone          = trim($_POST['phone']);
    $guardian_name  = trim($_POST['guardian_name']);
    $guardian_email = trim($_POST['guardian_email']);
    $address        = trim($_POST['address']);

    if ($password !== $confirm) {
        $message = "Passwords do not match!"; $msg_type = "danger";
    } else {
        // Check duplicate email
        $chk = mysqli_prepare($conn, "SELECT id FROM users WHERE email=?");
        mysqli_stmt_bind_param($chk, "s", $email);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $message = "Email already registered!"; $msg_type = "danger";
        } else {
            $hashed = hash('sha256', $password);
            $ins = mysqli_prepare($conn,
                "INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,'$hashed','student','pending')"
            );
            // Fix: bind hashed directly
            $ins2 = $conn->prepare("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,'student','pending')");
            $ins2->bind_param("sss", $full_name, $email, $hashed);

            if ($ins2->execute()) {
                $uid     = mysqli_insert_id($conn);
                $roll_no = "STU-" . str_pad($uid, 4, '0', STR_PAD_LEFT);

                $ins3 = $conn->prepare("INSERT INTO students (user_id,roll_no,class_name,guardian_name,guardian_email,phone,address) VALUES (?,?,?,?,?,?,?)");
                $ins3->bind_param("issssss", $uid, $roll_no, $class_name, $guardian_name, $guardian_email, $phone, $address);
                $ins3->execute();

                $message  = "✅ Registration successful! Please wait for admin approval before logging in.";
                $msg_type = "success";
            } else {
                $message  = "Registration failed. Try again."; $msg_type = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — SFMS</title>
  <link rel="stylesheet" href="/style/style.css">
</head>
<body>
<div class="login-wrapper">
  <div class="login-box" style="max-width:500px;">
    <div class="login-logo">
      <div class="icon">🏫</div>
      <h2>Student Registration</h2>
      <p>Smart Fee Management System</p>
    </div>

    <?php if($message): ?>
      <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validateRegister()">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" id="reg_name" name="full_name" placeholder="Your full name" required>
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="text" id="reg_email" name="email" placeholder="your@email.com" required>
        </div>
        <div class="form-group">
          <label>Class / Semester *</label>
          <select name="class_name" required>
            <option value="">-- Select --</option>
            <?php
            $classes = ['Class 1','Class 2','Class 3','Class 4','Class 5',
                        'Class 6','Class 7','Class 8','Class 9','Class 10',
                        'BCA Sem 1','BCA Sem 2','BCA Sem 3','BCA Sem 4',
                        'BCA Sem 5','BCA Sem 6','BCA Sem 7','BCA Sem 8'];
            foreach($classes as $c) echo "<option>$c</option>";
            ?>
          </select>
        </div>
        <div class="form-group">
          <label>Phone Number</label>
          <input type="text" name="phone" placeholder="98XXXXXXXX">
        </div>
        <div class="form-group">
          <label>Password *</label>
          <div class="pw-wrap">
            <input type="password" id="reg_password" name="password" placeholder="Min 6 characters" required>
            <span class="pw-toggle" onclick="togglePassword('reg_password',this)">👁️</span>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <div class="pw-wrap">
            <input type="password" id="reg_confirm" name="confirm" placeholder="Re-enter password" required>
            <span class="pw-toggle" onclick="togglePassword('reg_confirm',this)">👁️</span>
          </div>
        </div>
        <div class="form-group">
          <label>Guardian Name</label>
          <input type="text" name="guardian_name" placeholder="Parent / Guardian name">
        </div>
        <div class="form-group">
          <label>Guardian Email <small style="color:#888">(fee notifications)</small></label>
          <input type="text" name="guardian_email" placeholder="guardian@email.com">
        </div>
      </div>

      <div class="form-group">
        <label>Address</label>
        <input type="text" name="address" placeholder="Your address">
      </div>

      <button type="submit" name="register" class="btn btn-primary btn-block">Register</button>

      <p style="text-align:center;margin-top:14px;font-size:13px;color:#888;">
        Already have an account?
        <a href="../index.php" style="color:#1a3c6e;font-weight:600;">Login here</a>
      </p>
      <p style="text-align:center;font-size:12px;color:#aaa;margin-top:6px;">
        After registration, wait for admin approval before logging in.
      </p>
    </form>
  </div>
</div>
<script src="/javascript/main.js"></script>
</body>
</html>