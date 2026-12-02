<?php
/** Privacy Policy (Data Privacy Act of 2012, RA 10173). Linked in the footer; customers agree on
 *  register.php and checkout.php. Lists exactly what this website stores, so update it whenever a
 *  new kind of personal data is collected. */
require_once __DIR__ . '/includes/init.php';
$page_title = 'Privacy Policy';
$shop    = setting('shop_name', 'Kabakal Fitness Equipment');
$address = setting('shop_address');
$email   = setting('shop_email');
const PRIVACY_UPDATED = 'December 3, 2026';
require __DIR__ . '/includes/header.php';
?>
<article class="legal">
  <header class="legal-head">
    <h1>Privacy Policy</h1>
    <p class="muted">Last updated <?= PRIVACY_UPDATED ?></p>
    <p><?= e($shop) ?> (&ldquo;we&rdquo;) collects only the information needed to sell and deliver your
       equipment. This policy explains what we collect, why, who sees it and your rights under the
       Data Privacy Act of 2012 (Republic Act No. 10173).</p>
  </header>

  <nav class="legal-toc" aria-label="On this page">
    <a href="#collect">What we collect</a><a href="#why">Why we use it</a><a href="#share">Who we share it with</a>
    <a href="#cookies">Cookies</a><a href="#keep">How long we keep it</a><a href="#security">How we protect it</a>
    <a href="#rights">Your rights</a><a href="#contact">Contact</a>
  </nav>

  <section id="collect">
    <h2>1. What we collect</h2>
    <ul>
      <li><b>Account details:</b> first and last name, email address, mobile number (optional), delivery address (optional), profile picture (optional), your light or dark display choice, and when you agreed to these policies. Your password is stored only in scrambled (hashed) form; we cannot read it.</li>
      <li><b>Orders:</b> the items you buy, prices, the delivery address for each order, order status, and the reason if you cancel.</li>
      <li><b>Payments:</b> for GCash, the reference number and the receipt image you upload; the amount and whether it was verified. We never receive your GCash PIN or card details.</li>
      <li><b>Reviews and messages:</b> star ratings, review text and photos you post, likes, and the messages you exchange with the shop.</li>
      <li><b>Security records:</b> your IP address and the email address typed into the login or sign-up form, kept briefly to stop password guessing and email flooding.</li>
    </ul>
  </section>

  <section id="why">
    <h2>2. Why we use it</h2>
    <ul>
      <li>To create and secure your account, including emailing the code that confirms your address.</li>
      <li>To process, deliver and support your orders, check payments, handle warranty claims and send you order updates in your inbox.</li>
      <li>To answer your messages and show your reviews on the website.</li>
      <li>To keep the website safe and to meet legal duties such as keeping sales records.</li>
    </ul>
    <p>We use your data because it is needed to carry out your order (our contract with you), because the
       law requires it, for our legitimate interest in keeping the shop secure, or with your consent
       (for example, an optional profile picture). We do not sell your personal data, and we do not use it for advertising.</p>
  </section>

  <section id="share">
    <h2>3. Who we share it with</h2>
    <ul>
      <li><b>Couriers:</b> your name, phone number and delivery address, only to deliver your order.</li>
      <li><b>Service providers</b> that run the website for us: web hosting and the email service that sends verification codes. They may only use the data to provide that service.</li>
      <li><b>Authorities</b>, when the law or a lawful order requires it.</li>
    </ul>
    <p>Your reviews, review photos and display name are public on the website. Everything else is seen only by you and our staff.</p>
  </section>

  <section id="cookies">
    <h2>4. Cookies and outside services</h2>
    <ul>
      <li>We use one essential cookie that keeps you logged in and remembers your cart before you log in. It ends when you close your browser. A logged-in customer's cart is saved with their account. We do not use advertising or tracking cookies.</li>
      <li>Your browser also keeps a few small display notes for the current visit (for example, that the home page intro already played). They are not sent to us and are cleared when you close the tab.</li>
      <li>Our home page shows videos from our Facebook page. Facebook (Meta) may set its own cookies when those videos load; see Facebook's own privacy policy. Our pages also load fonts from Google Fonts, which receives your IP address.</li>
    </ul>
  </section>

  <section id="keep">
    <h2>5. How long we keep it</h2>
    <ul>
      <li>Account details: while your account is open. Ask us to close it at any time.</li>
      <li>Orders and payment records: as long as needed for warranty claims and as required by tax and accounting laws (generally up to 10 years), even after your account is closed.</li>
      <li>Security records (IP address and login attempts): deleted automatically after about one day.</li>
      <li>Sign-up details you entered before confirming your email are discarded if you do not finish signing up.</li>
    </ul>
  </section>

  <section id="security">
    <h2>6. How we protect it</h2>
    <p>Passwords are hashed. Logins, sign-ups and verification codes are rate-limited. Forms are protected
       against forged requests. Payment receipts are stored under random file names, and only you and our staff can see your orders.
       No system is perfectly secure. If a breach puts you at real risk, we will tell you and the National Privacy Commission as the law requires.</p>
  </section>

  <section id="rights">
    <h2>7. Your rights</h2>
    <p>Under the Data Privacy Act you have the right to be informed; to access your data; to have wrong data corrected;
       to object to processing; to have your data erased or blocked; to get a copy in a usable format; and to claim damages.
       You can update your name, phone, address and picture yourself in My Account. For anything else, contact us below.
       We may need to confirm it is really you, and we will reply within 30 days.</p>
    <p>If you believe we mishandled your data, you can complain to the National Privacy Commission (<a href="https://privacy.gov.ph" target="_blank" rel="noopener noreferrer">privacy.gov.ph</a>).</p>
  </section>

  <section id="contact">
    <h2>8. Contact</h2>
    <p>For privacy questions or requests, contact <?= e($shop) ?><?= $address !== '' ? ', ' . e($address) : '' ?><?= $email !== '' ? ', at <a href="mailto:' . e($email) . '">' . e($email) . '</a>' : '' ?>.</p>
    <p>We may update this policy; the date at the top shows the latest version. See also our <a href="<?= url('terms.php') ?>">Terms and Conditions</a>.</p>
  </section>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
