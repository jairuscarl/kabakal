<?php
/**
 * includes/init.php
 * Loaded at the top of every page. Sets up: session, database (PDO),
 * CSRF protection, and helper functions used all over the site.
 */
require_once __DIR__ . '/../config.php';

// Show or hide PHP errors depending on DEBUG in config.php
ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);

// ---------- Browser security headers (every PHP page) ----------
// CSP: only this site's own files, plus what the shop really uses: Google Fonts, and Facebook for the
// promo videos on the home page (and their previews in Admin > Promo Videos). Inline <script>/<style>
// are still allowed because a few small ones are used; everything else from other sites is blocked,
// and no other site may show these pages inside a frame (clickjacking).
if (!headers_sent()) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    header("Content-Security-Policy: default-src 'self'; "
         . "script-src 'self' 'unsafe-inline' https://connect.facebook.net; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com; "
         . "img-src 'self' data: blob: https://*.facebook.com https://*.fbcdn.net; "
         . "media-src 'self' blob:; "
         . "frame-src https://www.facebook.com https://web.facebook.com https://*.facebook.com; "
         . "connect-src 'self' https://*.facebook.com; "
         . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
         . ($https ? '; upgrade-insecure-requests' : ''));
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    if ($https) header('Strict-Transport-Security: max-age=31536000');   // browsers stay on HTTPS once they saw it
}

// Session cookie: not readable by JavaScript, not sent on cross-site posts, HTTPS-only when
// the live site runs on HTTPS. use_strict_mode refuses session ids the server never issued.
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// ---------- Database connection (PDO) ----------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows as arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ]
    );
} catch (PDOException $e) {
    die(DEBUG ? 'Database error: ' . $e->getMessage() : 'Site is temporarily unavailable.');
}

