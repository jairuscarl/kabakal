<?php
/** Customer registration, step 2 of 2: enter the 4-digit code that was emailed. */
require_once __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('index.php');

$p = $_SESSION['pending_reg'] ?? null;
if (!$p || empty($p['code_hash'])) {
    flash('info', 'Please fill in the registration form first.');
    redirect('register.php');
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $wait = OTP_RESEND_GAP - (time() - $p['sent_at']);
        if ($wait > 0) {
            flash('error', "Please wait $wait seconds before asking for a new code.");
        } else {
            $err = send_registration_code();
            flash($err === '' ? 'success' : 'error', $err === '' ? 'A new code was sent to ' . $p['email'] . '.' : $err);
        }
        redirect('verify.php');
    }

    // ---- check the code ----
    // The code comes from 4 one-digit boxes (d[]); join them back into "1234".
    $digits = $_POST['d'] ?? [];
    $code = preg_replace('/\D/', '', is_array($digits) ? implode('', array_map('strval', array_slice($digits, 0, 4))) : '');
    if (time() > $p['expires']) {
        $error = 'That code has expired. Click "Send a new code".';
    } elseif ($p['tries'] >= OTP_MAX_TRIES) {
        $error = 'Too many wrong codes. Click "Send a new code".';
    } elseif (strlen($code) !== 4) {
        $error = 'Please enter the 4-digit code.';
    } elseif (!password_verify($code, $p['code_hash'])) {
        $_SESSION['pending_reg']['tries'] = ++$p['tries'];
        $left = OTP_MAX_TRIES - $p['tries'];
        $error = $left > 0 ? "Wrong code. $left " . ($left === 1 ? 'try' : 'tries') . ' left.'
                           : 'Too many wrong codes. Click "Send a new code".';
    } else {
        // Code is right: create the account now.
        $full_name = trim($p['first_name'] . ' ' . $p['last_name']);
        try {
            $pdo->prepare('INSERT INTO customer (first_name, last_name, full_name, email, phone, password, address, terms_accepted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$p['first_name'], $p['last_name'], $full_name, $p['email'], $p['phone'] ?: null, $p['pass_hash'], $p['address'] ?: null, $p['agreed_at'] ?? date('Y-m-d H:i:s')]);
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;          // 23000 = email registered meanwhile
            unset($_SESSION['pending_reg']);
            flash('error', 'That email is already registered. Try logging in.');
            redirect('login.php');
        }
        unset($_SESSION['pending_reg']);
        session_regenerate_id(true);
        $_SESSION['customer_id']   = (int)$pdo->lastInsertId();
        $_SESSION['customer_name'] = $full_name;
        cart_merge_guest();
        flash('success', 'Welcome to Kabakal Fitness! Your email is verified and your account is ready.');
        redirect('index.php');
    }
}
$resend_wait = max(0, OTP_RESEND_GAP - (time() - $p['sent_at']));
$page_title = 'Verify your email';
require __DIR__ . '/includes/header.php';
?>
<div class="form-box">
  <h1>Verify your email</h1>
  <p>Enter the 4-digit code we sent to <strong><?= e($p['email']) ?></strong>. It expires in 10 minutes.
     Check your spam folder if you do not see it.</p>
  <?php if (!empty($p['dev_code'])): ?>
    <div class="alert alert-info">Local test mode (email is not set up in config.php): your code is <strong><?= e($p['dev_code']) ?></strong></div>
  <?php endif; ?>
  <form method="post" class="js-validate" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="verify">
    <div class="form-group"><label for="code">Verification code <span class="req">*</span></label>
      <?php /* No maxlength on the boxes: phone autofill puts all 4 digits into the first box and
               main.js spreads them out. Without JS the server joins whatever was typed. */ ?>
      <div class="otp-boxes<?= $error === '' ? '' : ' is-invalid' ?>" role="group" aria-label="4-digit verification code">
        <?php for ($i = 0; $i < 4; $i++): ?>
          <input type="text" class="otp-box" name="d[]" <?= $i === 0 ? 'id="code" autofocus autocomplete="one-time-code"' : 'autocomplete="off"' ?>
                 inputmode="numeric" pattern="[0-9]*" aria-label="Digit <?= $i + 1 ?>" required>
        <?php endfor; ?>
      </div>
      <p class="field-error" data-for="code"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p></div>
    <button class="btn btn-block" type="submit">Verify and create account</button>
  </form>
  <form method="post" class="otp-resend">
    <?= csrf_field() ?><input type="hidden" name="action" value="resend">
    <button class="btn btn-outline btn-sm" type="submit" data-wait="<?= (int)$resend_wait ?>"<?= $resend_wait ? ' disabled' : '' ?>>Send a new code</button>
    <a href="<?= url('register.php') ?>">Change email</a>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
