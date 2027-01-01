<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class LegacyPhonebook extends SorModel
{
    protected $table = 'phonebook_entries';

    protected static string $rootPermission = 'phonebook.view';

    protected static string $companyScope = 'client_company';
}
