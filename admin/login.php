<?php
/** Admin / staff login (uses the `admin` table). */
require_once __DIR__ . '/../includes/init.php';
if (is_admin_logged_in()) redirect('admin/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    // Slow down password guessing: 5 wrong tries per username (or 20 per network address) every 15 minutes
    if (rate_count('admin_fail', strtolower($user), 900) >= 5 || rate_count('admin_fail_ip', client_ip(), 900) >= 20) {
        flash('error', 'Too many failed logins. Please wait 15 minutes and try again.');
    } else {
        $st = $pdo->prepare('SELECT * FROM admin WHERE username = ?');
        $st->execute([$user]);
        $a = $st->fetch();
        if ($a && password_verify($_POST['password'] ?? '', $a['password'])) {
            if (password_needs_rehash($a['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE admin SET password = ? WHERE admin_id = ?')
                    ->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $a['admin_id']]);
            }
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$a['admin_id'];
            $_SESSION['admin_name'] = $a['full_name'];
            $_SESSION['admin_role'] = $a['role'];
            // still using the password from database.sql: the dashboard shows a warning until it is changed
            $_SESSION['admin_default_pw'] = hash_equals('password', (string)($_POST['password'] ?? ''));
            redirect('admin/index.php');
        }
        rate_hit('admin_fail', strtolower($user));
        rate_hit('admin_fail_ip', client_ip());
        flash('error', 'Wrong username or password.');
    }
}
?><!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login | Kabakal</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Semi+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="<?= url('assets/images/favicon.png') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
  <?= admin_theme_script() ?>
</head><body class="admin-theme">
<?= theme_toggle_button('theme-toggle-floating') ?>
<div class="admin-login"><div class="form-box" style="width:100%">
  <div class="login-logo"><img src="<?= url('assets/images/logo.png') ?>" alt="Kabakal Fitness Equipment" width="720" height="229"></div>
  <h1 class="brand">Staff login</h1>
  <p class="muted login-sub">Sign in to manage orders, stock and payments.</p>
  <?php show_flash(); ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group"><label for="u">Username</label><input type="text" id="u" name="username" required autofocus></div>
    <?= pw_field('p', 'password', 'Password', 'required') ?>
    <button class="btn btn-block" type="submit">Log in</button>
  </form>
  <p class="muted"><a href="<?= url('index.php') ?>">&larr; Back to shop</a></p>
</div></div>
<script src="<?= asset('assets/js/main.js') ?>"></script>
</body></html>
