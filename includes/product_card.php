<?php
/** Prints one product card. $p needs: equipment_id, name, price, image_url, stock_quantity, category_name
 *  The photo sits whole in a pale well (style.css .card img); the title link covers the whole card. */
function product_card($p) {
    $link = url('product.php?id=' . (int)$p['equipment_id']);
    $in_stock = $p['stock_quantity'] > 0; ?>
  <article class="card">
    <a href="<?= $link ?>" tabindex="-1" aria-hidden="true">
      <img src="<?= e(product_image($p['image_url'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="400" height="400">
    </a>
    <div class="card-body">
      <span class="card-cat"><?= e($p['category_name']) ?></span>
      <h3><a href="<?= $link ?>"><?= e($p['name']) ?></a></h3>
      <span class="price"><?= peso($p['price']) ?></span>
      <span class="stock<?= $in_stock ? '' : ' stock-out' ?>"><?= $in_stock ? 'In stock' : 'Out of stock' ?></span>
      <?php if ($in_stock): ?>
        <?= buy_buttons($p) ?>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= $link ?>">View details</a>
      <?php endif; ?>
    </div>
  </article>
<?php }
