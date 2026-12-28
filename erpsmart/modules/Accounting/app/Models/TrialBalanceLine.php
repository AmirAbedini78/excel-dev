<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class TrialBalanceLine extends SorModel
{
    protected $table = 'acc_accounts';

    protected $guarded = [];

    protected $appends = ['debit', 'credit', 'balance'];

    public function getDebitAttribute(): float
    {
        return (float) ($this->trialRow()['debit'] ?? 0);
    }

    public function getCreditAttribute(): float
    {
        return (float) ($this->trialRow()['credit'] ?? 0);
    }

    public function getBalanceAttribute(): float
    {
        return (float) ($this->trialRow()['balance'] ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    protected function trialRow(): array
    {
        $map = \Modules\Accounting\Support\TrialBalanceMap::rows();

        return $map[(int) $this->id] ?? [];
    }
}
