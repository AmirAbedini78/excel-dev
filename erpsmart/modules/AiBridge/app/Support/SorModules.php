<?php

namespace Modules\AiBridge\Support;

use Throwable;

class SorModules
{
    public static function states(): array
    {
        $scope = ShellCompanyScope::current();
        if ($scope === null || ! SorForms::boot()) {
            return [];
        }
        $key = 'shell.modules.'.$scope['workspace_id'];
        $states = request()->attributes->get($key);
        if ($states === null) {
            try {
                $states = \ModuleRegistry::shellStates((int) $scope['workspace_id']);
            } catch (Throwable) {
                $states = [];
            }
            request()->attributes->set($key, $states);
        }

        return $states;
    }

    public static function enabled(string $module): bool
    {
        return (bool) (self::states()[$module]['enabled'] ?? false);
    }

    public static function title(string $module): string
    {
        return (string) (self::states()[$module]['title'] ?? $module);
    }
}
