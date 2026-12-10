<?php

namespace Modules\AiBridge\Providers;

use Closure;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Facades\SettingsMenu;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Settings\SettingsMenuItem;
use Modules\Core\Support\ModuleServiceProvider;

/**
 * ErpSmart shell module for excel-dev AI bridge (read-only vertical slice).
 * Mutations / proposal execution remain on excel-dev SoR.
 */
class AiBridgeServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [];

    public function boot(): void
    {
        //
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function setup(): void
    {
        Innoclapps::permissions(function ($manager) {
            $manager->group(['name' => 'aibridge', 'as' => 'میز عملیات اکسل'], function ($manager) {
                $permissions = [
                    'ai.use' => 'استفاده از دستیار و صندوق پیشنهاد',
                    'ai.actions.approve' => 'تأیید و رد پیشنهاد',
                    'accounting.master.view' => 'مشاهده اطلاعات پایه',
                    'accounting.master.manage' => 'اجرای پیشنهاد اطلاعات پایه',
                    'accounting.view' => 'مشاهده حسابداری و خزانه',
                    'accounting.reports.view' => 'مشاهده گزارش‌های حسابداری',
                    'inventory.view' => 'مشاهده انبار و موجودی',
                    'sales.view' => 'مشاهده فروش',
                ];

                foreach ($permissions as $name => $label) {
                    $manager->view($name, ['as' => $label, 'permissions' => [$name => $label]]);
                }
            });
        });
    }

    public function menu(): array
    {
        return [
            MenuItem::make('اکسل', '#')
                ->id('excel-product')
                ->icon('OfficeBuilding')
                ->position(2)
                ->defaultCollapsed(false)
                ->children([
                    MenuItem::make('دستیار هوشمند', '/excel/agent')->id('excel-agent')->icon('Sparkles'),
                    MenuItem::make('طرف‌حساب و کالا', '/excel/master')->id('excel-master')->icon('Users'),
                    MenuItem::make('حسابداری', '/excel/accounting')->id('excel-accounting')->icon('ChartSquareBar'),
                    MenuItem::make('انبار و موجودی', '/excel/inventory')->id('excel-inventory')->icon('ArchiveBox'),
                    MenuItem::make('فروش و فاکتور', '/excel/sales')->id('excel-sales')->icon('DocumentText'),
                    MenuItem::make('خزانه', '/excel/treasury')->id('excel-treasury')->icon('CurrencyDollar'),
                    MenuItem::make('صندوق پیشنهاد', '/excel/proposals')->id('excel-proposals')->icon('Inbox'),
                ]),
        ];
    }

    protected function registerSettingsMenuItems(): void
    {
        SettingsMenu::register(function () {
            return [
                SettingsMenuItem::make('aibridge', __('aibridge::aibridge.settings_title'))
                    ->path('/settings/ai')
                    ->icon('Sparkles')
                    ->order(55),
            ];
        });
    }

    protected function scriptData(): Closure|array
    {
        return [
            'aibridge' => [
                'contract' => 'aibridge-read-v1',
                'mcp_default' => config('aibridge.mcp_default', 'off'),
                'sor_configured' => trim((string) config('aibridge.sor_base_url', '')) !== '',
                'builder_definition_slug' => config('aibridge.builder_definition_slug'),
            ],
        ];
    }

    protected function moduleName(): string
    {
        return 'AiBridge';
    }

    protected function moduleNameLower(): string
    {
        return 'aibridge';
    }
}
