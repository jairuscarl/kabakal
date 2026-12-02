<?php
/** Customer registration, step 1 of 2: fill in the form, then verify the email on verify.php. */
require_once __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('index.php');

$f = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$errors = [];

// Came back from verify.php ("Change email"): refill the form with what they typed before.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !empty($_SESSION['pending_reg'])) {
    foreach ($f as $k => $_) { $f[$k] = $_SESSION['pending_reg'][$k] ?? ''; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) { $f[$k] = trim($_POST[$k] ?? ''); }
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['password2'] ?? '';

    // ---- validation (one message per field, shown in red under that field) ----
    if ($f['first_name'] === '')                     $errors['first_name'] = 'This field is required.';
    elseif (mb_strlen($f['first_name']) > 50)        $errors['first_name'] = 'First name is too long (50 characters max).';
    if ($f['last_name'] === '')                      $errors['last_name'] = 'This field is required.';
    elseif (mb_strlen($f['last_name']) > 50)         $errors['last_name'] = 'Last name is too long (50 characters max).';
    if ($f['email'] === '')                          $errors['email'] = 'This field is required.';
    elseif (strlen($f['email']) > 150 || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if ($f['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $f['phone'])) $errors['phone'] = 'Phone number looks invalid.';
    if (mb_strlen($f['address']) > 255)              $errors['address'] = 'Address is too long (255 characters max).';
    if ($pass === '')                                $errors['password'] = 'This field is required.';
    elseif (strlen($pass) < 8)                       $errors['password'] = 'Password must be at least 8 characters.';
    elseif (strlen($pass) > 72)                      $errors['password'] = 'Password is too long (72 characters max).';
    if ($pass2 === '')                               $errors['password2'] = 'This field is required.';
    elseif ($pass !== $pass2)                        $errors['password2'] = 'Passwords do not match.';
    if (empty($_POST['agree']))                      $errors['agree'] = 'Please agree to the Terms and Privacy Policy to create an account.';
    if (!isset($errors['email'])) {
        $st = $pdo->prepare('SELECT 1 FROM customer WHERE email = ?'); $st->execute([$f['email']]);
        if ($st->fetch()) $errors['email'] = 'That email is already registered. Try logging in.';
    }

    if (!$errors) {
        $old = $_SESSION['pending_reg'] ?? null;
        $_SESSION['pending_reg'] = $f + ['pass_hash' => password_hash($pass, PASSWORD_DEFAULT), 'agreed_at' => date('Y-m-d H:i:s')];
        // Same email again within a minute (e.g. pressed back and resubmitted): keep the code already sent.
        if ($old && strcasecmp($old['email'], $f['email']) === 0 && !empty($old['code_hash'])
            && time() - $old['sent_at'] < OTP_RESEND_GAP && time() < $old['expires']) {
            foreach (['code_hash', 'expires', 'tries', 'sent_at', 'dev_code'] as $k) {
                if (isset($old[$k])) $_SESSION['pending_reg'][$k] = $old[$k];
            }
            redirect('verify.php');
        }
        $err = send_registration_code();
        if ($err === '') {
            flash('success', 'We sent a 4-digit code to ' . $f['email'] . '. Enter it below to finish creating your account.');
            redirect('verify.php');
        }
        unset($_SESSION['pending_reg']);
        flash('error', $err);
    } else {
        flash('error', 'Please fix the fields marked in red.');
    }
}
$page_title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="form-box">
  <h1>Create account</h1>
  <form method="post" class="js-validate" novalidate>
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label for="first_name">First name <span class="req">*</span></label><input type="text" id="first_name" name="first_name" value="<?= e($f['first_name']) ?>" maxlength="50" autocomplete="given-name" required><?= field_error($errors, 'first_name') ?></div>
      <div class="form-group"><label for="last_name">Last name <span class="req">*</span></label><input type="text" id="last_name" name="last_name" value="<?= e($f['last_name']) ?>" maxlength="50" autocomplete="family-name" required><?= field_error($errors, 'last_name') ?></div>
    </div>
    <div class="form-group"><label for="email">Email <span class="req">*</span></label><input type="email" id="email" name="email" value="<?= e($f['email']) ?>" maxlength="150" autocomplete="email" required><?= field_error($errors, 'email') ?>
      <p class="help">We will email you a 4-digit code to confirm it is yours.</p></div>
    <div class="form-group"><label for="phone">Mobile number</label><input type="tel" id="phone" name="phone" value="<?= e($f['phone']) ?>" autocomplete="tel"><?= field_error($errors, 'phone') ?></div>
    <div class="form-group"><label for="address">Delivery address</label><input type="text" id="address" name="address" value="<?= e($f['address']) ?>" maxlength="255" autocomplete="street-address"><?= field_error($errors, 'address') ?></div>
    <?= pw_field('password', 'password', 'Password *', 'minlength="8" maxlength="72" autocomplete="new-password" required', field_error($errors, 'password')) ?>
    <?= pw_field('password2', 'password2', 'Confirm password *', 'minlength="8" maxlength="72" autocomplete="new-password" required data-match="password"', field_error($errors, 'password2') . '<p class="pw-match" aria-live="polite" hidden></p>') ?>
    <label class="agree"><input type="checkbox" name="agree" value="1" required>
      <span>I agree to the <a href="<?= url('terms.php') ?>" target="_blank">Terms and Conditions</a> and <a href="<?= url('privacy.php') ?>" target="_blank">Privacy Policy</a>. <span class="req">*</span></span></label>
    <?= field_error($errors, 'agree') ?>
    <button class="btn btn-block" type="submit">Register</button>
  </form>
  <p class="muted">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
