<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtEventAttendees extends SorModel
{
    protected $table = 'erp_ext_event_attendees';

    protected static string $rootPermission = 'enterprise.growth.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
