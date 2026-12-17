<?php
require __DIR__.'/config.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function str($a, $k) { return isset($a[$k]) && is_string($a[$k]) ? trim($a[$k]) : ''; }
function money($v, $c) { return number_format($v, 2).' '.CURRENCIES[$c][0]; }
function convert($eur, $c) { return round($eur * CURRENCIES[$c][1], 2); }

/* Liest die Bestellungen mit Dateisperre; gibt $fn eine Referenz zum Aendern. */
function orders(callable $fn) {
    $h = fopen(__DIR__.'/data/orders.json', 'c+');
    if (!$h) return null;
    flock($h, LOCK_EX);
    $list = json_decode(stream_get_contents($h), true) ?: [];
    $old = $list;
    $result = $fn($list);
    if ($list !== $old) {
        ftruncate($h, 0); rewind($h);
        fwrite($h, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    flock($h, LOCK_UN); fclose($h);
    return $result;
}

function http($url, $post = null) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>10, CURLOPT_USERAGENT=>'BilashsmpStore/1.0']);
    if ($post !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $post);
    $body = curl_exec($c);
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), (string)$body];
}

function paypal_url($o) {
    $host = PAYPAL_SANDBOX ? 'www.sandbox.paypal.com' : 'www.paypal.com';
    $price = number_format($o['price'], 2, '.', '');
    $p = ['business'=>PAYPAL_EMAIL, 'item_name'=>$o['item']." ({$o['mcname']})", 'currency_code'=>$o['currency'],
          'custom'=>$o['id'], 'no_shipping'=>1, 'charset'=>'utf-8',
          'return'=>PUBLIC_URL.'/index.php?order='.$o['id'], 'cancel_return'=>PUBLIC_URL.'/index.php',
          'notify_url'=>PUBLIC_URL.'/ipn.php'];
    $p += $o['plan'] === 'monthly'
        ? ['cmd'=>'_xclick-subscriptions', 'a3'=>$price, 'p3'=>1, 't3'=>'M', 'src'=>1]
        : ['cmd'=>'_xclick', 'amount'=>$price];
    return "https://$host/cgi-bin/webscr?".http_build_query($p);
}
