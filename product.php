<?php
/** Product details page. */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/reviews.php';

$st = $pdo->prepare("SELECT e.*, c.name AS category_name FROM equipment e
                     JOIN category c ON c.category_id = e.category_id
                     WHERE e.equipment_id = ? AND e.status = 'active'");
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) { flash('error', 'That product could not be found.'); redirect('products.php'); }

// Reviews: handle POST (post a review / like) first, then load this product's reviews.
review_handle_post('product.php?id=' . (int)$p['equipment_id'], (int)$p['equipment_id']);
$reviews = review_fetch((int)$p['equipment_id']);
$replies = review_replies($reviews);
[$total, $avg] = review_stats($reviews);

// Gallery: main photo first, then the extra photos / videos added in Admin > Products
$slides = array_merge([['media_type' => 'image', 'src' => product_image($p['image_url'])]],
    array_map(fn($m) => ['media_type' => $m['media_type'], 'src' => url($m['file_path'])], product_media($p['equipment_id'])));

$page_title = $p['name'];
require __DIR__ . '/includes/header.php';
?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('products.php') ?>">Products</a> /
  <a href="<?= url('products.php?category=' . (int)$p['category_id']) ?>"><?= e($p['category_name']) ?></a></nav>
<div class="detail">
  <div class="gallery" data-gallery>
    <div class="gallery-stage">
      <div class="gallery-track">
        <?php foreach ($slides as $i => $s): ?>
        <div class="gallery-slide" aria-hidden="<?= $i ? 'true' : 'false' ?>">
          <?php if ($s['media_type'] === 'video'): /* plays by itself, muted; the controls turn the sound on (main.js pauses it when you slide away) */ ?>
            <video src="<?= e($s['src']) ?>" controls muted autoplay loop playsinline preload="metadata"></video>
          <?php else: ?>
            <img src="<?= e($s['src']) ?>" alt="<?= e($p['name']) ?> — photo <?= $i + 1 ?>" data-fullscreen>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="gallery-expand" data-fullscreen aria-label="View fullscreen" title="View fullscreen">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
      </button>
      <button type="button" class="gallery-close" aria-label="Close fullscreen" title="Close (Esc)">&times;</button>
      <?php if (count($slides) > 1): ?>
        <button type="button" class="gallery-nav gallery-prev" aria-label="Previous">&#10094;</button>
        <button type="button" class="gallery-nav gallery-next" aria-label="Next">&#10095;</button>
        <span class="gallery-count">1 / <?= count($slides) ?></span>
      <?php endif; ?>
    </div>
    <?php if (count($slides) > 1): ?>
    <div class="gallery-thumbs">
      <?php foreach ($slides as $i => $s): ?>
      <button type="button" class="gallery-thumb<?= $i ? '' : ' active' ?>" aria-label="Show item <?= $i + 1 ?>">
        <?php if ($s['media_type'] === 'video'): ?>
          <video src="<?= e($s['src']) ?>#t=0.5" preload="metadata" muted></video><span class="play-icon">&#9654;</span>
        <?php else: ?>
          <img src="<?= e($s['src']) ?>" alt="">
        <?php endif; ?>
      </button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="buy-box">
    <span class="card-cat"><?= e($p['category_name']) ?></span>
    <h1><?= e($p['name']) ?></h1>
    <div class="price"><?= peso($p['price']) ?></div>
    <?php if ($p['stock_quantity'] > 0): ?>
      <span class="stock"><?= (int)$p['stock_quantity'] ?> in stock</span>
    <?php else: ?>
      <span class="stock stock-out">Out of stock</span>
    <?php endif; ?>
    <p class="desc"><?= nl2br(e($p['description'] ?: 'Contact the shop for more details about this item.')) ?></p>

    <?php if ($p['stock_quantity'] > 0): ?>
      <?= buy_buttons($p, true) ?>
    <?php else: ?>
      <p class="muted">This item is out of stock right now. Message the shop to ask when it is back.</p>
    <?php endif; ?>
    <?php $ask = 'messages.php?product=' . (int)$p['equipment_id']; ?>
    <?php /* What happens after you buy: the same rules as terms.php */ ?>
    <ul class="buy-notes">
      <li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
        <span><b>Delivery fee is quoted after you order.</b> We deliver anywhere in the Philippines, or pick it up at our Caloocan shop.</span></li>
      <li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        <span><b>GCash or cash on delivery.</b></span></li>
      <li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        <span><b>Warranty against factory defects:</b> 7 days from delivery unless a longer warranty is stated above. <a href="<?= url('terms.php#warranty') ?>">Warranty terms</a></span></li>
    </ul>
    <p><a class="btn btn-outline btn-sm" href="<?= url(is_logged_in() ? $ask : 'login.php?next=' . urlencode($ask)) ?>">Ask the shop about this product</a></p>
  </div>
</div>
<h2>Customer reviews</h2>
<div class="review-summary">
  <?php if ($reviews): ?>
    <span class="review-avg-num"><?= number_format($avg, 1) ?></span>
    <?= stars_display((int)round($avg)) ?>
    <span class="muted">from <?= (int)$total ?> review<?= $total === 1 ? '' : 's' ?></span>
  <?php else: ?>
    <span class="muted">No reviews yet — be the first to review this product.</span>
  <?php endif; ?>
</div>

<?php if (is_logged_in()): ?>
  <h3>Write a review</h3>
  <?= review_form('product.php?id=' . (int)$p['equipment_id'], (int)$p['equipment_id']) ?>
<?php else: ?>
  <div class="form-box review-form">
    <h3>Write a review</h3>
    <p class="muted">Log in to rate this product 1 to 5 stars, write a comment and add a photo of your gear.</p>
    <a class="btn" href="<?= url('login.php?next=' . urlencode('product.php?id=' . (int)$p['equipment_id'])) ?>">Log in to review</a>
  </div>
<?php endif; ?>

<?php if ($reviews): /* none yet: the summary bar above already says so */ ?>
  <div class="review-list">
    <?php foreach ($reviews as $r): ?>
      <?= review_card($r, $replies, false) ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