// ---------- Schema self-check ----------
// Databases imported from an older database.sql do not have the "date stock was added"
// column yet. Create (and backfill) it here once so the stock pages always work.
try {
    $has_stock_date = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'equipment'
                                     AND COLUMN_NAME = 'last_restocked_at'")->fetchColumn();
    if (!$has_stock_date) {
        $pdo->exec('ALTER TABLE equipment ADD COLUMN last_restocked_at DATETIME NULL AFTER created_at');
        $pdo->exec('UPDATE equipment SET last_restocked_at = created_at WHERE stock_quantity > 0');
    }
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// How the customer pays an order: GCash (upload receipt) or Cash on Delivery
try {
    $has_method = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                                 AND COLUMN_NAME = 'payment_method'")->fetchColumn();
    if (!$has_method) $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method ENUM('gcash','cod') NOT NULL DEFAULT 'gcash' AFTER total_amount");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Customer profile picture
try {
    $has_avatar = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer'
                                 AND COLUMN_NAME = 'avatar_url'")->fetchColumn();
    if (!$has_avatar) $pdo->exec('ALTER TABLE customer ADD COLUMN avatar_url VARCHAR(255) NULL AFTER address');
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Customer cancelling an order stores a reason and time (order_confirm.php, admin/order_view.php).
// These columns were missing from database.sql for a while, so older databases get them here.
try {
    $has_cancel = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                                 AND COLUMN_NAME = 'cancel_reason'")->fetchColumn();
    if (!$has_cancel) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN cancel_reason VARCHAR(255) NULL AFTER shipping_address,
                    ADD COLUMN cancelled_at TIMESTAMP NULL DEFAULT NULL AFTER cancel_reason');
    }
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Reviews can be about one product (Reviews page product picker, product page reviews).
// review.equipment_id was missing from database.sql for a while, so older databases get it here.
try {
    $has_review_product = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'review'
                                         AND COLUMN_NAME = 'equipment_id'")->fetchColumn();
    if (!$has_review_product) {
        $pdo->exec('ALTER TABLE review ADD COLUMN equipment_id INT UNSIGNED NULL AFTER customer_id, ADD KEY idx_review_equipment (equipment_id),
                    ADD CONSTRAINT fk_review_equipment FOREIGN KEY (equipment_id) REFERENCES equipment (equipment_id) ON UPDATE CASCADE ON DELETE SET NULL');
    }
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Customer's light / dark mode choice (My Account > Preferences); the shop is dark by default
try {
    $has_theme = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer'
                                AND COLUMN_NAME = 'theme'")->fetchColumn();
    if (!$has_theme) $pdo->exec("ALTER TABLE customer ADD COLUMN theme ENUM('dark','light') NOT NULL DEFAULT 'light' AFTER avatar_url");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Shop redesign (Dec 2026): light is the new default look. Accounts saved before then only had
// 'dark' because it was the old default, so they move to light once; the column default changes
// at the same time, which is what stops this from running again. Dark stays a choice in My Account.
try {
    $theme_default = $pdo->query("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS
                                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer' AND COLUMN_NAME = 'theme'")->fetchColumn();
    if ($theme_default !== false && trim((string)$theme_default, "'") === 'dark') {
        $pdo->exec("UPDATE customer SET theme = 'light'");
        $pdo->exec("ALTER TABLE customer ALTER COLUMN theme SET DEFAULT 'light'");
    }
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// When a customer agreed to the Terms and Privacy Policy (ticked on register.php).
try {
    $has_terms = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer'
                                AND COLUMN_NAME = 'terms_accepted_at'")->fetchColumn();
    if (!$has_terms) $pdo->exec('ALTER TABLE customer ADD COLUMN terms_accepted_at DATETIME NULL AFTER theme');
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// "In transit" order status (between Shipped and Delivered)
try {
    $status_type = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'status'")->fetchColumn();
    if ($status_type && strpos($status_type, 'in_transit') === false) {
        $pdo->exec("ALTER TABLE orders MODIFY status ENUM('pending','paid','shipped','in_transit','delivered','cancelled') NOT NULL DEFAULT 'pending'");
    }
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Extra product photos / videos (the gallery on the product page). equipment.image_url stays the main photo.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_media (
        media_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
        equipment_id INT UNSIGNED NOT NULL,
        media_type   ENUM('image','video') NOT NULL,
        file_path    VARCHAR(255) NOT NULL,
        sort_order   INT NOT NULL DEFAULT 0,
        created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (media_id),
        KEY idx_media_equipment (equipment_id, sort_order),
        CONSTRAINT fk_media_equipment FOREIGN KEY (equipment_id)
          REFERENCES equipment (equipment_id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Customer inbox: order / payment updates shown under the mail icon in the navbar.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS notification (
        notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        customer_id     INT UNSIGNED NOT NULL,
        order_id        INT UNSIGNED NULL,
        message         VARCHAR(255) NOT NULL,
        is_read         TINYINT(1) NOT NULL DEFAULT 0,
        created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (notification_id),
        KEY idx_notification_customer (customer_id, is_read),
        CONSTRAINT fk_notification_customer FOREIGN KEY (customer_id)
          REFERENCES customer (customer_id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Message box between customers and the shop owner (messages.php, admin/messages.php, includes/messages.php).
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS conversation (
        conversation_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        customer_id     INT UNSIGNED NOT NULL,
        equipment_id    INT UNSIGNED NULL,
        subject         VARCHAR(150) NOT NULL,
        status          ENUM('open','closed') NOT NULL DEFAULT 'open',
        customer_unread TINYINT(1) NOT NULL DEFAULT 0,
        admin_unread    TINYINT(1) NOT NULL DEFAULT 1,
        last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (conversation_id),
        KEY idx_conversation_customer (customer_id),
        CONSTRAINT fk_conversation_customer FOREIGN KEY (customer_id)
          REFERENCES customer (customer_id) ON UPDATE CASCADE ON DELETE CASCADE,
        CONSTRAINT fk_conversation_equipment FOREIGN KEY (equipment_id)
          REFERENCES equipment (equipment_id) ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS message (
        message_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
        conversation_id INT UNSIGNED NOT NULL,
        sender          ENUM('customer','admin') NOT NULL,
        admin_id        INT UNSIGNED NULL,
        body            TEXT NOT NULL,
        created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (message_id),
        KEY idx_message_conversation (conversation_id),
        CONSTRAINT fk_message_conversation FOREIGN KEY (conversation_id)
          REFERENCES conversation (conversation_id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// Rate limiting (login attempts, verification emails): one row per attempt, see rate_count().
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limit (
        id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        action     VARCHAR(30)  NOT NULL,
        rkey       VARCHAR(190) NOT NULL,
        created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_rate (action, rkey, created_at)
    ) ENGINE=InnoDB");
} catch (PDOException $e) { /* ignored on purpose: the check simply runs again on the next request */ }

// ---------- Small helpers ----------

/** Escape text before printing it in HTML (prevents XSS). */
function e($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }

/** Cap a name for display: at most $max characters, with "…" appended when it was cut.
 *  UTF-8 aware (counts characters, not bytes) so names like "José" cut safely. */
function name_limit($text, $max = 20) {
    $text = trim((string)$text);
    if ($text === '' || $max < 1) return $text;
    $len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($len <= $max) return $text;
    $head = function_exists('mb_substr') ? mb_substr($text, 0, $max - 1, 'UTF-8') : substr($text, 0, $max - 1);
    return $head . '…';
}

/** Format a number as pesos: 1500 -> ₱1,500.00 */
function peso($n) { return '₱' . number_format((float)$n, 2); }

/** Build a URL for a page or file, e.g. url('products.php') */
function url($path = '') { return BASE_URL . '/' . ltrim($path, '/'); }

/** URL of a CSS/JS file with ?v=<last change time>, so browsers fetch it again after every edit
 *  instead of showing an old cached copy. */
function asset($path) {
    $file = ROOT_PATH . '/' . ltrim($path, '/');
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Redirect to a page inside the site and stop. */
function redirect($path) { header('Location: ' . url($path)); exit; }

/** Store a one-time message (type: success | error | info). */
function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }

/** Print and clear the stored messages. */
function show_flash() {
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        // .flash: main.js hides it after 5 s, or straight away when the X is clicked
        echo '<div class="alert alert-' . e($type) . ' flash" role="status">' . e($msg)
           . '<button type="button" class="alert-close" aria-label="Close message" title="Close">&times;</button></div>';
    }
    unset($_SESSION['flash']);
}

// ---------- CSRF protection ----------
// Every POST form must include csrf_field(). We check the token here automatically.
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid form token. Please go back, refresh the page and try again.');
    }
}

// ---------- Settings (shop info, GCash details) ----------
function settings() {
    global $pdo; static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache;
}
function setting($key, $default = '') { return settings()[$key] ?? $default; }

// ---------- Login / roles ----------
function is_logged_in() { return isset($_SESSION['customer_id']); }
function is_admin_logged_in() { return isset($_SESSION['admin_id']); }

/** Customers must log in to check out / see their account. */
function require_login() {
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        $next = basename($_SERVER['SCRIPT_NAME']);
        // keep a simple "?name=number" so the customer comes back to the same page (e.g. checkout.php?buy_now=1)
        if (preg_match('/^[a-z_]+=\d+$/', $_SERVER['QUERY_STRING'] ?? '')) $next .= '?' . $_SERVER['QUERY_STRING'];
        redirect('login.php?next=' . urlencode($next));
    }
}

/** Admin pages: must be logged in as admin/staff. $roles limits the page to certain roles. */
function require_admin(array $roles = []) {
    if (!is_admin_logged_in()) { redirect('admin/login.php'); }
    if ($roles && !in_array($_SESSION['admin_role'], $roles, true)) {
        flash('error', 'You do not have permission to open that page.');
        redirect('admin/index.php');
    }
}

// ---------- File uploads (images / videos) ----------

/**
 * Save an uploaded image. Returns [relative_path, error_message].
 * relative_path is null when nothing was uploaded or something was wrong.
 */
function upload_image($field, $folder) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    return save_image($_FILES[$field], $folder);
}

/** Save one entry of $_FILES (see uploaded_files()) as an image. Returns [relative_path, error_message]. */
function save_image($f, $folder) {
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK)  return [null, 'Upload failed (file may be too large for the server).'];
    if ($f['size'] > MAX_IMAGE_SIZE)    return [null, 'Image is too big. Maximum is ' . (MAX_IMAGE_SIZE / 1048576) . ' MB.'];

    // Check the REAL file type (not just the extension)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime]) || !@getimagesize($f['tmp_name'])) return [null, 'Only JPG, PNG, WEBP or GIF images are allowed.'];

    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];   // random safe file name
    // Make sure the destination folder exists (it may be missing on a fresh checkout/XAMPP copy).
    $folder = trim($folder, '/');
    if ($folder === '' || str_contains($folder, '..')) return [null, 'Invalid upload folder.'];
    $dir = ROOT_PATH . "/$folder";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return [null, 'Could not save the image. Upload folder is missing and could not be created.'];
    }
    if (!is_writable($dir)) return [null, 'Could not save the image. Check folder permissions.'];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) return [null, 'Could not save the image. Check folder permissions.'];
    return ["$folder/$name", null];
}

/** Save an uploaded MP4 video into assets/videos. Returns [relative_path, error]. */
function upload_video($field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    return save_video($_FILES[$field]);
}

/** Save one entry of $_FILES (see uploaded_files()) as an MP4 video. Returns [relative_path, error]. */
function save_video($f) {
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Video upload failed. The file may be larger than the server limit (upload_max_filesize).'];
    if ($f['size'] > MAX_VIDEO_SIZE)   return [null, 'Video is too big. Maximum is ' . (MAX_VIDEO_SIZE / 1048576) . ' MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($mime !== 'video/mp4') return [null, 'Only MP4 videos are allowed.'];
    $name = bin2hex(random_bytes(12)) . '.mp4';
    $dir = ROOT_PATH . '/assets/videos';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return [null, 'Could not save the video. Upload folder is missing and could not be created.'];
    }
    if (!is_writable($dir)) return [null, 'Could not save the video. Check folder permissions.'];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) return [null, 'Could not save the video. Check folder permissions.'];
    return ["assets/videos/$name", null];
}

/** Files from a multi-file input (<input type="file" name="x[]" multiple>) as a plain list of $_FILES-style arrays. */
function uploaded_files($field) {
    $list = [];
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) return $list;
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $list[] = ['name' => $name, 'tmp_name' => $_FILES[$field]['tmp_name'][$i],
                   'size' => $_FILES[$field]['size'][$i], 'error' => $_FILES[$field]['error'][$i]];
    }
    return $list;
}

/** Extra photos / videos of a product, in display order. */
function product_media($eid) {
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM product_media WHERE equipment_id = ? ORDER BY sort_order, media_id');
    $st->execute([(int)$eid]);
    return $st->fetchAll();
}

/** Delete a file we previously saved (only inside uploads/ or assets/videos/). */
function delete_file($relPath) {
    if ($relPath && preg_match('#^(uploads/(products|proofs|posters|settings|reviews|avatars)|assets/videos)/[A-Za-z0-9._-]+$#', $relPath)) {
        @unlink(ROOT_PATH . '/' . $relPath);
    }
}

/** Round profile picture: the uploaded photo, or the first letter of the name on an orange circle. */
function avatar_html($path, $name, $size = 36) {
    $style = 'width:' . (int)$size . 'px;height:' . (int)$size . 'px;font-size:' . round($size * .45) . 'px';
    if ($path) return '<img class="avatar" src="' . e(url($path)) . '" alt="" style="' . $style . '">';
    $letter = function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim((string)$name) ?: '?', 0, 1)) : strtoupper(substr(trim((string)$name) ?: '?', 0, 1));
    return '<span class="avatar avatar-letter" aria-hidden="true" style="' . $style . '">' . e($letter) . '</span>';
}

/** Receipt icon (a paper slip with a torn bottom edge and text lines), used on the receipt buttons. */
function icon_receipt($size = 18) {
    return '<svg class="btn-svg" viewBox="0 0 24 24" width="' . (int)$size . '" height="' . (int)$size . '" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . '<path d="M5 2h14v20l-2.33-1.5L14.33 22 12 20.5 9.67 22 7.33 20.5 5 22z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg>';
}

/** "Add to cart" icon: the navbar's cart drawing, scaled down a little and moved down-left to make room
    for a large + in the top-right corner (used on the add-to-cart buttons). */
function icon_cart_plus($size = 22) {
    return '<svg viewBox="0 0 24 24" width="' . (int)$size . '" height="' . (int)$size . '" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . '<g transform="translate(-1 2.5) scale(.9)"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>'
         . '<path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></g>'
         . '<path d="M18.5 .5v6M15.5 3.5h6"/></svg>';
}

/** Admin light/dark mode: put in <head> so the saved choice is applied before the page is drawn (no white flash).
 *  Saved choice wins; with none saved, the computer's own light/dark setting is used. */
function admin_theme_script() {
    return "<script>(function(){var t=null;try{t=localStorage.getItem('admin-theme');}catch(e){}"
         . "if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)t='dark';"
         . "if(t==='dark')document.documentElement.setAttribute('data-theme','dark');})();</script>";
}

/** Icon-only light/dark mode button (click handled in assets/js/main.js). */
function theme_toggle_button($extra_class = '') {
    return '<button type="button" class="theme-toggle' . ($extra_class ? ' ' . e($extra_class) : '') . '" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">'
         . '<svg class="icon-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>'
         . '<svg class="icon-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4"/>'
         . '<path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg></button>';
}

/** "Add to cart" (cart icon) + "Buy now" buttons for one product. $qty_field adds a quantity box (product page). */
function buy_buttons($p, $qty_field = false) {
    $html = '<form method="post" action="' . e(url('cart.php')) . '" class="buy-row' . ($qty_field ? '' : ' buy-row-sm') . '">'
          . csrf_field() . '<input type="hidden" name="equipment_id" value="' . (int)$p['equipment_id'] . '">';
    if ($qty_field) {
        $html .= '<div><label for="qty">Quantity</label><input type="number" id="qty" name="quantity" value="1" min="1" max="'
               . (int)$p['stock_quantity'] . '"></div>';
    }
    return $html
         . '<button class="btn btn-outline btn-icon" type="submit" name="action" value="add" title="Add to cart" aria-label="Add to cart">'
         . icon_cart_plus($qty_field ? 24 : 20) . '</button>'
         . '<button class="btn' . ($qty_field ? '' : ' btn-sm') . ' btn-buy" type="submit" name="action" value="buy_now">Buy now</button></form>';
}

/** Product image URL, or a placeholder when none. */
function product_image($path) { return url($path ?: 'assets/images/placeholder.svg'); }

/** Square product photo + name, same look as the cart rows (checkout, order page, order progress).
    $link = false leaves out the links (e.g. inside a card that is already one big link). */
function product_line($id, $name, $image, $link = true, $suffix = '') {
    $img  = '<img class="cart-thumb" src="' . e(product_image($image)) . '" alt="" width="56" height="56" loading="lazy">';
    $text = e($name) . $suffix;
    if ($link) {
        $href = e(url('product.php?id=' . (int)$id));
        $img  = '<a href="' . $href . '">' . $img . '</a>';
        $text = '<a href="' . $href . '">' . $text . '</a>';
    }
    return '<div class="cart-product">' . $img . '<span>' . $text . '</span></div>';
}

/** Only accept Facebook video links. */
function is_facebook_url($u) { return (bool)preg_match('#^https://((www|m|web)\.)?facebook\.com/|^https://fb\.watch/#i', $u); }

/**
 * "Share > Copy link" short links (facebook.com/share/..., fb.watch/...) are only redirects.
 * The embed player cannot read them, so they must be resolved to the real video URL first.
 */
function is_facebook_share_url($u) { return (bool)preg_match('#^https://((www|m|web)\.)?facebook\.com/(share|r)/|^https://fb\.watch/#i', $u); }

/** Follow a Facebook short link to the real video URL (returns the input unchanged if it is already a full link). */
function facebook_canonical_url($u) {
    $u = trim((string)$u);
    if (!is_facebook_share_url($u) || !function_exists('curl_init')) return $u;
    $ch = curl_init($u);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
    ]);
    curl_exec($ch);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return facebook_clean_url($final ?: $u);
}

