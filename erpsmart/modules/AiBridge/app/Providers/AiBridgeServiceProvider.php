<?php

namespace Modules\AiBridge\Providers;

use Closure;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Facades\SettingsMenu;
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
                    'purchasing.view' => 'مشاهده خرید و تطبیق سه‌طرفه',
                    'production.view' => 'مشاهده تولید و ساخت',
                    'trade.view' => 'مشاهده بازرگانی و لجستیک',
                    'workflow.view' => 'مشاهده استودیو فرآیند',
                    'crm.view' => 'مشاهده فرصت‌های طرف‌حساب',
                ];

                foreach ($permissions as $name => $label) {
                    $manager->view($name, ['as' => $label, 'permissions' => [$name => $label]]);
                }
            });
        });
    }

    public function menu(): array
    {
        return [];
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
