/* assets/js/main.js - small helpers for the whole site */

// Mobile menu button
document.querySelectorAll('.nav-toggle').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var links = document.getElementById('nav-links') || document.querySelector('.admin-nav');
    var open = links.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
  });
});

// Ask "Are you sure?" on any button/form marked data-confirm="message"
document.addEventListener('submit', function (ev) {
  var msg = ev.target.getAttribute('data-confirm');
  if (msg && !confirm(msg)) ev.preventDefault();
});

// Same for links marked data-confirm="message" (e.g. Logout: "Are you sure you want to log out?")
document.addEventListener('click', function (ev) {
  var link = ev.target.closest && ev.target.closest('a[data-confirm]');
  if (link && !confirm(link.getAttribute('data-confirm'))) ev.preventDefault();
});

// Header search: results appear under the box as you type (no Enter needed).
// Asks search_suggest.php ~200 ms after the last key. Arrow keys move through the results,
// Enter opens the highlighted one (or the full product list when none is highlighted),
// Esc or clicking elsewhere closes the list.
document.querySelectorAll('form.nav-search[data-suggest]').forEach(function (form) {
  var input = form.querySelector('input[type=search]');
  var box = form.querySelector('.search-results');
  var endpoint = form.getAttribute('data-suggest');
  var timer = null, ctrl = null, active = -1, lastQ = null;

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function items() { return box.querySelectorAll('.search-item'); }
  function open(show) {
    box.hidden = !show;
    input.setAttribute('aria-expanded', show);
    if (!show) { active = -1; input.removeAttribute('aria-activedescendant'); }
  }
  function highlight(i) {
    var list = items();
    if (!list.length) return;
    active = (i + list.length) % list.length;
    list.forEach(function (el, n) { el.classList.toggle('active', n === active); el.setAttribute('aria-selected', n === active); });
    input.setAttribute('aria-activedescendant', list[active].id);
    list[active].scrollIntoView({ block: 'nearest' });
  }
  function render(q, data) {
    var all = form.action + '?q=' + encodeURIComponent(q);
    if (!data.results.length) {
      box.innerHTML = '<p class="search-empty">No products match &ldquo;' + esc(q) + '&rdquo;.</p>';
    } else {
      box.innerHTML = data.results.map(function (r, i) {
        return '<a class="search-item" role="option" id="search-opt-' + i + '" href="' + esc(r.url) + '">'
          + '<img src="' + esc(r.image) + '" alt="" loading="lazy">'
          + '<span class="search-text"><span class="search-name">' + esc(r.name) + '</span>'
          + '<span class="search-meta">' + esc(r.category) + (r.in_stock ? '' : ' &middot; <span class="search-out">Out of stock</span>') + '</span></span>'
          + '<span class="search-price">' + esc(r.price) + '</span></a>';
      }).join('')
      + '<a class="search-all" href="' + esc(all) + '">See all ' + data.total + ' result' + (data.total === 1 ? '' : 's')
      + ' for &ldquo;' + esc(q) + '&rdquo; &rarr;</a>';
    }
    active = -1;
    open(true);
  }
  function search() {
    var q = input.value.trim();
    if (q === lastQ && !box.hidden) return;
    lastQ = q;
    if (ctrl) ctrl.abort();
    if (q === '') { box.innerHTML = ''; open(false); return; }
    ctrl = window.AbortController ? new AbortController() : null;
    fetch(endpoint + '?q=' + encodeURIComponent(q), { signal: ctrl ? ctrl.signal : undefined, headers: { Accept: 'application/json' } })
      .then(function (res) { return res.json(); })
      .then(function (data) { if (input.value.trim() === q) render(q, data); })
      .catch(function () { /* aborted by a newer search, or offline: keep the old list */ });
  }

  input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 200); });
  input.addEventListener('focus', function () { if (input.value.trim() !== '' && box.innerHTML) open(true); });
  input.addEventListener('keydown', function (ev) {
    if (ev.key === 'ArrowDown') { ev.preventDefault(); if (box.hidden) search(); else highlight(active + 1); }
    else if (ev.key === 'ArrowUp') { ev.preventDefault(); highlight(active - 1); }
    else if (ev.key === 'Escape') { open(false); }
    else if (ev.key === 'Enter' && active >= 0 && !box.hidden) { ev.preventDefault(); window.location = items()[active].href; }
  });
  document.addEventListener('click', function (ev) { if (!form.contains(ev.target)) open(false); });
});

