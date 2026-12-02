<?php
/** Home page: dark banner + facts strip, categories, featured products, promo videos (dark band), about + visit. */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/product_card.php';
$page_title = 'Home';
$main_class = '';   // home page uses a full-bleed hero + its own .container sections (no page padding)
$body_class = 'home';

// Visible promo videos (newest first)
$videos = $pdo->query("SELECT * FROM promo_video WHERE is_visible = 1 ORDER BY video_id DESC")->fetchAll();

// Categories that have at least one active product
$cats = $pdo->query("SELECT c.category_id, c.name, COUNT(e.equipment_id) AS n FROM category c
                     JOIN equipment e ON e.category_id = c.category_id AND e.status = 'active'
                     GROUP BY c.category_id, c.name ORDER BY c.name")->fetchAll();

// Featured products (fall back to newest if none are marked)
$featured = $pdo->query("SELECT e.*, c.name AS category_name FROM equipment e JOIN category c ON c.category_id = e.category_id
                         WHERE e.status = 'active' AND e.is_featured = 1 ORDER BY e.equipment_id DESC LIMIT 8")->fetchAll();
if (!$featured) {
    $featured = $pdo->query("SELECT e.*, c.name AS category_name FROM equipment e JOIN category c ON c.category_id = e.category_id
                             WHERE e.status = 'active' ORDER BY e.equipment_id DESC LIMIT 8")->fetchAll();
}
require __DIR__ . '/includes/header.php';
?>
<?php /* Banner intro animation (style.css "Phase 1 animations") plays once per visit (sessionStorage). Set here,
   before the banner is drawn, so nothing flashes; without JavaScript the banner is simply shown. */ ?>
<script>(function(){try{if(!sessionStorage.getItem('kb-intro')){document.documentElement.classList.add('intro');sessionStorage.setItem('kb-intro','1');}}catch(e){}})();</script>
<section class="hero">
  <div class="container hero-content">
    <h1><span class="hi-a">Build your</span> <span class="hi-punch">strength</span><span class="hi-dot">.</span><br><span class="hi-b">Build your gym.</span></h1>
    <p>Boxing gear, gym equipment and machines for gym owners, athletes and home workouts.</p>
    <?php /* Shop equipment + Visit the shop (map), then Facebook / Instagram icons. Each link prints
             only when it is filled in Admin > Settings. */ ?>
    <div class="hero-cta">
      <a class="btn" href="<?= url('products.php') ?>">Shop equipment</a>
      <?php if (setting('shop_map')): ?><a class="btn btn-outline" href="<?= e(setting('shop_map')) ?>" target="_blank" rel="noopener noreferrer">Visit the shop</a><?php endif; ?>
      <?php if (setting('shop_facebook') || setting('shop_instagram')): ?>
      <div class="hero-social">
        <?php if (setting('shop_facebook')): ?>
          <a href="<?= e(setting('shop_facebook')) ?>" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Facebook">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" /></svg>
          </a>
        <?php endif; ?>
        <?php if (setting('shop_instagram')): ?>
          <a href="<?= e(setting('shop_instagram')) ?>" target="_blank" rel="noopener noreferrer" title="Instagram" aria-label="Instagram">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="2" width="20" height="20" rx="5" ry="5" /><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" /><line x1="17.5" y1="6.5" x2="17.51" y2="6.5" /></svg>
          </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php /* The three things buyers ask before ordering; each matches the Terms (terms.php). */ ?>
<div class="hero-facts">
  <ul class="container">
    <li><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
      <span><b>Delivery anywhere in the Philippines</b>Or pick up at our Caloocan shop</span></li>
    <li><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      <span><b>Pay by GCash or cash on delivery</b>Your order is confirmed once payment is checked</span></li>
    <li><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
      <span><b>Warranty against factory defects</b><a href="<?= url('terms.php#warranty') ?>">How the warranty works</a></span></li>
  </ul>
</div>

<div class="container">
  <?php show_flash(); ?>

  <?php if ($cats): ?>
  <section class="section">
    <div class="section-head"><h2 class="section-title">Shop by category</h2><a href="<?= url('products.php') ?>">All products</a></div>
    <div class="cat-grid">
      <?php foreach ($cats as $c): ?>
        <a class="cat-tile" href="<?= url('products.php?category=' . (int)$c['category_id']) ?>">
          <span><b><?= e($c['name']) ?></b><small><?= (int)$c['n'] ?> product<?= (int)$c['n'] === 1 ? '' : 's' ?></small></span>
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="section">
    <div class="section-head"><h2 class="section-title">Featured equipment</h2><a href="<?= url('products.php') ?>">See everything</a></div>
    <?php if (!$featured): ?><p class="muted">No products yet. Please check back soon.</p><?php endif; ?>
    <div class="grid"><?php foreach ($featured as $p) product_card($p); ?></div>
  </section>
</div>

<?php if ($videos): ?>
<?php /* Videos play by themselves, muted (Facebook: its embed script, see main.js; MP4: the autoplay +
         muted attributes). The player's speaker button turns the sound on. */ ?>
<section class="video-band">
  <div class="container">
    <div class="section-head"><div><h2 class="section-title">See the gear in action</h2><p>Playing without sound. Tap a video's speaker to hear it.</p></div></div>
    <div class="video-grid">
      <?php foreach ($videos as $v): ?>
        <div class="video-card">
          <?php if ($v['source_type'] === 'facebook'): ?>
            <?php /* Facebook's own embed (main.js loads its script): the player is muted, then started */ ?>
            <div class="fb-video-box"><div class="fb-video" data-href="<?= e(facebook_clean_url(facebook_canonical_url($v['embed_url']))) ?>"
                 data-show-text="false" data-allowfullscreen="true" data-autoplay="true" data-lazy="true"></div></div>
          <?php else: ?>
            <video controls autoplay muted loop playsinline preload="metadata" poster="<?= e($v['poster'] ? url($v['poster']) : '') ?>">
              <source src="<?= e(url($v['file_path'])) ?>" type="video/mp4">
            </video>
          <?php endif; ?>
          <h3><?= e($v['title']) ?></h3>
          <?php if ($v['source_type'] === 'facebook'): ?>
            <p class="video-fallback muted">Not playing? <a href="<?= e($v['embed_url']) ?>" target="_blank" rel="noopener noreferrer">Watch it on Facebook</a></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="container">
  <section class="section about">
    <div class="about-grid">
      <div>
        <h2 class="section-title">About Kabakal</h2>
        <p class="about-text"><?= e(setting('shop_about')) ?></p>
      </div>
      <?php if (setting('shop_address') !== '' || setting('shop_phone') !== '' || setting('shop_mobile') !== ''): ?>
      <div class="visit-card">
        <h3>Visit the shop</h3>
        <?php if (setting('shop_address') !== ''): ?><p><?= e(setting('shop_address')) ?></p><?php endif; ?>
        <?php if (setting('shop_phone') !== '' || setting('shop_mobile') !== ''): ?>
          <p class="muted"><?= e(implode(' / ', array_filter([setting('shop_phone'), setting('shop_mobile')]))) ?></p>
        <?php endif; ?>
        <?php if (setting('shop_map') !== ''): ?><a class="btn btn-outline btn-sm" href="<?= e(setting('shop_map')) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
