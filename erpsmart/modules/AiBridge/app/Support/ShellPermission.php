<?php

namespace Modules\AiBridge\Support;

use Modules\Accounting\Models\ChartAccount;
use Modules\Accounting\Models\TrialBalanceLine;
use Modules\Accounting\Models\Voucher;
use Modules\Accounting\Models\VoucherLine;
use Modules\Assistant\Models\AiProposal;
use Modules\Inventory\Models\AccWarehouse;
use Modules\Inventory\Models\InventoryDoc;
use Modules\Inventory\Models\InventoryLine;
use Modules\Inventory\Models\InventoryPosition;
use Modules\Inventory\Models\InventoryReceipt;
use Modules\Inventory\Models\InventoryReceiptLine;
use Modules\Inventory\Models\InventoryReservation;
use Modules\Inventory\Models\StockMovement;
use Modules\MasterData\Models\AccProject;
use Modules\MasterData\Models\AccUnit;
use Modules\MasterData\Models\CompanyProfile;
use Modules\MasterData\Models\CostCenter;
use Modules\MasterData\Models\FiscalYear;
use Modules\MasterData\Models\Item;
use Modules\MasterData\Models\ItemGroup;
use Modules\MasterData\Models\Party;
use Modules\Purchasing\Models\ApPayment;
use Modules\Purchasing\Models\PurchaseDoc;
use Modules\Purchasing\Models\PurchaseLine;
use Modules\Purchasing\Models\VendorBill;
use Modules\Purchasing\Models\VendorBillLine;
use Modules\Sales\Models\ArReceipt;
use Modules\Sales\Models\SalesDelivery;
use Modules\Sales\Models\SalesDeliveryLine;
use Modules\Sales\Models\SalesDoc;
use Modules\Sales\Models\SalesLine;
use Modules\Treasury\Models\AccCheck;
use Modules\Treasury\Models\CashAccount;
use Modules\Treasury\Models\CashTransaction;
use Modules\Users\Models\User;

/**
 * Two-layer shell permission copy and root-view mapping.
 * Spatie keys are not always the same string as excel-dev role keys.
 */
class ShellPermission
{
    public const MESSAGES = [
        'erpsmart_permission_denied' => 'مجوز ErpSmart برای مشاهده این بخش را ندارید.',
        'permission_denied' => 'نقش کاربر نگاشت‌شده در هسته اجازه مشاهده این رکوردها را ندارد.',
        'scope_unmapped' => 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
        'scope_required' => 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.',
        'membership_revoked' => 'عضویت کاربر نگاشت‌شده در فضای کاری لغو شده است.',
        'company_forbidden' => 'شرکت نگاشت‌شده در دسترس نیست.',
        'actor_inactive' => 'بازیگر نگاشت‌شده غیرفعال است.',
        'workspace_inactive' => 'فضای کاری نگاشت‌شده غیرفعال است.',
    ];

    public static function message(string $code): string
    {
        return self::MESSAGES[$code] ?? 'دسترسی به رکوردهای این شرکت ممکن نیست.';
    }

    /** Map a Spatie view permission onto the excel-dev role permission. */
    public static function rootViewPermission(string $spatiePermission): string
    {
        return match ($spatiePermission) {
            'purchasing.view' => 'accounting.purchase.view',
            default => $spatiePermission,
        };
    }

    public static function forModel(string $class): string
    {
        return match ($class) {
            Party::class, Item::class, ItemGroup::class, AccUnit::class, CostCenter::class,
            AccProject::class, FiscalYear::class, CompanyProfile::class => 'accounting.master.view',
            SalesDoc::class, SalesLine::class, SalesDelivery::class, SalesDeliveryLine::class,
            ArReceipt::class => 'sales.view',
            PurchaseDoc::class, PurchaseLine::class, VendorBill::class, VendorBillLine::class,
            ApPayment::class => 'accounting.purchase.view',
            InventoryPosition::class, AccWarehouse::class, InventoryDoc::class, InventoryLine::class,
            InventoryReceipt::class, InventoryReceiptLine::class, InventoryReservation::class,
            StockMovement::class => 'inventory.view',
            ChartAccount::class, Voucher::class, CashAccount::class, CashTransaction::class,
            AccCheck::class => 'accounting.view',
            TrialBalanceLine::class, VoucherLine::class => 'accounting.reports.view',
            AiProposal::class => 'ai.use',
            default => '',
        };
    }

    public static function denial(?User $user, string $spatiePermission): ?string
    {
        if ($user === null) {
            return 'erpsmart_permission_denied';
        }
        if (! ($user->isSuperAdmin() || $user->can($spatiePermission))) {
            return 'erpsmart_permission_denied';
        }

        $scopeDenial = ShellCompanyScope::bindingDenial();
        if ($scopeDenial !== null) {
            return $scopeDenial;
        }

        if (! ShellCompanyScope::rootCan(self::rootViewPermission($spatiePermission))) {
            return 'permission_denied';
        }

        return null;
    }
}