// Live image preview for <input type="file" data-preview="#imgId">
document.querySelectorAll('input[data-preview]').forEach(function (input) {
  input.addEventListener('change', function () {
    var img = document.querySelector(input.getAttribute('data-preview'));
    if (img && input.files[0]) {
      img.src = URL.createObjectURL(input.files[0]); img.hidden = false;
      var letter = img.parentNode.querySelector('.avatar-letter');   // profile picture: hide the initial placeholder
      if (letter) letter.hidden = true;
    }
  });
});

// Hero video: if the browser blocks autoplay, just show the poster
document.querySelectorAll('video[autoplay]').forEach(function (v) {
  v.play && v.play().catch(function () {});
});

// Password fields: the eye button (built by pw_field() in includes/init.php)
// switches the input between hidden and visible so you can check what you typed.
document.querySelectorAll('.pw-toggle').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var input = btn.parentNode.querySelector('input');
    if (!input) return;
    var show = input.type === 'password';          // clicking again hides it
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('is-visible', show);      // swaps eye <-> eye-with-slash
    btn.setAttribute('aria-pressed', show);
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.setAttribute('title', show ? 'Hide password' : 'Show password');
    input.focus();                                 // keep the caret in the field
  });
});

// Form checks for forms marked class="js-validate" (login, register, verify code).
// Shows a red message under each required field that is empty ("This field is required.")
// and, on the confirm-password field (data-match="password"), says whether the passwords
// match. The server checks everything again, so this is only for quick feedback.
document.querySelectorAll('form.js-validate').forEach(function (form) {
  function errorEl(input) {
    if (input.type === 'checkbox') {             // tick boxes: the message slot right after the label
      var label = input.closest('label'), next = label && label.nextElementSibling;
      return next && next.classList.contains('field-error') ? next : null;
    }
    var group = input.closest('.form-group');
    var el = group && group.querySelector('.field-error');
    if (!el && group) {                       // field had no server-rendered slot: add one
      el = document.createElement('p');
      el.className = 'field-error';
      el.hidden = true;
      group.appendChild(el);
    }
    return el;
  }
  function message(input) {
    if (input.type === 'checkbox') return input.required && !input.checked ? 'Please tick this box to continue.' : '';
    var v = input.value.trim();
    if (input.required && v === '') return 'This field is required.';
    if (v === '') return '';
    if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Please enter a valid email address.';
    var min = parseInt(input.getAttribute('minlength'), 10);
    if (min && input.value.length < min) return 'Must be at least ' + min + ' characters.';
    var pat = input.getAttribute('pattern');
    if (pat && !new RegExp('^(?:' + pat + ')$').test(v)) return 'Please enter the 4-digit code.';
    var other = input.getAttribute('data-match') && form.querySelector('#' + input.getAttribute('data-match'));
    if (other && input.value !== other.value) return 'Passwords do not match.';
    return '';
  }
  function check(input) {
    var msg = message(input), el = errorEl(input);
    if (el) { el.textContent = msg; el.hidden = msg === ''; }
    input.classList.toggle('is-invalid', msg !== '');
    input.setAttribute('aria-invalid', msg !== '');
    return msg === '';
  }
  // Live "Passwords match / do not match" line under the confirm field
  function matchHint() {
    form.querySelectorAll('input[data-match]').forEach(function (confirmInput) {
      var other = form.querySelector('#' + confirmInput.getAttribute('data-match'));
      var hint = confirmInput.closest('.form-group').querySelector('.pw-match');
      if (!other || !hint) return;
      if (confirmInput.value === '') { hint.hidden = true; return; }
      var ok = confirmInput.value === other.value;
      hint.hidden = false;
      hint.textContent = ok ? '✓ Passwords match' : '✗ Passwords do not match';
      hint.classList.toggle('ok', ok);
      hint.classList.toggle('bad', !ok);
      // the red error line would say the same thing, so hide it while the hint is showing
      var el = errorEl(confirmInput);
      if (el && el.textContent === 'Passwords do not match.') el.hidden = true;
    });
  }
  var fields = form.querySelectorAll('input:not([type=hidden]):not(.otp-box)');   // code boxes: see below
  fields.forEach(function (input) {
    input.addEventListener('blur', function () { check(input); matchHint(); });
    input.addEventListener('input', function () {
      if (input.classList.contains('is-invalid')) check(input);   // clear the error as soon as it is fixed
      if (input.closest('.pw-field')) matchHint();
    });
  });
  form.addEventListener('submit', function (ev) {
    var firstBad = null;
    fields.forEach(function (input) { if (!check(input) && !firstBad) firstBad = input; });
    matchHint();
    if (firstBad) { ev.preventDefault(); firstBad.focus(); }
  });
});

