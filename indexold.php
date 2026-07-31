<?php
require_once __DIR__ . '/config/config.php';

$s = all_settings($pdo);

$fullName   = $s['full_name']   ?? 'In Loving Memory';
$birth      = $s['birth_date']  ?? '';
$death      = $s['death_date']  ?? '';
$portrait   = !empty($s['portrait']) ? $s['portrait'] : '';
$currency   = $s['currency']    ?? 'GHS';

// Timeline
$timeline = $pdo->query('SELECT * FROM timeline ORDER BY sort_order ASC, year ASC')->fetchAll();
// Gallery
$gallery  = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
// Approved tributes
$tributes = $pdo->query('SELECT * FROM tributes WHERE approved = 1 ORDER BY created_at DESC')->fetchAll();

// Donation totals
$totalRaised = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM donations WHERE status='success'")->fetchColumn();
$goal        = (float)($s['donation_goal'] ?? 0);
$pct         = $goal > 0 ? min(100, round($totalRaised / $goal * 100)) : 0;
$donorCount  = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status='success'")->fetchColumn();

// Current public URL (for QR)
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$selfUrl  = !empty($s['site_url']) ? $s['site_url'] : $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '/');
$selfUrl  = rtrim($selfUrl, '/') . '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>In Loving Memory · <?= e($fullName) ?></title>
<meta name="description" content="A tribute to the life and memory of <?= e($fullName) ?>.">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,400;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="assets/css/style.css">
<!-- Paystack inline -->
<script src="https://js.paystack.co/v1/inline.js"></script>
<!-- QR code generator -->
<script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs/qrcode.min.js"></script>
</head>
<body>

<!-- ambient candlelight motes -->
<div class="ambient" aria-hidden="true">
  <span></span><span></span><span></span><span></span><span></span><span></span>
</div>

<!-- ============ NAV ============ -->
<header class="nav" id="nav">
  <a href="#top" class="nav__brand">Forever&nbsp;in Our Hearts</a>
  <nav class="nav__links">
    <a href="#story">Life</a>
    <a href="#journey">Journey</a>
    <a href="#gallery">Gallery</a>
    <a href="#service">Service</a>
    <a href="#tributes">Tributes</a>
    <a href="#donate" class="nav__cta">Support</a>
  </nav>
  <button class="nav__burger" aria-label="Menu" id="burger"><span></span><span></span></button>
</header>

<!-- ============ HERO ============ -->
<section class="hero" id="top">
  <div class="hero__glow" aria-hidden="true"></div>
  <div class="hero__inner reveal">
    <p class="hero__eyebrow"><?= e($s['hero_quote'] ?? 'Forever in our hearts') ?></p>

    <figure class="portrait">
      <div class="portrait__arch">
        <?php if ($portrait): ?>
          <img src="<?= e($portrait) ?>" alt="<?= e($fullName) ?>">
        <?php else: ?>
          <div class="portrait__placeholder">
            <span><?= e(mb_substr($fullName, 0, 1)) ?></span>
          </div>
        <?php endif; ?>
      </div>
      <span class="portrait__flame" aria-hidden="true"></span>
    </figure>

    <h1 class="hero__name"><?= e($fullName) ?></h1>
    <?php if (!empty($s['title'])): ?>
      <p class="hero__title"><?= e($s['title']) ?></p>
    <?php endif; ?>

    <div class="hero__dates">
      <span><?= e(year_of($birth)) ?></span>
      <em aria-hidden="true">✦</em>
      <span><?= e(year_of($death)) ?></span>
    </div>

    <?php if (!empty($s['epitaph'])): ?>
      <p class="hero__epitaph">“<?= e($s['epitaph']) ?>”</p>
    <?php endif; ?>

    <a href="#donate" class="btn btn--gold hero__btn">Light a Candle &amp; Give</a>
  </div>
  <a href="#story" class="hero__scroll" aria-label="Scroll down"><span></span></a>
</section>




