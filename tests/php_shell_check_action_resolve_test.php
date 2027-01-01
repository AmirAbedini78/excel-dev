<?php
/**
 * P15 regression: ActionRequest nulls the record, so check transition and inventory
 * reverse must still register on acc_checks and acc_stock_movements for POST .../run.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AiBridge\Support\SorForms;
use Modules\Core\Http\Requests\ActionRequest;
use Modules\Inventory\Resources\StockMovement;
use Modules\Treasury\Resources\AccCheck;

function p15_ar_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

if (! SorForms::boot() || ! class_exists('ShellPostingDomain')) {
    p15_ar_fail('root kernel unavailable');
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

$checks = action_uris(new AccCheck(), '/api/acc-checks/actions/sor-shell-transition-check/run');
if (! in_array('sor-shell-transition-check', $checks, true)) {
    p15_ar_fail('ActionRequest actions() omitted sor-shell-transition-check; got '.implode(',', $checks));
}

$moves = action_uris(new StockMovement(), '/api/stock-movements/actions/sor-shell-reverse-inventory-movement/run');
if (! in_array('sor-shell-reverse-inventory-movement', $moves, true)) {
    p15_ar_fail('ActionRequest actions() omitted sor-shell-reverse-inventory-movement; got '.implode(',', $moves));
}

echo "SHELL CHECK ACTION RESOLVE TEST: PASS\n";