// Verify page: the 4-digit code is typed into 4 boxes (one digit each). Typing jumps to the
// next box, Backspace on an empty box goes back, arrow keys move, and pasting "1234" (or the
// phone's one-time-code autofill) spreads the digits over all boxes. Submits once all 4 are in.
document.querySelectorAll('.otp-boxes').forEach(function (wrap) {
  var boxes = Array.prototype.slice.call(wrap.querySelectorAll('.otp-box'));
  var form = wrap.closest('form');
  var err = form.querySelector('.field-error[data-for="code"]');
  function fill(start, digits) {
    for (var i = 0; i < digits.length && start + i < boxes.length; i++) boxes[start + i].value = digits[i];
    var next = Math.min(start + digits.length, boxes.length - 1);
    boxes[next].focus(); boxes[next].select();
    if (boxes.every(function (b) { return b.value !== ''; })) form.requestSubmit ? form.requestSubmit() : form.submit();
  }
  boxes.forEach(function (box, i) {
    box.addEventListener('input', function (ev) {
      // A key typed into a box that already had a digit: keep just the new key, not both.
      var raw = ev.inputType === 'insertText' && ev.data ? ev.data : box.value;
      var digits = raw.replace(/\D/g, '');
      box.value = '';
      wrap.classList.remove('is-invalid');
      if (err) err.hidden = true;
      if (digits) fill(i, digits.split(''));
    });
    box.addEventListener('keydown', function (ev) {
      if (ev.key === 'Backspace' && box.value === '' && i > 0) { boxes[i - 1].value = ''; boxes[i - 1].focus(); ev.preventDefault(); }
      else if (ev.key === 'ArrowLeft' && i > 0) { boxes[i - 1].focus(); ev.preventDefault(); }
      else if (ev.key === 'ArrowRight' && i < boxes.length - 1) { boxes[i + 1].focus(); ev.preventDefault(); }
    });
    box.addEventListener('focus', function () { box.select(); });
    box.addEventListener('paste', function (ev) {
      var text = (ev.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      if (!text) return;
      ev.preventDefault();
      fill(0, text.slice(0, boxes.length).split(''));
    });
  });
  form.addEventListener('submit', function (ev) {
    var empty = boxes.filter(function (b) { return !/^\d$/.test(b.value); })[0];
    if (!empty) return;
    ev.preventDefault();
    wrap.classList.add('is-invalid');
    if (err) { err.textContent = 'Please enter the 4-digit code.'; err.hidden = false; }
    empty.focus();
  });
});
document.querySelectorAll('button[data-wait]').forEach(function (btn) {
  var left = parseInt(btn.getAttribute('data-wait'), 10) || 0, label = btn.textContent;
  if (left <= 0) return;
  btn.disabled = true;
  (function tick() {
    if (left <= 0) { btn.disabled = false; btn.textContent = label; return; }
    btn.textContent = label + ' (' + left + 's)';
    left--; setTimeout(tick, 1000);
  })();
});

// Fullscreen lightbox for review photos: click a .js-lightbox thumbnail to see
// the full image, click again (or the X, or press Esc) to close. With JS off
// the link simply opens the image file.
(function () {
  var box = null;
  function close() {
    if (!box) return;
    box.parentNode.removeChild(box);
    box = null;
    document.body.classList.remove('lightbox-open');
  }
  document.querySelectorAll('a.js-lightbox').forEach(function (link) {
    link.addEventListener('click', function (ev) {
      ev.preventDefault();
      close();
      box = document.createElement('div');
      box.className = 'lightbox';
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-label', 'Full-size photo');
      var img = document.createElement('img');
      img.src = link.getAttribute('href');
      var thumb = link.querySelector('img');
      img.alt = thumb ? thumb.alt : 'Full-size review photo';
      var x = document.createElement('button');
      x.type = 'button';
      x.className = 'lightbox-close';
      x.setAttribute('aria-label', 'Close');
      x.innerHTML = '&times;';
      box.appendChild(x);
      box.appendChild(img);
      box.addEventListener('click', close);         // X, backdrop or photo all close it
      document.body.appendChild(box);
      document.body.classList.add('lightbox-open');
      x.focus();
    });
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') close(); });
})();

// Product gallery slider (product.php): prev/next buttons, thumbnails, arrow keys
// and swipe. Videos play by themselves, muted, with their controls showing (tap the speaker for
// sound); the one you slide away from pauses and the one you slide to plays.
// Fullscreen: clicking a photo, a video's play button or the expand icon shows the whole
// gallery fullscreen (arrows, swipe and keys still work); Esc or the X closes it.
document.querySelectorAll('[data-gallery]').forEach(function (g) {
  var stage = g.querySelector('.gallery-stage');
  var track = g.querySelector('.gallery-track');
  var slides = g.querySelectorAll('.gallery-slide');
  var thumbs = g.querySelectorAll('.gallery-thumb');
  var count = g.querySelector('.gallery-count');
  var cur = 0;

  function show(i) {
    cur = (i + slides.length) % slides.length;               // wrap around both ends
    track.style.transform = 'translateX(' + (-cur * 100) + '%)';
    slides.forEach(function (s, n) {
      s.setAttribute('aria-hidden', n !== cur);
      var v = s.querySelector('video');
      if (!v) return;
      if (n !== cur) v.pause();
      else { var pl = v.play(); if (pl && pl.catch) pl.catch(function () {}); }
    });
    thumbs.forEach(function (t, n) { t.classList.toggle('active', n === cur); });
    if (thumbs[cur]) thumbs[cur].scrollIntoView({ block: 'nearest', inline: 'nearest' });
    if (count) count.textContent = (cur + 1) + ' / ' + slides.length;
  }

  // Only the slide on show plays: a video further along waits (pause() also cancels its autoplay)
  slides.forEach(function (s, n) { var v = s.querySelector('video'); if (v && n !== cur) v.pause(); });
  // A browser refuses play() while the tab is in the background; start the video on show once the
  // tab is visible again (only if the visitor has not paused it on purpose).
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) return;
    var v = slides[cur] && slides[cur].querySelector('video');
    if (v && v.paused && !v.dataset.userPaused) { var pl = v.play(); if (pl && pl.catch) pl.catch(function () {}); }
  });
  slides.forEach(function (s) {
    var v = s.querySelector('video');
    if (!v) return;
    // remember a pause the visitor made with the controls (not one from sliding away or a hidden tab)
    v.addEventListener('pause', function () { if (!document.hidden && s.getAttribute('aria-hidden') === 'false') v.dataset.userPaused = '1'; });
    v.addEventListener('play', function () { delete v.dataset.userPaused; });
  });

  // ---- Fullscreen ----
  // Uses the browser's real fullscreen when it has one; otherwise (e.g. iPhone) the stage is
  // simply stretched over the whole window with CSS (.is-fullscreen).
  function isOpen() { return stage.classList.contains('is-fullscreen'); }
  function setOpen(open) {
    stage.classList.toggle('is-fullscreen', open);
    document.body.classList.toggle('lightbox-open', open);  // stops the page scrolling behind it
    // videos keep playing (and keep their controls) when the fullscreen view opens or closes
  }
  function enter(playVideo) {
    if (!isOpen()) {
      setOpen(true);
      var req = stage.requestFullscreen || stage.webkitRequestFullscreen;
      if (req) { try { var p = req.call(stage); if (p && p.catch) p.catch(function () {}); } catch (e) {} }
    }
    var v = slides[cur] && slides[cur].querySelector('video');
    if (playVideo && v) { var pl = v.play(); if (pl && pl.catch) pl.catch(function () {}); }
    stage.focus();
  }
  function exit() {
    if (!isOpen()) return;
    var fsEl = document.fullscreenElement || document.webkitFullscreenElement;
    if (fsEl) (document.exitFullscreen || document.webkitExitFullscreen).call(document);
    setOpen(false);
  }
  stage.tabIndex = -1;
  stage.querySelectorAll('[data-fullscreen]').forEach(function (el) {
    el.addEventListener('click', function () { enter(el.classList.contains('gallery-play')); });
  });
  stage.querySelector('.gallery-close').addEventListener('click', exit);
  // Leaving the browser's fullscreen another way (Esc key, phone back gesture) closes it here too
  ['fullscreenchange', 'webkitfullscreenchange'].forEach(function (evt) {
    document.addEventListener(evt, function () {
      if (!(document.fullscreenElement || document.webkitFullscreenElement) && isOpen()) setOpen(false);
    });
  });
  document.addEventListener('keydown', function (ev) {
    if (!isOpen()) return;
    if (ev.key === 'Escape') exit();
    else if (ev.target.tagName !== 'VIDEO' && ev.key === 'ArrowLeft') show(cur - 1);
    else if (ev.target.tagName !== 'VIDEO' && ev.key === 'ArrowRight') show(cur + 1);
  });

  if (slides.length < 2) return;

  g.querySelector('.gallery-prev').addEventListener('click', function () { show(cur - 1); });
  g.querySelector('.gallery-next').addEventListener('click', function () { show(cur + 1); });
  thumbs.forEach(function (t, n) { t.addEventListener('click', function () { show(n); }); });

  g.tabIndex = 0;
  g.addEventListener('keydown', function (ev) {
    if (isOpen() || ev.target.tagName === 'VIDEO') return;   // fullscreen keys are handled above
    if (ev.key === 'ArrowLeft') show(cur - 1);
    if (ev.key === 'ArrowRight') show(cur + 1);
  });

  var startX = null;
  track.addEventListener('touchstart', function (ev) { startX = ev.touches[0].clientX; }, { passive: true });
  track.addEventListener('touchend', function (ev) {
    if (startX === null) return;
    var dx = ev.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) show(dx < 0 ? cur + 1 : cur - 1);
    startX = null;
  });
});

