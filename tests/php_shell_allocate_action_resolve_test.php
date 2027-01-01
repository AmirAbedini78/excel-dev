<?php
/**
 * P03 regression: ActionRequest nulls the record, so allocate/reverse must still
 * register on erp_ar_receipts and erp_ap_payments. Run endpoint uses this list.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AiBridge\Support\SorForms;
use Modules\Core\Http\Requests\ActionRequest;
use Modules\Purchasing\Resources\ApPayment;
use Modules\Sales\Resources\ArReceipt;

function ar_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

if (! SorForms::boot() || ! class_exists('ShellPostingDomain')) {
    ar_fail('root kernel unavailable');
}

function action_uris(object $resource, string $uri): array
{
    $request = ActionRequest::create($uri, 'POST', ['ids' => [1]]);
    $keys = [];
    foreach ($resource->actions($request) as $action) {
        $keys[] = $action->uriKey();
    }

    return $keys;
}

$ar = action_uris(new ArReceipt(), '/api/ar-receipts/actions/sor-shell-allocate-ar-receipt/run');
if (! in_array('sor-shell-allocate-ar-receipt', $ar, true)) {
    ar_fail('ActionRequest actions() omitted sor-shell-allocate-ar-receipt; got '.implode(',', $ar));
}
if (! in_array('sor-shell-reverse-ar-receipt', $ar, true)) {
    ar_fail('ActionRequest actions() omitted sor-shell-reverse-ar-receipt; got '.implode(',', $ar));
}
if (! in_array('sor-shell-post-ar-receipt', $ar, true)) {
    ar_fail('ActionRequest actions() omitted sor-shell-post-ar-receipt; got '.implode(',', $ar));
}
if (! in_array('sor-treasury-ar-receipt-confirm', $ar, true)) {
    ar_fail('ActionRequest actions() omitted sor-treasury-ar-receipt-confirm; got '.implode(',', $ar));
}

$ap = action_uris(new ApPayment(), '/api/ap-payments/actions/sor-shell-allocate-ap-payment/run');
if (! in_array('sor-shell-allocate-ap-payment', $ap, true)) {
    ar_fail('ActionRequest actions() omitted sor-shell-allocate-ap-payment; got '.implode(',', $ap));
}
if (! in_array('sor-shell-post-ap-payment', $ap, true)) {
    ar_fail('ActionRequest actions() omitted sor-shell-post-ap-payment; got '.implode(',', $ap));
}
if (! in_array('sor-treasury-ap-payment-confirm', $ap, true)) {
    ar_fail('ActionRequest actions() omitted sor-treasury-ap-payment-confirm; got '.implode(',', $ap));
}

echo "SHELL ALLOCATE ACTION RESOLVE TEST: PASS\n";
