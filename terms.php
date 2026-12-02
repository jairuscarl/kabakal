<?php
/** Terms and Conditions (linked in the footer; customers agree on register.php and checkout.php).
 *  Shop details (name, address, contact) come from Admin > Settings so they stay current. */
require_once __DIR__ . '/includes/init.php';
$page_title = 'Terms and Conditions';
$shop    = setting('shop_name', 'Kabakal Fitness Equipment');
$address = setting('shop_address');
$email   = setting('shop_email');
$phone   = implode(' / ', array_filter([setting('shop_phone'), setting('shop_mobile')]));
const TERMS_UPDATED = 'December 3, 2026';
require __DIR__ . '/includes/header.php';
?>
<article class="legal">
  <header class="legal-head">
    <h1>Terms and Conditions</h1>
    <p class="muted">Last updated <?= TERMS_UPDATED ?></p>
    <p>These terms apply when you create an account, place an order or use this website. By ticking
       &ldquo;I agree&rdquo; when you register or order, you accept them together with our
       <a href="<?= url('privacy.php') ?>">Privacy Policy</a>. Please read them before you buy.</p>
  </header>

  <nav class="legal-toc" aria-label="On this page">
    <a href="#about">Who we are</a><a href="#account">Your account</a><a href="#orders">Orders and prices</a>
    <a href="#payment">Payment</a><a href="#cancel">Cancelling</a><a href="#delivery">Delivery and pickup</a>
    <a href="#warranty">Warranty and returns</a><a href="#content">Reviews and messages</a>
    <a href="#liability">Liability</a><a href="#law">Law and disputes</a><a href="#contact">Contact</a>
  </nav>

  <section id="about">
    <h2>1. Who we are</h2>
    <p>This website is run by <?= e($shop) ?><?= $address !== '' ? ', ' . e($address) : '' ?> (&ldquo;we&rdquo;, &ldquo;us&rdquo;).
       We sell boxing gear, gym equipment and gym machines to customers in the Philippines.</p>
  </section>

  <section id="account">
    <h2>2. Your account</h2>
    <ul>
      <li>You need an account to order. Register with your real name and an email address you can open: we send a code to confirm it.</li>
      <li>You must be at least 18 years old, or have a parent or guardian agree to these terms for you.</li>
      <li>Keep your password to yourself. You are responsible for orders placed with your account. Tell us right away if you think someone else is using it.</li>
      <li>We may suspend or close an account that gives false details, abuses the website or breaks these terms.</li>
    </ul>
  </section>

  <section id="orders">
    <h2>3. Orders and prices</h2>
    <ul>
      <li>Prices are in Philippine pesos (&#8369;) and are the prices shown when you place your order. The delivery fee is not included (see <a href="#delivery">Delivery and pickup</a>).</li>
      <li>Placing an order is an offer to buy. We confirm it once your payment is checked (GCash) or once we contact you to arrange delivery (cash on delivery).</li>
      <li>Stock shown on the website is updated as orders come in, but mistakes can happen. If an item turns out to be unavailable, or a price was shown wrongly by obvious error, we will tell you and you may cancel. Any amount you already paid for that item is refunded in full.</li>
      <li>Photos show the product as accurately as we can. Colour, finish and packaging can differ slightly between batches.</li>
    </ul>
  </section>

  <section id="payment">
    <h2>4. Payment</h2>
    <ul>
      <li><b>GCash:</b> send the amount shown to the GCash account on the order page, then upload your receipt and reference number. Your payment counts once we have checked it. We may ask for another proof if the first one cannot be matched.</li>
      <li><b>Cash on delivery:</b> pay the rider or the shop in cash when you receive the item.</li>
      <li>Never send payment to any account other than the one shown on your order page. We will never ask for your GCash PIN or one-time codes.</li>
    </ul>
  </section>

  <section id="cancel">
    <h2>5. Cancelling an order</h2>
    <ul>
      <li>You can cancel an order yourself from its order page while it is still <b>pending</b> and before any payment has been sent.</li>
      <li>After that, message us. Once an order has been paid, packed or handed to a courier, a cancellation is up to us and may only be possible with a deduction for costs already spent, such as delivery.</li>
      <li>We may cancel an order that is not paid or confirmed within a reasonable time, or that we cannot deliver. If you already paid, you get a full refund.</li>
    </ul>
  </section>

  <section id="delivery">
    <h2>6. Delivery and pickup</h2>
    <ul>
      <li>We deliver anywhere in the Philippines. The delivery fee depends on the item's size and weight and your address. We contact you with the fee after you order, and you pay it separately.</li>
      <li>You can also pick up your order at our shop<?= $address !== '' ? ' (' . e($address) . ')' : '' ?> once we tell you it is ready.</li>
      <li>Delivery times are estimates and depend on the courier and your location.</li>
      <li>Check the item when it arrives. Note any visible damage on the courier's receipt and send us photos within 24 hours.</li>
      <li>Large machines may need assembly. Unless we agree otherwise in writing, assembly and carrying the item inside your home are not included.</li>
    </ul>
  </section>

  <section id="warranty">
    <h2>7. Warranty and returns</h2>
    <p><b>All sales are final.</b> We do not take back items because you changed your mind, ordered the wrong size or found a lower price.
       Items with a factory defect are covered by our warranty:</p>
    <ul>
      <li><b>How long:</b> the warranty period is the one stated on the product page or on your receipt. If none is stated, it is <b>7 days from delivery or pickup</b>.</li>
      <li><b>What it covers:</b> defects in materials or workmanship that were present when you received the item, such as broken welds, faulty parts, or items that arrived damaged or incomplete.</li>
      <li><b>What it does not cover:</b> normal wear and tear; damage from misuse, overloading, accidents, wrong assembly, repairs by others, or use against the instructions; and cosmetic marks that do not affect use.</li>
      <li><b>How to claim:</b> message us within the warranty period with your order number and photos or a video of the problem. Keep the item and its parts. We may ask you to bring or send the item for inspection.</li>
      <li><b>What we do:</b> if the defect is confirmed, we repair or replace the item or part. If neither is possible, we refund what you paid for the item.</li>
    </ul>
    <p>Nothing in these terms takes away the rights you have under the Consumer Act of the Philippines (Republic Act No. 7394) or other laws that cannot be waived.</p>
  </section>

  <section id="content">
    <h2>8. Reviews, photos and messages</h2>
    <ul>
      <li>Reviews and photos you post must be honest, about products you bought or used, and free of insults, other people's personal information, advertising or anything illegal.</li>
      <li>By posting, you let us show your review, photo and display name on this website. We may remove posts that break these rules.</li>
    </ul>
  </section>

  <section id="liability">
    <h2>9. Using the equipment, and our liability</h2>
    <ul>
      <li>Gym and boxing equipment can cause injury if used wrongly. Follow the instructions, check the item before each use, stay within its weight limits and get proper training. Consult a doctor before starting a new exercise program.</li>
      <li>We are not liable for injury or loss caused by misuse, wrong assembly or ignoring the instructions. We are also not liable for indirect losses such as lost income.</li>
      <li>Where the law does not allow these limits, they apply only as far as the law allows. Nothing here limits liability for our own fraud or gross negligence.</li>
    </ul>
  </section>

  <section id="law">
    <h2>10. Changes, law and disputes</h2>
    <ul>
      <li>We may update these terms. The date at the top shows the latest version. The version in force when you placed an order applies to that order.</li>
      <li>These terms are governed by the laws of the Philippines. Please contact us first so we can try to settle any problem. You may also contact the Department of Trade and Industry (DTI).</li>
    </ul>
  </section>

  <section id="contact">
    <h2>11. Contact</h2>
    <p><?= e($shop) ?><?= $address !== '' ? '<br>' . e($address) : '' ?>
      <?= $email !== '' ? '<br>Email: <a href="mailto:' . e($email) . '">' . e($email) . '</a>' : '' ?>
      <?= $phone !== '' ? '<br>Phone: ' . e($phone) : '' ?>
      <?= is_logged_in() ? '<br>Or send us a message from <a href="' . url('messages.php') . '">your inbox</a>.' : '' ?></p>
  </section>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