// Inbox badge on the mail icon: check for new order updates every 30 seconds
// (notifications.php?unread=1) and pop a small notice when a new one arrives.
(function () {
  var mail = document.querySelector('[data-unread-url]');
  if (!mail || !window.fetch) return;
  var badge = mail.querySelector('.cart-badge');
  var last = parseInt(badge.textContent, 10) || 0;
  function check() {
    if (document.hidden) return;                               // don't poll from background tabs
    fetch(mail.getAttribute('data-unread-url'), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var n = d.unread || 0;
        badge.textContent = n;
        badge.hidden = n === 0;
        mail.setAttribute('aria-label', n ? 'Inbox (' + n + ' new)' : 'Inbox');
        if (n > last) {
          var t = document.createElement('a');
          t.className = 'inbox-toast';
          t.href = mail.href;
          t.textContent = 'You have a new message or order update. Open inbox';
          document.body.appendChild(t);
          setTimeout(function () { t.remove(); }, 8000);
        }
        last = n;
      })
      .catch(function () {});
  }
  setInterval(check, 30000);
  document.addEventListener('visibilitychange', check);
})();

// Admin light / dark mode button (theme_toggle_button() in includes/init.php). The choice is kept in
// this browser only; admin_theme_script() in the page <head> applies it before the page is drawn.
document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
  function label() {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    var text = dark ? 'Switch to light mode' : 'Switch to dark mode';
    btn.setAttribute('aria-label', text);
    btn.setAttribute('title', text);
    btn.setAttribute('aria-pressed', dark);
  }
  label();
  btn.addEventListener('click', function () {
    var dark = document.documentElement.getAttribute('data-theme') !== 'dark';
    if (dark) document.documentElement.setAttribute('data-theme', 'dark');
    else document.documentElement.removeAttribute('data-theme');
    try { localStorage.setItem('admin-theme', dark ? 'dark' : 'light'); } catch (e) {}
    label();
  });
});

