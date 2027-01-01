<?php

namespace Modules\Assistant\Models;

use Modules\AiBridge\Support\SorModel;

class AiProposal extends SorModel
{
    protected $table = 'ai_action_proposals';

    protected $guarded = [];

    public $timestamps = false;
}
