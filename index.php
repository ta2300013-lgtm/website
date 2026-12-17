<?php
require __DIR__.'/lib.php';
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if (isset(CURRENCIES[str($_GET,'cur')])) $_SESSION['cur'] = str($_GET,'cur');
$cur = $_SESSION['cur'] ?? 'EUR';

$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$rank = str($in,'rank'); $crate = str($in,'crate');
$plan = str($in,'plan') === 'lifetime' ? 'lifetime' : 'monthly';
$qty = max(1, min(64, (int)(str($in,'qty') ?: 1)));
$item = null; $errors = [];
if (isset(RANKS[$rank])) {
    $item = RANKS[$rank];
    $eur = $item['price'] * ($plan === 'lifetime' ? LIFETIME_FACTOR : 1);
} elseif (isset(CRATES[$crate])) {
    $item = CRATES[$crate];
    $eur = $item['price'] * $qty; $plan = 'once';
}
$mc = str($_POST,'mcname'); $mail = str($_POST,'email'); $pay = str($_POST,'payment') ?: 'paypal';

if ($item && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], str($_POST,'csrf'))) $errors[] = 'Your session has expired. Reload the page.';
    if (!preg_match('/^[A-Za-z0-9_]{3,16}$/D', $mc)) $errors[] = 'Enter your Minecraft name (3–16 characters).';
    elseif (in_array(http("https://api.mojang.com/users/profiles/minecraft/$mc")[0], [204,404])) $errors[] = 'No Minecraft Java account with this name exists.';
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!in_array($pay, ['paypal','paysafe'])) $errors[] = 'Choose a payment method.';
    if (empty($_POST['agb'])) $errors[] = 'Please accept the terms.';

    if (!$errors) {
        $o = ['id'=>strtoupper(bin2hex(random_bytes(4))), 'time'=>date('c'),
              'item'=>$item['name'].($crate && $plan === 'once' ? " x$qty" : " ($plan)"),
              'plan'=>$plan, 'price'=>convert($eur,$cur), 'currency'=>$cur,
              'mcname'=>$mc, 'email'=>$mail, 'payment'=>$pay,
              'status'=>$pay === 'paypal' ? 'awaiting_payment' : 'open'];
        if (orders(function (&$l) use ($o) { $l[] = $o; return true; })) {
            $_SESSION['last'] = $o['id'];
            header('Location: '.($pay === 'paypal' ? paypal_url($o) : 'index.php?order='.$o['id']), true, 303);
            exit;
        }
        $errors[] = 'The order could not be saved. Please try again later.';
    }
}

$done = null; $id = str($_GET,'order');
if ($id !== '' && $id === ($_SESSION['last'] ?? null)) {
    $done = orders(function (&$l) use ($id) { foreach ($l as $o) if ($o['id'] === $id) return $o; return null; });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(STORE_NAME) ?> – Buy ranks</title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <a class="brand" href="index.php"><?= e(STORE_NAME) ?></a>
  <form method="get">
    <?php foreach (['rank'=>$rank,'crate'=>$crate,'plan'=>$plan,'qty'=>$qty] as $k=>$v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <select name="cur" onchange="this.form.submit()" aria-label="Currency">
      <?php foreach (CURRENCIES as $c=>$x): ?><option <?= $c === $cur ? 'selected' : '' ?>><?= $c ?></option><?php endforeach ?>
    </select>
  </form>
  <span>Server IP: <?= e(SERVER_IP) ?></span>
</header>
<main>
<?php if ($done): ?>
  <section class="panel">
    <h1>Order received</h1>
    <p>Thank you, <?= e($done['mcname']) ?>.</p>
    <p>Order <b><?= e($done['id']) ?></b>: <?= e($done['item']) ?>, <?= money($done['price'],$done['currency']) ?></p>
    <p>Status: <b><?= $done['status'] === 'paid' ? 'Paid' : 'Waiting for payment confirmation' ?></b></p>
  </section>
<?php elseif ($item): ?>
  <section class="panel" style="--rc:<?= $item['color'] ?>">
    <a href="index.php">Back to the store</a>
    <h1><?= e($item['name']) ?></h1>
    <?php if ($plan !== 'once'): ?>
      <p><a href="?rank=<?= e($rank) ?>&plan=monthly">Monthly</a> | <a href="?rank=<?= e($rank) ?>&plan=lifetime">Lifetime</a></p>
    <?php else: ?>
      <form method="get"><input type="hidden" name="crate" value="<?= e($crate) ?>">
        <label>Keys (1–64) <input type="number" name="qty" min="1" max="64" value="<?= $qty ?>" onchange="this.form.submit()"></label></form>
    <?php endif ?>
    <p class="price"><?= money(convert($eur,$cur),$cur) ?><?= $plan === 'monthly' ? ' / month' : '' ?></p>
    <?php foreach ($errors as $err): ?><p class="error"><?= e($err) ?></p><?php endforeach ?>
    <form method="post" action="index.php">
      <?php foreach (['csrf'=>$_SESSION['csrf'],'rank'=>$rank,'crate'=>$crate,'plan'=>$plan,'qty'=>$qty] as $k=>$v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endforeach ?>
      <label>Minecraft name <input name="mcname" maxlength="16" value="<?= e($mc) ?>" required></label>
      <label>Email <input type="email" name="email" value="<?= e($mail) ?>" required></label>
      <label><input type="radio" name="payment" value="paypal" <?= $pay !== 'paysafe' ? 'checked' : '' ?>> PayPal</label>
      <label><input type="radio" name="payment" value="paysafe" <?= $pay === 'paysafe' ? 'checked' : '' ?>> Paysafecard</label>
      <label><input type="checkbox" name="agb" value="1" required> I accept the terms of the store.</label>
      <button class="btn">Order now</button>
    </form>
  </section>
<?php else: ?>
  <h1>Ranks for Bilashsmp</h1>
  <div class="grid">
    <?php foreach (RANKS as $slug=>$r): ?>
      <article class="card" style="--rc:<?= $r['color'] ?>">
        <h2><?= e($r['name']) ?></h2><p><?= e($r['tagline']) ?></p>
        <p class="price"><?= money(convert($r['price'],$cur),$cur) ?> <small>/ month</small></p>
        <ul><?php foreach ($r['perks'] as $p): ?><li><?= e($p) ?></li><?php endforeach ?></ul>
        <a class="btn" href="?rank=<?= $slug ?>&plan=monthly">Subscribe monthly</a>
        <a class="btn alt" href="?rank=<?= $slug ?>&plan=lifetime">Buy lifetime</a>
      </article>
    <?php endforeach ?>
  </div>
  <h1>Crates</h1>
  <div class="grid">
    <?php foreach (CRATES as $slug=>$c): ?>
      <article class="card" style="--rc:<?= $c['color'] ?>">
        <h2><?= e($c['name']) ?></h2><p><?= e($c['tagline']) ?></p>
        <p class="price"><?= money(convert($c['price'],$cur),$cur) ?> <small>/ key</small></p>
        <a class="btn" href="?crate=<?= $slug ?>">Buy keys</a>
      </article>
    <?php endforeach ?>
  </div>
<?php endif ?>
</main>
<footer>© <?= date('Y') ?> <?= e(STORE_NAME) ?>. Not an official Minecraft product, not affiliated with Mojang or Microsoft.</footer>
</body>
</html>