// Receipt page (includes/receipt.php): "Download PNG" turns the receipt slip into a picture in the
// browser (html2canvas, saved in assets/js), "Print" prints only the slip (see @media print in style.css).
document.querySelectorAll('[data-receipt-png]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var slip = document.getElementById('receipt-slip');
    if (!slip || !window.html2canvas) { alert('Sorry, the picture could not be made. Please use Download PDF.'); return; }
    btn.disabled = true;
    window.html2canvas(slip, {
      scale: 3, backgroundColor: '#ffffff', useCORS: true,
      // html2canvas draws boxed monospace text a few px lower than the browser: lift "PAID" in its copy only
      onclone: function (doc) { var paid = doc.querySelector('.r-paid'); if (paid) paid.style.lineHeight = '12px'; }
    }).then(function (canvas) {
      var a = document.createElement('a');
      a.download = btn.getAttribute('data-receipt-png');
      a.href = canvas.toDataURL('image/png');
      document.body.appendChild(a); a.click(); a.remove();
    }).catch(function () {
      alert('Sorry, the picture could not be made. Please use Download PDF.');
    }).then(function () { btn.disabled = false; });
  });
});
document.querySelectorAll('[data-print]').forEach(function (btn) {
  btn.addEventListener('click', function () { window.print(); });
});