/** Drop the tracking parameters (rdid, share_url, ...) Facebook adds when you copy a link. */
function facebook_clean_url($u) {
    $bits = parse_url((string)$u);
    if (!$bits || empty($bits['host'])) return (string)$u;
    $drop = ['rdid', 'share_url', 'mibextid', 'sfnsn', 'extid', 'refsrc', '_rdr', 'locale'];
    parse_str($bits['query'] ?? '', $q);
    foreach ($drop as $k) unset($q[$k]);
    $clean = 'https://' . $bits['host'] . ($bits['path'] ?? '');
    return $q ? $clean . '?' . http_build_query($q) : $clean;
}

/** Links the Facebook player can really embed: /videos/<id>, /reel/<id>, /watch/?v=<id>. */
function is_embeddable_facebook_url($u) { return (bool)preg_match('#/(videos|reel|watch)/|/(video|permalink)\.php#i', (string)$u); }

/** URL for Facebook's video player iframe. */
function facebook_embed_src($u, $autoplay = false) {
    // $autoplay: start playing on its own, muted (browsers only allow silent autoplay);
    // the player's speaker button turns the sound on.
    return 'https://www.facebook.com/plugins/video.php?show_text=false'
         . ($autoplay ? '&autoplay=true&mute=1' : '')
         . '&href=' . urlencode(facebook_clean_url(facebook_canonical_url($u)));
}

