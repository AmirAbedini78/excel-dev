<?php

namespace Modules\MasterData\Models;

use Modules\AiBridge\Support\SorModel;

class CompanyProfile extends SorModel
{
    protected $table = 'acc_company_profiles';

    protected $guarded = [];

    protected $hidden = ['taxpayer_private_key_enc', 'taxpayer_public_key', 'taxpayer_token_type', 'tax_memory_uid', 'extra_json'];
}