<!-- ============ SERVICE DETAILS ============ -->
<section class="section service" id="service">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">You Are Invited</span>
      <h2 class="section__title">Funeral Service</h2>
    </div>
    <div class="service__card reveal">
      <div class="service__row">
        <div class="service__cell">
          <span class="service__icon">✦</span>
          <span class="k">Date</span>
          <span class="v"><?= e(pretty_date($s['service_date'] ?? '')) ?></span>
        </div>
        <div class="service__cell">
          <span class="service__icon">✦</span>
          <span class="k">Time</span>
          <span class="v"><?= e($s['service_time'] ?? '') ?></span>
        </div>
        <div class="service__cell">
          <span class="service__icon">✦</span>
          <span class="k">Venue</span>
          <span class="v"><?= e($s['service_venue'] ?? '') ?></span>
        </div>
        <div class="service__cell">
          <span class="service__icon">✦</span>
          <span class="k">Address</span>
          <span class="v"><?= e($s['service_address'] ?? '') ?></span>
        </div>
      </div>
      <?php if (!empty($s['burial_note'])): ?>
        <p class="service__note"><?= e($s['burial_note']) ?></p>
      <?php endif; ?>
      <?php if (!empty($s['service_map'])): ?>
        <a class="btn btn--ghost" href="<?= e($s['service_map']) ?>" target="_blank" rel="noopener">Open in Maps</a>
      <?php endif; ?>
    </div>
  </div>
</section>


<!-- ============ OBITUARY ============ -->
<section class="section story" id="story">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">His Story</span>
      <h2 class="section__title">A Life Well Lived</h2>
    </div>
    <div class="story__body reveal">
      <?= paragraphs($s['obituary'] ?? '') ?>
    </div>
    <div class="story__meta reveal">
      <div><span class="k">Born</span><span class="v"><?= e(pretty_date($birth)) ?></span></div>
      <div><span class="k">Departed</span><span class="v"><?= e(pretty_date($death)) ?></span></div>
    </div>
  </div>
</section>

<!-- ============ TIMELINE ============ -->
<?php if ($timeline): ?>
<section class="section journey" id="journey">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">The Journey</span>
      <h2 class="section__title">Moments That Mattered</h2>
    </div>
    <ol class="timeline">
      <?php foreach ($timeline as $i => $t): ?>
        <li class="timeline__item reveal" style="--d:<?= $i * 80 ?>ms">
          <div class="timeline__year"><?= e($t['year']) ?></div>
          <div class="timeline__card">
            <?php if (!empty($t['image'])): ?>
              <img class="timeline__img" src="<?= e($t['image']) ?>" alt="<?= e($t['title']) ?>">
            <?php endif; ?>
            <h3><?= e($t['title']) ?></h3>
            <?php if (!empty($t['body'])): ?><p><?= nl2br(e($t['body'])) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<!-- ============ GALLERY ============ -->
<?php if ($gallery): ?>
<section class="section gallery" id="gallery">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">Cherished Moments</span>
      <h2 class="section__title">Photo Gallery</h2>
    </div>
    <div class="grid">
      <?php foreach ($gallery as $g): ?>
        <figure class="grid__item reveal" data-full="<?= e($g['image']) ?>" data-cap="<?= e($g['caption']) ?>">
          <img src="<?= e($g['image']) ?>" alt="<?= e($g['caption'] ?: 'Memory') ?>" loading="lazy">
          <?php if (!empty($g['caption'])): ?><figcaption><?= e($g['caption']) ?></figcaption><?php endif; ?>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- ============ TRIBUTES ============ -->
<section class="section tributes" id="tributes">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">In Their Words</span>
      <h2 class="section__title">Tributes &amp; Condolences</h2>
    </div>

    <div class="tributes__list">
      <?php if ($tributes): foreach ($tributes as $t): ?>
        <blockquote class="tribute reveal">
          <p><?= nl2br(e($t['message'])) ?></p>
          <footer>
            <span class="tribute__name"><?= e($t['name']) ?></span>
            <?php if (!empty($t['relation'])): ?><span class="tribute__rel"><?= e($t['relation']) ?></span><?php endif; ?>
          </footer>
        </blockquote>
      <?php endforeach; else: ?>
        <p class="muted center">Be the first to leave a tribute.</p>
      <?php endif; ?>
    </div>

    <div class="tribute-form reveal" id="leave-tribute">
      <h3>Leave a Tribute</h3>
      <p class="muted">Share a memory or message of comfort. Tributes appear once approved by the family.</p>
      <form method="post" action="submit_tribute.php" class="form">
        <?= csrf_field() ?>
        <div class="form__row">
          <input type="text" name="name" placeholder="Your name" required maxlength="150">
          <input type="text" name="relation" placeholder="Relationship (e.g. Friend)" maxlength="150">
        </div>
        <textarea name="message" placeholder="Your message…" required rows="4" maxlength="1500"></textarea>
        <button type="submit" class="btn btn--gold">Submit Tribute</button>
      </form>
      <?php if (isset($_GET['tribute']) && $_GET['tribute'] === 'ok'): ?>
        <p class="form__ok">Thank you. Your tribute has been received and is awaiting approval.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ DONATION ============ -->