// ---------- Shopping cart ----------
// Guests: cart lives in the session. Logged-in customers: cart lives in the database
// (tables cart + cart_item). When a guest logs in, the two carts are merged.

function cart_id() {
    global $pdo;
    $st = $pdo->prepare("SELECT cart_id FROM cart WHERE customer_id = ? AND status = 'active' LIMIT 1");
    $st->execute([$_SESSION['customer_id']]);
    $id = $st->fetchColumn();
    if (!$id) {
        $pdo->prepare('INSERT INTO cart (customer_id) VALUES (?)')->execute([$_SESSION['customer_id']]);
        $id = $pdo->lastInsertId();
    }
    return (int)$id;
}

/** Returns [equipment_id => quantity]. */
function cart_map() {
    global $pdo;
    if (is_logged_in()) {
        $st = $pdo->prepare('SELECT equipment_id, quantity FROM cart_item WHERE cart_id = ?');
        $st->execute([cart_id()]);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $_SESSION['cart'] ?? [];
}

/** Set the quantity of one product in the cart (0 removes it). */
function cart_set($eid, $qty) {
    global $pdo;
    $eid = (int)$eid; $qty = (int)$qty;
    if (is_logged_in()) {
        if ($qty <= 0) {
            $pdo->prepare('DELETE FROM cart_item WHERE cart_id = ? AND equipment_id = ?')->execute([cart_id(), $eid]);
        } else {
            $pdo->prepare('INSERT INTO cart_item (cart_id, equipment_id, quantity) VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)')->execute([cart_id(), $eid, $qty]);
        }
    } else {
        if ($qty <= 0) unset($_SESSION['cart'][$eid]); else $_SESSION['cart'][$eid] = $qty;
    }
}

function cart_clear() {
    global $pdo;
    if (is_logged_in()) { $pdo->prepare('DELETE FROM cart_item WHERE cart_id = ?')->execute([cart_id()]); }
    else { unset($_SESSION['cart']); }
}

/** Cart lines with product info: name, price, image_url, stock_quantity, quantity.
 *  $map = [equipment_id => quantity] to use instead of the cart (the "Buy now" item). */
function cart_items($map = null) {
    global $pdo;
    $map = $map ?? cart_map();
    if (!$map) return [];
    $marks = implode(',', array_fill(0, count($map), '?'));
    $st = $pdo->prepare("SELECT equipment_id, name, price, image_url, stock_quantity FROM equipment
                         WHERE equipment_id IN ($marks) AND status = 'active'");
    $st->execute(array_keys($map));
    $items = $st->fetchAll();
    foreach ($items as &$it) { $it['quantity'] = (int)$map[$it['equipment_id']]; }
    return $items;
}

function cart_count() { return array_sum(cart_map()); }

/** Called right after login: move the guest cart into the customer's saved cart. */
function cart_merge_guest() {
    $guest = $_SESSION['cart'] ?? [];
    unset($_SESSION['cart']);
    $saved = cart_map();
    foreach ($guest as $eid => $qty) { cart_set($eid, ($saved[$eid] ?? 0) + $qty); }
}

// ---------- Inventory helpers ----------
// Stock moves between these statuses:
//   available (= equipment.stock_quantity)  ->  reserved (order placed, not yet paid)
//   reserved -> sold (order paid/shipped/delivered)   |   -> available again if cancelled

/**
 * Change one inventory bucket by $delta.
 * $mark_added = true records the change as stock being ADDED: it stamps
 * equipment.last_restocked_at, the "Date stock added" shown in Admin > Inventory.
 * The stamp only happens when the available quantity actually goes up.
 */
function inv_change($eid, $status, $delta, $admin_id = null, $mark_added = false) {
    global $pdo;
    if ($status === 'available') {
        $pdo->prepare('UPDATE equipment SET stock_quantity = GREATEST(0, CAST(stock_quantity AS SIGNED) + ?),
                              last_restocked_at = IF(?, NOW(), last_restocked_at)
                       WHERE equipment_id = ?')
            ->execute([$delta, ($mark_added && $delta > 0) ? 1 : 0, $eid]);
        // keep the "available" row in the inventory table equal to the product's stock
        $pdo->prepare("INSERT INTO inventory (equipment_id, quantity, status, admin_id)
                       SELECT equipment_id, stock_quantity, 'available', ? FROM equipment WHERE equipment_id = ?
                       ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), admin_id = VALUES(admin_id)")
            ->execute([$admin_id, $eid]);
    } else {
        $pdo->prepare('INSERT INTO inventory (equipment_id, status, quantity, admin_id) VALUES (?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE quantity = GREATEST(0, CAST(quantity AS SIGNED) + ?), admin_id = VALUES(admin_id)')
            ->execute([$eid, $status, max(0, $delta), $admin_id, $delta]);
    }
}

function inventory_move($eid, $from, $to, $qty, $admin_id = null) {
    if ($from === $to) return;
    inv_change($eid, $from, -$qty, $admin_id);
    inv_change($eid, $to,   +$qty, $admin_id);
}

/** Statuses an admin can set. Cash on Delivery orders skip "paid": the money is collected on delivery
    (set_order_status() records that cash payment when a COD order is marked delivered). */
function order_statuses($payment_method) {
    $all = ['pending', 'paid', 'shipped', 'in_transit', 'delivered', 'cancelled'];
    return $payment_method === 'cod' ? array_values(array_diff($all, ['paid'])) : $all;
}

/** Which inventory bucket an order's items sit in for each order status. */
function order_bucket($status) {
    return ['pending' => 'reserved', 'paid' => 'sold', 'shipped' => 'sold', 'in_transit' => 'sold', 'delivered' => 'sold', 'cancelled' => 'available'][$status];
}

/** Change an order's status and move its items between inventory buckets. Returns true/false. */
function set_order_status($order_id, $new, $admin_id = null) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT status FROM orders WHERE order_id = ? FOR UPDATE');
        $st->execute([$order_id]);
        $old = $st->fetchColumn();
        if ($old === false || $old === $new) { $pdo->rollBack(); return true; }
        if ($old === 'cancelled') { $pdo->rollBack(); return false; }   // cancelled orders stay cancelled

        $from = order_bucket($old); $to = order_bucket($new);
        if ($from !== $to) {
            $items = $pdo->prepare('SELECT equipment_id, quantity FROM order_item WHERE order_id = ?');
            $items->execute([$order_id]);
            foreach ($items->fetchAll() as $it) { inventory_move($it['equipment_id'], $from, $to, $it['quantity'], $admin_id); }
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?')->execute([$new, $order_id]);
        // Cash on Delivery: the rider collected the money, so a delivered COD order is recorded as paid in cash
        if ($new === 'delivered') {
            $st = $pdo->prepare("SELECT o.payment_method, o.total_amount - COALESCE((SELECT SUM(p.amount) FROM payment p
                                        WHERE p.order_id = o.order_id AND p.payment_status = 'paid'), 0) AS due
                                 FROM orders o WHERE o.order_id = ?");
            $st->execute([$order_id]);
            $o = $st->fetch();
            if ($o['payment_method'] === 'cod' && $o['due'] > 0) {
                $pdo->prepare("INSERT INTO payment (order_id, verified_by, payment_method, amount, payment_status, payment_date, remarks)
                               VALUES (?, ?, 'cash', ?, 'paid', CURDATE(), 'Cash on delivery')")->execute([$order_id, $admin_id, $o['due']]);
            }
        }
        if ($new === 'shipped') {
            $pdo->prepare('UPDATE orders SET shipping_date = COALESCE(shipping_date, CURDATE()) WHERE order_id = ?')->execute([$order_id]);
        }
        $pdo->commit();
    } catch (Throwable $ex) { $pdo->rollBack(); throw $ex; }
    // Tell the customer when the SHOP changed the order (not when they cancelled it themselves)
    if ($admin_id !== null) notify_order($order_id, order_status_message($order_id, $new));
    return true;
}

// ---------- Customer notifications (mail icon in the navbar) ----------

/** Add a message to a customer's inbox. */
function notify($customer_id, $message, $order_id = null) {
    global $pdo;
    $pdo->prepare('INSERT INTO notification (customer_id, order_id, message) VALUES (?, ?, ?)')
        ->execute([(int)$customer_id, $order_id ? (int)$order_id : null, mb_substr($message, 0, 255)]);
}

/** Add a message to the inbox of the customer who owns an order. */
function notify_order($order_id, $message) {
    global $pdo;
    $st = $pdo->prepare('SELECT customer_id FROM orders WHERE order_id = ?'); $st->execute([$order_id]);
    if ($cid = $st->fetchColumn()) notify($cid, $message, $order_id);
}

function order_status_message($order_id, $status) {
    $n = '#' . (int)$order_id;
    return [
        'pending'   => "Order $n was moved back to pending.",
        'paid'      => "Order $n is fully paid and confirmed. We are preparing your items. Your receipt is ready on the order page.",
        'shipped'   => "Order $n has been shipped and is on its way!",
        'in_transit' => "Order $n is in transit with our rider and will arrive soon.",
        'delivered' => "Order $n was delivered. Enjoy your equipment, and leave us a review!",
        'cancelled' => "Order $n was cancelled by the shop.",
    ][$status] ?? "Order $n was updated.";
}

/** Number of unread order updates for the logged-in customer. */
function unread_notification_count() {
    global $pdo;
    if (!is_logged_in()) return 0;
    $st = $pdo->prepare('SELECT COUNT(*) FROM notification WHERE customer_id = ? AND is_read = 0');
    $st->execute([$_SESSION['customer_id']]);
    return (int)$st->fetchColumn();
}

/** Number of conversations with an unread reply from the shop. */
function unread_message_count() {
    global $pdo;
    if (!is_logged_in()) return 0;
    $st = $pdo->prepare('SELECT COUNT(*) FROM conversation WHERE customer_id = ? AND customer_unread = 1');
    $st->execute([$_SESSION['customer_id']]);
    return (int)$st->fetchColumn();
}

/** Total for the badge on the navbar mail icon. */
function unread_count() { return unread_notification_count() + unread_message_count(); }

// ---------- Orders & payments helpers ----------

/**
 * Load orders together with paid amount and number of payments waiting for verification.
 * $where is extra SQL (e.g. 'AND o.customer_id = ?'), $params are its values.
 */
function fetch_orders($where = '', $params = []) {
    global $pdo;
    $st = $pdo->prepare("SELECT o.*, c.full_name AS customer_name,
            COALESCE((SELECT SUM(p.amount) FROM payment p WHERE p.order_id = o.order_id AND p.payment_status = 'paid'), 0) AS paid_amount,
            (SELECT COUNT(*) FROM payment p WHERE p.order_id = o.order_id AND p.payment_status = 'pending') AS pending_count
        FROM orders o JOIN customer c ON c.customer_id = o.customer_id
        WHERE 1=1 $where ORDER BY o.order_id DESC");
    $st->execute($params);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['balance']   = max(0, $r['total_amount'] - $r['paid_amount']);
        $r['pay_state'] = payment_state($r);
    }
    return $rows;
}

/** Returns 'Paid', 'Pending Verification', 'Partially Paid' or 'Unpaid'. */
function payment_state($o) {
    if ($o['paid_amount'] >= $o['total_amount'] && $o['total_amount'] > 0) return 'Paid';
    if ($o['pending_count'] > 0) return 'Pending Verification';
    if ($o['paid_amount'] > 0)   return 'Partially Paid';
    return 'Unpaid';
}

/** After a payment is verified: if an online (GCash) order is fully paid, mark it Paid. COD orders have no Paid step. */
function refresh_order_after_payment($order_id, $admin_id = null) {
    $rows = fetch_orders('AND o.order_id = ?', [$order_id]);
    if ($rows && $rows[0]['payment_method'] !== 'cod' && $rows[0]['status'] === 'pending' && $rows[0]['pay_state'] === 'Paid') {
        set_order_status($order_id, 'paid', $admin_id);
    }
}

/** Readable name for a status value: "in_transit" -> "In transit". */
function status_label($s) { return ucfirst(str_replace('_', ' ', $s)); }

/** Coloured label for a status word. */
function badge($text) {
    $class = strtolower(preg_replace('/[^a-z]+/i', '-', $text));
    return '<span class="badge badge-' . e($class) . '">' . e(status_label($text)) . '</span>';
}

/** Five star glyphs for a rating (first $n filled). Used by reviews.php and Admin > Reviews. */
function stars_display($rating) {
    $n = (int)$rating;
    $out = '<span class="stars" role="img" aria-label="' . $n . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="star' . ($i <= $n ? ' on' : '') . '" aria-hidden="true">&#9733;</span>';
    }
    return $out . '</span>';
}

/** Trash-can glyph for icon-only delete buttons (2px stroke, inherits currentColor). */
function trash_icon($size = 16) {
    return '<svg viewBox="0 0 24 24" width="' . (int)$size . '" height="' . (int)$size . '" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>'
         . '<path d="M10 11v6"/><path d="M14 11v6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
}

// ---------- Password field with a show/hide (eye) button ----------

/**
 * Password input + label + an eye button so you can see what you typed.
 * The button itself is wired up by assets/js/main.js (toggle in .pw-toggle).
 *
 *   <?= pw_field('password', 'password', 'Password', 'minlength="8" required') ?>
 *
 * $id    = input id (and what the label points at)  $name = form field name
 * $label = text shown above the input              $extra = extra input attributes
 */
function pw_field($id, $name, $label, $extra = '', $after = '') {
    $eye = '<svg class="icon-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    $eye_off = '<svg class="icon-eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94'
         . 'M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>'
         . '<line x1="1" y1="1" x2="23" y2="23"/></svg>';
    // A label ending in " *" gets a red asterisk (required field), like the other register fields.
    $label_html = substr($label, -2) === ' *' ? e(substr($label, 0, -2)) . ' <span class="req">*</span>' : e($label);
    return '<div class="form-group"><label for="' . e($id) . '">' . $label_html . '</label>'
         . '<div class="pw-field"><input type="password" id="' . e($id) . '" name="' . e($name) . '"'
         . ($extra !== '' ? ' ' . $extra : '') . '>'
         . '<button type="button" class="pw-toggle" aria-label="Show password" aria-pressed="false" '
         . 'title="Show password">' . $eye . $eye_off . '</button></div>' . $after . '</div>';
}

/** Red "This field is required." style message under a field. $errors = ['field' => 'message']. */
function field_error(array $errors, $field) {
    return '<p class="field-error" data-for="' . e($field) . '"' . (isset($errors[$field]) ? '' : ' hidden') . '>'
         . e($errors[$field] ?? '') . '</p>';
}

// ---------- Rate limiting ----------

/** Record one attempt of $action (e.g. 'login_fail') for $key (e.g. an email or IP). */
function rate_hit($action, $key) {
    global $pdo;
    $pdo->prepare('INSERT INTO rate_limit (action, rkey) VALUES (?, ?)')->execute([$action, substr((string)$key, 0, 190)]);
    if (random_int(1, 50) === 1) $pdo->exec('DELETE FROM rate_limit WHERE created_at < NOW() - INTERVAL 1 DAY');  // tidy up now and then
}
/** How many attempts of $action for $key happened in the last $seconds. */
function rate_count($action, $key, $seconds) {
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM rate_limit WHERE action = ? AND rkey = ? AND created_at > NOW() - INTERVAL ? SECOND');
    $st->execute([$action, substr((string)$key, 0, 190), (int)$seconds]);
    return (int)$st->fetchColumn();
}
function client_ip() { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

// ---------- Email ----------

/** Is SMTP set up in config.php / config.local.php? */
function mail_configured() { return SMTP_HOST !== '' && SMTP_USER !== '' && SMTP_PASS !== ''; }

/** Send an email through SMTP (PHPMailer). Returns true when the server accepted it. */
function send_mail($to, $subject, $html, $text) {
    if (!mail_configured()) return false;
    require_once ROOT_PATH . '/vendor/autoload.php';
    $m = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host       = SMTP_HOST;
        $m->Port       = (int)SMTP_PORT;
        $m->SMTPAuth   = true;
        $m->Username   = SMTP_USER;
        $m->Password   = SMTP_PASS;
        $m->SMTPSecure = SMTP_SECURE === 'ssl' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $m->CharSet    = 'UTF-8';
        $m->Timeout    = 15;
        $m->setFrom(MAIL_FROM ?: SMTP_USER, MAIL_FROM_NAME);
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body    = $html;
        $m->AltBody = $text;
        $m->send();
        return true;
    } catch (Throwable $ex) {
        error_log('send_mail failed: ' . $m->ErrorInfo . ' ' . $ex->getMessage());
        return false;
    }
}

// ---------- Registration email verification (register.php -> verify.php) ----------
// The account is only created after the code is entered, so unverified emails never
// reach the customer table. The pending sign-up lives in $_SESSION['pending_reg'].
const OTP_TTL        = 600;  // code is valid for 10 minutes
const OTP_MAX_TRIES  = 5;    // wrong guesses before the code is thrown away
const OTP_RESEND_GAP = 60;   // seconds between "resend code" clicks

/**
 * Make a new 4-digit code for the pending sign-up and email it.
 * Returns '' on success, otherwise an error message for the customer.
 */
function send_registration_code() {
    $p = &$_SESSION['pending_reg'];
    $email = $p['email'];
    // Stop people using the form to flood someone's inbox (or our SMTP quota).
    if (rate_count('otp_email', strtolower($email), 3600) >= 5 || rate_count('otp_ip', client_ip(), 3600) >= 15) {
        return 'Too many codes were sent. Please wait an hour and try again.';
    }
    $code = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $p['code_hash'] = password_hash($code, PASSWORD_DEFAULT);
    $p['expires']   = time() + OTP_TTL;
    $p['tries']     = 0;
    $p['sent_at']   = time();
    unset($p['dev_code']);

    $shop = setting('shop_name', 'Kabakal Fitness');
    $html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222">'
          . '<p>Hi ' . e($p['first_name']) . ',</p>'
          . '<p>Your ' . e($shop) . ' verification code is:</p>'
          . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px;margin:16px 0">' . $code . '</p>'
          . '<p>It expires in 10 minutes. If you did not try to create an account, you can ignore this email.</p></div>';
    $text = "Hi {$p['first_name']},\n\nYour $shop verification code is: $code\n\nIt expires in 10 minutes. "
          . "If you did not try to create an account, you can ignore this email.";

    if (mail_configured()) {
        if (!send_mail($email, "$code is your $shop verification code", $html, $text)) {
            return 'We could not send the email right now. Please check the address or try again in a minute.';
        }
    } elseif (DEBUG) {
        $p['dev_code'] = $code;       // local testing only: verify.php shows it on screen
    } else {
        return 'Email sending is not set up yet. Please contact the shop.';
    }
    rate_hit('otp_email', strtolower($email));
    rate_hit('otp_ip', client_ip());
    return '';
}
