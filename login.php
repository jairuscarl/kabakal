<?php
/** Customer login. */
require_once __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('index.php');

// After logging in the customer goes to the home page. The one exception is when a page sent
// them here on purpose with "next" (e.g. "Log in to check out" -> checkout.php), so they land
// back where they were. Only simple file names like checkout.php, optionally with one number
// like product.php?id=3, are allowed, so "next" can never point to another site.
$next = $_GET['next'] ?? $_POST['next'] ?? '';
if (!preg_match('/^[a-z_]+\.php(\?[a-z_]+=\d+)?$/', $next)) $next = 'index.php';

$email = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email === '') $errors['email'] = 'This field is required.';
    if ($pass === '')  $errors['password'] = 'This field is required.';

    // Slow down password guessing: 5 wrong tries per email (or 30 per IP) every 15 minutes.
    if (!$errors && (rate_count('login_fail', strtolower($email), 900) >= 5 || rate_count('login_fail_ip', client_ip(), 900) >= 30)) {
        flash('error', 'Too many failed logins. Please wait 15 minutes and try again.');
    } elseif (!$errors) {
        $st = $pdo->prepare('SELECT customer_id, full_name, password FROM customer WHERE email = ?');
        $st->execute([$email]);
        $c = $st->fetch();
        if ($c && password_verify($pass, $c['password'])) {
            if (password_needs_rehash($c['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE customer SET password = ? WHERE customer_id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $c['customer_id']]);
            }
            session_regenerate_id(true);                       // stops session fixation
            $_SESSION['customer_id']   = (int)$c['customer_id'];
            $_SESSION['customer_name'] = $c['full_name'];
            cart_merge_guest();
            flash('success', 'Welcome back, ' . $c['full_name'] . '!');
            redirect($next);
        }
        rate_hit('login_fail', strtolower($email));
        rate_hit('login_fail_ip', client_ip());
        flash('error', 'Wrong email or password.');
    }
}
$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="form-box">
  <h1>Login</h1>
  <form method="post" class="js-validate" novalidate>
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="form-group"><label for="email">Email <span class="req">*</span></label><input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus><?= field_error($errors, 'email') ?></div>
    <?= pw_field('password', 'password', 'Password *', 'autocomplete="current-password" required', field_error($errors, 'password')) ?>
    <button class="btn btn-block" type="submit">Log in</button>
  </form>
  <p class="muted">No account yet? <a href="<?= url('register.php') ?>">Register here</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