<section class="section donate" id="donate">
  <div class="wrap">
    <div class="section__head reveal">
      <span class="eyebrow">A Gift of Kindness</span>
      <h2 class="section__title"><?= e($s['donation_title'] ?? 'Support the Family') ?></h2>
    </div>

    <div class="donate__grid">
      <div class="donate__intro reveal">
        <p><?= e($s['donation_text'] ?? '') ?></p>

        <?php if ($goal > 0): ?>
        <div class="progress">
          <div class="progress__bar"><span style="width: <?= $pct ?>%"></span></div>
          <div class="progress__meta">
            <!-- <strong><?= money($totalRaised, $currency) ?></strong> -->
            <span><!-- raised of --> <?= money($goal, $currency) ?> goal</span>
          </div>
          <!-- <div class="progress__donors"><?= $donorCount ?> kind <?= $donorCount === 1 ? 'soul has' : 'souls have' ?> given</div> -->
        </div>
        <?php endif; ?>

        <!-- QR -->
        <div class="qr">
          <div class="qr__code" id="qrcode"></div>
          <div class="qr__text">
            <strong>Scan to view &amp; give</strong>
            <span>Point your phone camera here to open this memorial and contribute.</span>
            <button class="btn btn--ghost btn--sm" id="downloadQr" type="button">Download QR</button>
          </div>
        </div>
      </div>

      <div class="donate__card reveal">
        <h3>Make a Contribution</h3>
        <div class="amounts" id="amountChips">
          <button type="button" data-amt="50">50</button>
          <button type="button" data-amt="100">100</button>
          <button type="button" data-amt="200">200</button>
          <button type="button" data-amt="500">500</button>
        </div>
        <div class="field">
          <label>Amount (<?= e($currency) ?>)</label>
          <input type="number" id="amount" min="1" step="1" placeholder="Enter amount">
        </div>
        <div class="field">
          <label>Full name</label>
          <input type="text" id="donorName" placeholder="Your name">
        </div>
        <div class="field">
          <label>Telephone</label>
          <input type="tel" id="donorPhone" placeholder="e.g. 024 000 0000" required>
        </div>
        <div class="field">
          <label>Email <span class="opt">(optional — for your receipt)</span></label>
          <input type="email" id="donorEmail" placeholder="you@example.com">
        </div>
        <div class="field">
          <label>Message (optional)</label>
          <input type="text" id="donorMsg" placeholder="A few words…" maxlength="200">
        </div>
        <button class="btn btn--gold btn--block" id="payBtn" type="button">Give with Paystack</button>
        <p class="donate__secure">🔒 Secured by Paystack · Cards, Mobile Money &amp; Bank</p>
        <div class="donate__status" id="payStatus" role="status"></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="footer">
  <div class="wrap footer__inner">
    <div class="footer__flame" aria-hidden="true"></div>
    <p class="footer__name"><?= e($fullName) ?></p>
    <p class="footer__dates"><?= e(year_of($birth)) ?> &nbsp;—&nbsp; <?= e(year_of($death)) ?></p>
    <p class="footer__quote">“Gone from our sight, never from our hearts.”</p>
    <div class="footer__contact">
      <?php if (!empty($s['contact_phone'])): ?><span><?= e($s['contact_phone']) ?></span><?php endif; ?>
      <?php if (!empty($s['contact_email'])): ?><span><?= e($s['contact_email']) ?></span><?php endif; ?>
    </div>
    <p class="footer__credit">A digital memorial · <a href="admin/login.php">Family Admin</a></p>
  </div>
</footer>

<!-- ============ LIGHTBOX ============ -->
<div class="lightbox" id="lightbox" aria-hidden="true">
  <button class="lightbox__close" aria-label="Close">×</button>
  <figure>
    <img src="" alt="">
    <figcaption></figcaption>
  </figure>
</div>

<script>
  // Config passed to JS
  window.TRIBUTE = {
    paystackKey: <?= json_encode($s['paystack_public'] ?? '') ?>,
    currency:    <?= json_encode($currency) ?>,
    siteUrl:     <?= json_encode($selfUrl) ?>,
    name:        <?= json_encode($fullName) ?>
  };
</script>
<script src="assets/js/main.js"></script>
</body>
</html>