// One-time messages ("You have been logged out." etc.) fade out after 5 seconds, or at once via their X
document.querySelectorAll('.flash').forEach(function (box) {
  var hide = function () {
    if (box.classList.contains('flash-hide')) return;
    box.classList.add('flash-hide');
    setTimeout(function () { box.remove(); }, 500);
  };
  setTimeout(hide, 5000);
  var x = box.querySelector('.alert-close');
  if (x) x.addEventListener('click', hide);
});

// Animations: anything marked data-reveal fades up when it scrolls into view.
// includes/header.php only turns this on (html.reveal) when the browser has IntersectionObserver.
if (document.documentElement.classList.contains('reveal')) {
  var revealer = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); revealer.unobserve(en.target); }
    });
  }, { rootMargin: '0px 0px -10% 0px' });
  document.querySelectorAll('[data-reveal]').forEach(function (section) {
    // number the cards so CSS can stagger them (60 ms apart, capped so long grids do not lag)
    section.querySelectorAll('.grid > *, .video-grid > *').forEach(function (card, i) { card.style.setProperty('--i', Math.min(i, 8)); });
    revealer.observe(section);
  });
}

// ---- Phase 2 animations: shopping (docs/animation-plan.md). Each one only delays the normal
// form submit / link by a fraction of a second; with reduced motion they are all skipped. ----
var reduceMotion = (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)
                   || document.body.classList.contains('admin-theme');   // the admin panel stays calm
var cartIcon = document.querySelector('.site-header .nav-cart:not(.nav-mail)');
// Run fn when the animation ends - or after ms anyway, in case the browser never reports the end
// (e.g. a background tab), so the cart form / link always goes through.
function afterAnimation(anim, ms, fn) {
  var done = false, run = function () { if (!done) { done = true; fn(); } };
  anim.onfinish = run;
  setTimeout(run, ms + 150);
}

// Add to cart: the product photo flies to the cart icon, then the form is sent as usual.
// The cart count bounces on the next page (flag kept in sessionStorage).
document.querySelectorAll('form.buy-row').forEach(function (form) {
  form.addEventListener('submit', function (ev) {
    var btn = ev.submitter;
    if (!btn || btn.value !== 'add') return;
    try { sessionStorage.setItem('kb-cart-bump', '1'); } catch (e) {}
    var card = form.closest('.card');
    var img = card ? card.querySelector('img') : document.querySelector('.gallery-slide[aria-hidden="false"] img, .detail img');
    if (reduceMotion || !cartIcon || !img || !img.animate) return;
    ev.preventDefault();
    var a = img.getBoundingClientRect(), b = cartIcon.getBoundingClientRect();
    var fly = img.cloneNode();
    fly.className = 'fly-img';
    fly.removeAttribute('loading');
    fly.style.cssText = 'left:' + a.left + 'px;top:' + a.top + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
    document.body.appendChild(fly);
    var dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    afterAnimation(fly.animate([
      { transform: 'none', opacity: 1 },
      { transform: 'translate(' + dx * 0.45 + 'px,' + (dy * 0.45 - 70) + 'px) scale(.5)', opacity: 1, offset: 0.45 },   // arc upwards
      { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.06)', opacity: 0.5 }
    ], { duration: 650, easing: 'cubic-bezier(.45,0,.55,1)', fill: 'forwards' }), 650, function () {
      var action = document.createElement('input');
      action.type = 'hidden'; action.name = 'action'; action.value = 'add';   // form.submit() does not send the clicked button
      form.appendChild(action);
      form.submit();
    });
  });
});
(function () {
  var bump = null;
  try { bump = sessionStorage.getItem('kb-cart-bump'); sessionStorage.removeItem('kb-cart-bump'); } catch (e) {}
  var badge = cartIcon && cartIcon.querySelector('.cart-badge');
  if (bump && badge && !reduceMotion) badge.classList.add('bump');
})();

