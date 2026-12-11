<?php
/**
 * Concord CRM - https://www.concordcrm.com
 *
 * @version   1.7.0
 *
 * @link      Releases - https://www.concordcrm.com/releases
 * @link      Terms Of Service - https://www.concordcrm.com/terms
 *
 * @copyright Copyright (c) 2022-2025 KONKORD DIGITAL
 */

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->preferLocalGrapesjsAssets();
    }

    /**
     * Point Saas GrapesJS plugins at self-hosted /vendor/cdn copies (VPN-proof).
     */
    protected function preferLocalGrapesjsAssets(): void
    {
        if (! config()->has('laravel-grapesjs.plugins.custom')) {
            return;
        }

        $custom = config('laravel-grapesjs.plugins.custom', []);

        if (isset($custom['grapesjs-custom-code'])) {
            $custom['grapesjs-custom-code'] = '/vendor/cdn/grapesjs/grapesjs-custom-code.js';
        }

        foreach ($custom as $index => $plugin) {
            if (! is_array($plugin) || empty($plugin['scripts']) || ! is_array($plugin['scripts'])) {
                continue;
            }

            $custom[$index]['scripts'] = array_map(static function ($script) {
                return match (true) {
                    str_contains((string) $script, 'ckeditor.com') => '/vendor/cdn/ckeditor/ckeditor.js',
                    str_contains((string) $script, 'grapesjs-plugin-ckeditor') => '/vendor/cdn/grapesjs/grapesjs-plugin-ckeditor.js',
                    str_contains((string) $script, 'grapesjs-plugin-forms') => '/vendor/cdn/grapesjs/grapesjs-plugin-forms.js',
                    default => $script,
                };
            }, $plugin['scripts']);
        }

        config(['laravel-grapesjs.plugins.custom' => $custom]);
    }
}
