<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($conn, $_POST['username']);
    $password = $_POST['password'];

    $user = $conn->query("SELECT * FROM users WHERE username='$username'")->fetch_assoc();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['kd_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nm_user']  = $user['nm_user'];
        $_SESSION['level']    = $user['level'];
        redirect('index.php');
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Sistem Penggajian</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
body { background: #f0f4f8; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
.login-box { background: white; border-radius: 12px; padding: 40px; width: 400px; box-shadow: 0 8px 30px rgba(0,0,0,0.12); }
.login-logo { text-align: center; margin-bottom: 28px; }
.login-logo h3 { color: #1a3c5e; font-weight: 700; font-size: 20px; margin-bottom: 4px; }
.login-logo p { color: #666; font-size: 13px; }
.login-logo .icon { font-size: 48px; margin-bottom: 10px; }
.form-label { font-weight: 600; font-size: 13px; color: #444; }
.btn-login { background: #1a3c5e; color: white; width: 100%; padding: 10px; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; }
.btn-login:hover { background: #0f2540; color: white; }
.level-info { background: #f8f9fa; border-radius: 8px; padding: 12px; font-size: 11px; color: #666; margin-top: 16px; }
.level-info strong { color: #333; }
</style>
</head>
<body>
<div class="login-box">
    <div class="login-logo">
        <div class="icon">💼</div>
        <h3>Sistem Penggajian PT. Adjitama Persada</h3>
        <p>Silakan login untuk melanjutkan</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= $error ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['msg'])): ?>
    <div class="alert alert-success py-2"><?= $_SESSION['msg']; unset($_SESSION['msg']); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username" autofocus required>
        </div>
        <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-login">🔐 Login</button>
    </form>


</div>
</body>
</html>
