<?php
require __DIR__.'/lib.php';
$url = PAYPAL_SANDBOX ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr' : 'https://ipnpb.paypal.com/cgi-bin/webscr';
[$code, $answer] = http($url, 'cmd=_notify-validate&'.file_get_contents('php://input'));
if ($code !== 200) { http_response_code(500); exit; }
if (trim($answer) !== 'VERIFIED') exit;
if (str($_POST,'payment_status') !== 'Completed' || !in_array(str($_POST,'txn_type'), ['web_accept','subscr_payment'])) exit;

orders(function (&$list) {
    foreach ($list as &$o) {
        if ($o['id'] !== str($_POST,'custom')) continue;
        $txn = str($_POST,'txn_id');
        if (in_array($txn, $o['txns'] ?? [])) return;
        $ok = strcasecmp(str($_POST,'receiver_email') ?: str($_POST,'business'), PAYPAL_EMAIL) === 0
            && str($_POST,'mc_currency') === $o['currency']
            && abs((float)str($_POST,'mc_gross') - $o['price']) < 0.005;
        $o['status'] = $ok ? 'paid' : 'payment_mismatch';
        $o['txns'][] = $txn;
    }
});
