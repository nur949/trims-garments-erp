<?php

namespace App\Actions;

use App\Models\EmployeeAdvance;
use App\Services\Ledger;

/** Money handed to an employee ahead of salary: Dr employee advance, Cr cash or bank. */
class PostEmployeeAdvance
{
    public function __construct(protected Ledger $ledger) {}

    public function __invoke(EmployeeAdvance $advance): void
    {
        $advance->loadMissing('employee');

        $this->ledger->post([
            'date' => $advance->date,
            'type' => 'payment',
            'narration' => 'Advance to '.$advance->employee->name,
            'source' => $advance,
        ], [
            ['kind' => 'employee_advance', 'debit' => $advance->amount, 'party' => ['employee', $advance->employee_id]],
            ['account' => $advance->account_id, 'credit' => $advance->amount],
        ]);
    }
}
