<?php
require_once 'config/db.php';

// Already logged in redirect
if (isset($_SESSION['user_id'])) {
    $r = $_SESSION['role'];
    header("Location: ".($r==='admin'?'admin':($r==='accountant'?'accountant':'student'))."/dashboard.php");
    exit();
}

$message = ''; $msg_type = ''; $active_tab = 'login';

// ══════════════════════════════════
// LOGIN
// ═══════════════════════════════════
if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s",$email); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && $user['password'] === hash('sha256', $password)) {
        if ($user['status'] === 'pending') {
            $message = "⏳ Your account is pending admin approval. Please wait.";
            $msg_type = "warning";
        } elseif ($user['status'] === 'rejected') {
            $message = "❌ Your account was rejected. Please contact admin.";
            $msg_type = "danger";
        } else {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];
            $r = $user['role'];
            header("Location: ".($r==='admin'?'admin':($r==='accountant'?'accountant':'student'))."/dashboard.php");
            exit();
        }
    } else {
        $message = "❌ Invalid email or password. Please try again.";
        $msg_type = "danger";
    }
}

// ════════════════════════════════════════
// REGISTER
// ════════════════════════════════════════
if (isset($_POST['register'])) {
    $active_tab     = 'register';
    $full_name      = trim($_POST['full_name']);
    $email          = trim($_POST['reg_email']);
    $password       = $_POST['reg_password'];
    $confirm        = $_POST['reg_confirm'];
    $class_name     = trim($_POST['class_name']);
    $phone          = trim($_POST['phone']);
    $guardian_name  = trim($_POST['guardian_name']);
    $guardian_email = trim($_POST['guardian_email']);
    $address        = trim($_POST['address']);

    if ($password !== $confirm) {
        $message = "❌ Passwords do not match!"; $msg_type = "danger";
    } else {
        $chk = $conn->prepare("SELECT id FROM users WHERE email=?");
        $chk->bind_param("s",$email); $chk->execute(); $chk->store_result();

        if ($chk->num_rows > 0) {
            $message = "⚠️ This email is already registered!"; $msg_type = "danger";
        } else {
            $hashed = hash('sha256', $password);
            $ins = $conn->prepare("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,'student','pending')");
            $ins->bind_param("sss",$full_name,$email,$hashed);

            if ($ins->execute()) {
                $uid     = mysqli_insert_id($conn);
                $roll_no = "STU-" . str_pad($uid, 4, '0', STR_PAD_LEFT);
                $ins2    = $conn->prepare("INSERT INTO students (user_id,roll_no,class_name,guardian_name,guardian_email,phone,address) VALUES (?,?,?,?,?,?,?)");
                $ins2->bind_param("issssss",$uid,$roll_no,$class_name,$guardian_name,$guardian_email,$phone,$address);
                $ins2->execute();
                $message    = "✅ Registration successful! Wait for admin approval before logging in.";
                $msg_type   = "success";
                $active_tab = "login";
            } else {
                $message = "❌ Registration failed. Please try again."; $msg_type = "danger";
            }
        }
    }
}

$classes = ['Class 1','Class 2','Class 3','Class 4','Class 5','Class 6',
            'Class 7','Class 8','Class 9','Class 10',
            'BCA Sem 1','BCA Sem 2','BCA Sem 3','BCA Sem 4',
            'BCA Sem 5','BCA Sem 6','BCA Sem 7','BCA Sem 8'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart Fee Management System</title>
  <link rel="stylesheet" href="/style/style.css">
</head>
<body>
<div class="login-wrapper">
  <div class="login-box" style="max-width:460px;">

    <div class="login-logo">
      <div class="icon">🏫</div>
      <h2>Smart Fee Management</h2>
      <p>School Fee Management System</p>
    </div>

    <?php if($message): ?>
      <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Tab Buttons -->
    <div class="tab-buttons">
      <button class="tab-btn <?= $active_tab==='login'?'active':'' ?>"
              data-tab="login" onclick="showTab('login')">🔐 Login</button>
      <button class="tab-btn <?= $active_tab==='register'?'active':'' ?>"
              data-tab="register" onclick="showTab('register')">📝 Register</button>
    </div>

    <!-- LOGIN TAB -->
    <div id="login" class="tab-content <?= $active_tab==='login'?'active':'' ?>">
      <form method="POST" onsubmit="return validateLogin()">
        <div class="form-group">
          <label>Email Address</label>
          <input type="text" id="login_email" name="email" placeholder="Enter your email"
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
      <div style="margin-top:14px;padding:10px;background:#f8f9fa;border-radius:8px;font-size:12px;color:#888;text-align:center;">
        Default Admin: <strong>admin@sfms.com</strong> / <strong>admin123</strong>
      </div>
    </div>

    <!-- REGISTER TAB -->
    <div id="register" class="tab-content <?= $active_tab==='register'?'active':'' ?>">
      <form method="POST" onsubmit="return validateRegister()">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" id="reg_name" name="full_name" placeholder="Your full name" required>
          </div>
          <div class="form-group">
            <label>Class / Semester *</label>
            <select name="class_name" required>
              <option value="">-- Select --</option>
              <?php foreach($classes as $c) echo "<option>$c</option>"; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="text" id="reg_email" name="reg_email" placeholder="your@email.com" required>
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" placeholder="98XXXXXXXX">
          </div>
          <div class="form-group">
            <label>Password *</label>
            <div class="pw-wrap">
              <input type="password" id="reg_password" name="reg_password" placeholder="Min 6 chars" required>
              <span class="pw-toggle" onclick="togglePassword('reg_password',this)">👁️</span>
            </div>
          </div>
          <div class="form-group">
            <label>Confirm Password *</label>
            <div class="pw-wrap">
              <input type="password" id="reg_confirm" name="reg_confirm" placeholder="Re-enter" required>
              <span class="pw-toggle" onclick="togglePassword('reg_confirm',this)">👁️</span>
            </div>
          </div>
          <div class="form-group">
            <label>Guardian Name</label>
            <input type="text" name="guardian_name" placeholder="Parent / Guardian name">
          </div>
          <div class="form-group">
            <label>Guardian Email <small style="color:#aaa">(for notifications)</small></label>
            <input type="text" name="guardian_email" placeholder="guardian@email.com">
          </div>
        </div>
        <div class="form-group">
          <label>Address</label>
          <input type="text" name="address" placeholder="Your address">
        </div>
        <button type="submit" name="register" class="btn btn-primary btn-block">Register as Student</button>
        <p style="text-align:center;font-size:12px;color:#aaa;margin-top:10px;">
          After registration, wait for admin approval before logging in.
        </p>
      </form>
    </div>

    <div class="login-footer">Smart Fee Management System &copy; <?= date('Y') ?></div>
  </div>
</div>
<script src="/javascript/main.js"></script>
</body>
</html>