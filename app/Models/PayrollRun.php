<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $table = 'tbl_payroll_run';

    protected $guarded = ['id'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date'];

    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }
}