// Category chips: the orange fill slides from the current chip to the clicked one, then the page changes.
document.querySelectorAll('.chips').forEach(function (row) {
  row.addEventListener('click', function (ev) {
    var to = ev.target.closest('.chip'), from = row.querySelector('.chip.active:not(.chip-toggle)');
    if (reduceMotion || !to || !from || to === from || to.classList.contains('chip-toggle') || !document.body.animate
        || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button) return;
    ev.preventDefault();
    var r = row.getBoundingClientRect(), a = from.getBoundingClientRect(), b = to.getBoundingClientRect();
    var pill = document.createElement('span');
    pill.className = 'chip-slide';
    pill.style.cssText = 'left:' + (a.left - r.left) + 'px;top:' + (a.top - r.top) + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
    row.appendChild(pill);
    from.classList.remove('active');
    afterAnimation(pill.animate([{ transform: 'none' }, { transform: 'translate(' + (b.left - a.left) + 'px,' + (b.top - a.top) + 'px) scaleX(' + b.width / a.width + ')' }],
                                { duration: 250, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'forwards' }), 250, function () {
      to.classList.add('active');
      location.href = to.href;
    });
  });
});

// Cart page: a removed row slides out, then the form is sent.
document.querySelectorAll('form.inline-form input[name="action"][value="remove"]').forEach(function (field) {
  var form = field.form, row = form.closest('tr');
  form.addEventListener('submit', function (ev) {
    if (reduceMotion || !row) return;
    ev.preventDefault();
    row.classList.add('row-out');
    setTimeout(function () { form.submit(); }, 260);
  });
});

// Cart page: the total counts from the last total this visitor saw to the new one.
(function () {
  var el = document.querySelector('[data-count-peso]');
  if (!el) return;
  var now = parseFloat(el.getAttribute('data-count-peso')), before = NaN;
  try { before = parseFloat(sessionStorage.getItem('kb-cart-total')); sessionStorage.setItem('kb-cart-total', now); } catch (e) {}
  if (reduceMotion || isNaN(before) || before === now) return;
  var fmt = function (v) { return '₱' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var start = null;
  el.textContent = fmt(before);
  requestAnimationFrame(function step(t) {
    start = start || t;
    var k = Math.min((t - start) / 500, 1);
    el.textContent = fmt(before + (now - before) * (1 - Math.pow(1 - k, 3)));
    if (k < 1) requestAnimationFrame(step);
  });
})();

// Dashboard circle chart (admin/index.php .perf-donut): hovering or focusing a ring segment or a
// legend row highlights that group and shows its units + share in the middle of the ring.
document.querySelectorAll('.perf-donut').forEach(function (chart) {
  var center = chart.querySelector('.pd-center');
  if (!center) return;
  var big = center.querySelector('b'), small = center.querySelector('span');
  var total = big.textContent, totalLabel = small.textContent;
  function show(group) {
    var row = chart.querySelector('.pd-legend li[data-group="' + group + '"]');
    chart.classList.toggle('pd-focus', !!group);
    chart.querySelectorAll('[data-group]').forEach(function (el) { el.classList.toggle('on', el.getAttribute('data-group') === group); });
    if (group && row) {
      big.textContent = row.getAttribute('data-pct') + '%';
      small.textContent = Number(row.getAttribute('data-units')).toLocaleString() + ' sold';
    } else {
      big.textContent = total; small.textContent = totalLabel;
    }
  }
  chart.querySelectorAll('[data-group]').forEach(function (el) {
    var g = el.getAttribute('data-group');
    el.addEventListener('mouseenter', function () { show(g); });
    el.addEventListener('focus', function () { show(g); });
    el.addEventListener('mouseleave', function () { show(null); });
    el.addEventListener('blur', function () { show(null); });
  });
});

// ---- Phase 4 animations: admin dashboard (docs/animation-plan.md). Only reduced motion turns these off. ----
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  // Sales chart: bars grow up from the bottom once the chart is on screen
  var chart = document.querySelector('.sales-chart');
  if (chart && 'IntersectionObserver' in window) {
    chart.querySelectorAll('.sc-bar').forEach(function (bar, i) { bar.style.setProperty('--i', i); });
    chart.classList.add('sc-ready');
    var seen = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) { chart.classList.add('in'); seen.disconnect(); }
    }, { threshold: 0.3 });
    seen.observe(chart);
  }
  // Stat boxes: numbers ("121", "₱10,750.00") count up from 0, keeping their peso sign and decimals
  document.querySelectorAll('.admin-theme .stat b, .kpi b, .kpi-count b').forEach(function (el) {
    var m = el.textContent.trim().match(/^(\D*)([\d,]+(?:\.(\d+))?)$/);
    if (!m) return;
    var prefix = m[1], target = parseFloat(m[2].replace(/,/g, '')), decimals = m[3] ? m[3].length : 0;
    if (!target) return;
    var fmt = function (v) { return prefix + v.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }); };
    var start = null;
    el.textContent = fmt(0);
    requestAnimationFrame(function step(t) {
      start = start || t;
      var k = Math.min((t - start) / 900, 1);
      el.textContent = fmt(target * (1 - Math.pow(1 - k, 3)));
      if (k < 1) requestAnimationFrame(step); else el.textContent = fmt(target);
    });
  });
})();

