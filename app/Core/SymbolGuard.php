<?php
/**
 * Root symbols that collide with Laravel stay in ExcelDev\*.
 * cPanel entrypoints keep the historical global names only when those names are free.
 */
function exceldev_global_class_reserved(string $name): bool
{
    if (class_exists($name, false)) {
        return true;
    }
    if (!class_exists('Illuminate\\Foundation\\AliasLoader', false)) {
        return false;
    }
    $loader = Illuminate\Foundation\AliasLoader::getInstance();
    if (method_exists($loader, 'getAliases')) {
        $aliases = $loader->getAliases();

        return isset($aliases[$name]);
    }

    return class_exists($name, true);
}
