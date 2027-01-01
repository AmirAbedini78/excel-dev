<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class TrialBalanceLine extends SorModel
{
    protected $table = 'acc_accounts';

    protected $guarded = [];

    protected $appends = ['debit', 'credit', 'balance', 'as_of_date'];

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

    public function getAsOfDateAttribute(): string
    {
        $value = trim((string) ($this->trialRow()['as_of_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return $value;
        }

        return \Modules\Accounting\Support\TrialBalanceMap::asOfDate();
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