// Admin > Messages: the ⋮ row menu. It is placed with position:fixed under its button so the
// scrolling table never clips it; only one is open at a time, and a click elsewhere,
// Esc, scrolling or resizing closes it.
(function () {
  var menus = document.querySelectorAll('details.row-menu');
  if (!menus.length) return;
  var closeAll = function (except) { menus.forEach(function (d) { if (d !== except) d.open = false; }); };
  menus.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) return;
      closeAll(d);
      var r = d.querySelector('summary').getBoundingClientRect(), list = d.querySelector('.row-menu-list');
      list.style.right = (window.innerWidth - r.right) + 'px';
      list.style.top = (r.bottom + 4) + 'px';
      // not enough room below: open upwards instead
      if (r.bottom + 4 + list.offsetHeight > window.innerHeight) list.style.top = (r.top - 4 - list.offsetHeight) + 'px';
    });
  });
  document.addEventListener('click', function (ev) { if (!ev.target.closest('details.row-menu')) closeAll(); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeAll(); });
  window.addEventListener('scroll', function () { closeAll(); }, true);
  window.addEventListener('resize', function () { closeAll(); });
})();

// Home page promo videos from Facebook (index.php .fb-video): load Facebook's embed script, which
// draws each player. A browser only lets a video start by itself when it has no sound, so every
// player is muted first and then started; its speaker button turns the sound on. If the script
// is blocked, the "Watch it on Facebook" link under each video still works.
(function () {
  var boxes = document.querySelectorAll('.fb-video');
  if (!boxes.length) return;
  // the player is drawn at a fixed pixel width: give it the width of its card
  boxes.forEach(function (b) { b.setAttribute('data-width', Math.max(220, Math.round(b.parentNode.getBoundingClientRect().width))); });
  window.fbAsyncInit = function () {
    FB.init({ xfbml: true, version: 'v21.0' });
    FB.Event.subscribe('xfbml.ready', function (msg) {
      if (msg.type !== 'video' || !msg.instance) return;
      var p = msg.instance;
      (window.kbFbPlayers = window.kbFbPlayers || []).push(p);   // handy when checking the players in the console
      try { p.mute(); p.play(); } catch (e) {}
      // loop: start again from the beginning when it ends (a short reel would otherwise stop after a few seconds)
      p.subscribe('finishedPlaying', function () { try { p.seek(0); p.play(); } catch (e) {} });
      // started while the tab was in the background (refused by the browser): start it when the tab shows
      document.addEventListener('visibilitychange', function () {
        if (document.hidden) return;
        try { if (p.getCurrentPosition() < 1) p.play(); } catch (e) {}
      });
    });
  };
  var root = document.getElementById('fb-root') || document.body.appendChild(Object.assign(document.createElement('div'), { id: 'fb-root' }));
  var s = document.createElement('script');
  s.async = true; s.defer = true; s.crossOrigin = 'anonymous';
  s.src = 'https://connect.facebook.net/en_US/sdk.js';
  root.parentNode.insertBefore(s, root.nextSibling);
})();
