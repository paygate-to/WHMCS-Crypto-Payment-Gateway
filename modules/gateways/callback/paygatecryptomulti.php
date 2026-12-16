<?php
/**
 * PayGate.to — payment confirmation callback for the multicoin (multi mode)
 * gateway. PayGate appends value_coin, coin and txid_in to the callback URL.
 * The received coin is valued in the invoice currency and the invoice is marked
 * paid when it meets the expected amount (with tolerance + optional fees).
 */

// WHMCS's init.php HTML-escapes $_SERVER['QUERY_STRING'] (every & becomes &amp;),
// so keep the raw query string exactly as received for the PayGate signature check.
$paygateRawQuery = isset($_SERVER['QUERY_STRING']) ? (string) $_SERVER['QUERY_STRING'] : '';

$invoiceId = isset($_GET['invoice_id']) ? (int) $_GET['invoice_id'] : 0;
$valueCoin = isset($_GET['value_coin']) ? $_GET['value_coin'] : '';
$paidCoin  = isset($_GET['coin']) ? $_GET['coin'] : '';
$txidIn    = isset($_GET['txid_in']) ? $_GET['txid_in'] : '';
$sig       = isset($_GET['sig']) ? $_GET['sig'] : '';

if ($invoiceId <= 0) {
    die('Invalid invoice ID');
}

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../paygatecrypto/lib.php';

$gatewayModuleName = basename(__FILE__, '.php'); // paygatecryptomulti
$gatewayParams     = getGatewayVariables($gatewayModuleName);
$apiBase           = pgc_api_base(isset($gatewayParams['api_domain']) ? $gatewayParams['api_domain'] : '');

if (!$gatewayParams['type']) {
    die('Module not activated');
}

$payload = pgc_read_invoice_payload($invoiceId);
if (!$payload || !isset($payload['v']) || $payload['v'] !== 'multi') {
    die('Error: invoice has no reference payment data.');
}

if (!pgc_verify_sig($invoiceId, isset($payload['nonce']) ? $payload['nonce'] : '', $sig)) {
    logTransaction($gatewayParams['name'], $_GET, 'Rejected: invalid callback signature');
    pgc_fail(403, 'Invalid callback signature');
}

// PayGate's RSA signature over the exact URL it requested: proves the callback
// came from PayGate and that value_coin / coin were not changed. Required.
$paygateSignature = pgc_verify_paygate_signature(pgc_callback_base($gatewayModuleName), $paygateRawQuery);
if (!$paygateSignature['verified']) {
    logTransaction($gatewayParams['name'], $_GET, 'Rejected: PayGate signature ' . $paygateSignature['reason']);
    pgc_fail(403, 'Invalid PayGate signature (' . $paygateSignature['reason'] . ')');
}

// Unconfirmed (pending=1) notifications never change the invoice; the confirmed callback follows.
if (isset($_GET['pending']) && $_GET['pending'] === '1') {
    header('HTTP/1.1 200 OK');
    header('Content-Type: text/plain');
    echo '*ok*';
    exit;
}

$invoice = localAPI('GetInvoice', array('invoiceid' => $invoiceId));
if (!isset($invoice['result']) || $invoice['result'] !== 'success') {
    die('Invalid invoice');
}
if ($invoice['status'] === 'Paid') {
    header('HTTP/1.1 200 OK');
    header('Content-Type: text/plain');
    echo '*ok*';
    exit;
}

// Never mark paid an invoice that has nothing to pay. WHMCS fixed a bug that produced invoices
// with a $0.00 or negative total in 8.13.9, 9.0.11 and 9.1.3 (CVE-2026-138269).
$invoiceBalance = isset($invoice['balance']) ? (float) $invoice['balance'] : (float) $invoice['total'];
if ((float) $invoice['total'] <= 0 || $invoiceBalance <= 0 || (float) $payload['amount'] <= 0) {
    logTransaction($gatewayParams['name'], $_GET, 'Rejected: invoice has nothing to pay (total ' . $invoice['total'] . ', balance ' . $invoiceBalance . ')');
    pgc_fail(409, 'Error: invoice ' . $invoiceId . ' has nothing to pay, so it is not marked paid. Check this invoice in WHMCS.');
}

$currency = isset($payload['currency']) ? $payload['currency'] : '';

// Without a coin and amount there is nothing to value: refuse it (a retry would never succeed).
if ($paidCoin === '' || !is_numeric($valueCoin)) {
    logTransaction($gatewayParams['name'], $_GET, 'Rejected: no payout');
    pgc_fail(400, 'Error: missing coin or value_coin.');
}

// Value the received coin in the invoice currency.
$info = pgc_get_json($apiBase . pgc_coin_path($paidCoin) . '/info.php');
if (!$info || !isset($info['prices'][$currency])) {
    pgc_fail(503, 'Error: failed to fetch coin pricing for verification.'); // temporary: PayGate.to calls again
}
$coinPrice    = (float) $info['prices'][$currency];
$receivedFiat = (float) $valueCoin * $coinPrice;

$expectedFiat = (float) $payload['amount'];
$tolerance    = (float) $payload['tolerance'];
$minRequired  = $expectedFiat * $tolerance;

if (isset($payload['fees']) && $payload['fees'] === '1') {
    $fees = pgc_get_json($apiBase . pgc_coin_path($paidCoin) . '/fees.php');
    if (!$fees || !isset($fees['estimated_cost_currency'][$currency])) {
        pgc_fail(503, 'Error: failed to fetch coin fee data for verification.'); // temporary: PayGate.to calls again
    }
    $minRequired += (float) $fees['estimated_cost_currency'][$currency];
}

if ($receivedFiat < $minRequired) {
    $note = sprintf(
        '[Underpaid] Received %s %s (~%.2f %s), required minimum: %.2f %s. TXID: %s',
        $valueCoin, strtoupper($paidCoin), $receivedFiat, $currency, $minRequired, $currency, $txidIn
    );
    logTransaction($gatewayParams['name'], $_GET, 'Underpaid');
    die('Error: ' . $note);
}

$transId = 'pgcmulti_' . $paidCoin . '_' . $txidIn;
checkCbTransID($transId);

// The whole balance, or only the amount the customer was shown if the invoice grew since.
$recordAmount = pgc_amount_to_record($invoice, $payload);
addInvoicePayment($invoiceId, $transId, $recordAmount, '', $gatewayModuleName);
logTransaction($gatewayParams['name'], $_GET, $recordAmount === '' ? 'Successful' : 'Successful (part payment of ' . $recordAmount . ': the invoice grew after the customer was shown the amount)');

header('HTTP/1.1 200 OK');
header('Content-Type: text/plain');
echo '*ok*';
exit;
