<?php
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    $r = $_SESSION['role'];
    header("Location: ../". ($r==='admin'?'admin':($r==='accountant'?'accountant':'student')) ."/dashboard.php");
    exit();
}

$message = ''; $msg_type = '';

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && $user['password'] === hash('sha256', $password)) {
        if ($user['status'] === 'pending') {
            $message = "⏳ Your account is pending admin approval."; $msg_type = "warning";
        } elseif ($user['status'] === 'rejected') {
            $message = "❌ Your account was rejected. Contact admin."; $msg_type = "danger";
        } else {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];
            $r = $user['role'];
            header("Location: ../". ($r==='admin'?'admin':($r==='accountant'?'accountant':'student')) ."/dashboard.php");
            exit();
        }
    } else {
        $message = "❌ Invalid email or password."; $msg_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — SFMS</title>
  <link rel="stylesheet" href="/style/style.css">
</head>
<body>
<div class="login-wrapper">
  <div class="login-box">
    <div class="login-logo">
      <div class="icon">🏫</div>
      <h2>Smart Fee Management</h2>
      <p>Please login to continue</p>
    </div>

    <?php if($message): ?>
      <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validateLogin()">
      <div class="form-group">
        <label>Email Address</label>
        <input type="text" id="login_email" name="email"
               placeholder="Enter your email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="pw-wrap">
          <input type="password" id="login_password" name="password" placeholder="Enter your password">
          <span class="pw-toggle" onclick="togglePassword('login_password',this)">👁️</span>
        </div>
      </div>
      <button type="submit" name="login" class="btn btn-primary btn-block">Login</button>
    </form>

    <p style="text-align:center;margin-top:16px;font-size:13px;color:#888;">
      New student?
      <a href="register.php" style="color:#1a3c6e;font-weight:600;">Register here</a>
    </p>
    <div class="login-footer">
      Default Admin: admin@sfms.com / admin123
    </div>
  </div>
</div>
<script src="/javascript/main.js"></script>
</body>
</html>