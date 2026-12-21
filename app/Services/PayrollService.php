<?php

namespace App\Services;

class PayrollService
{
    /** @return array<string, float> Amounts for one semi-monthly payslip. */
    public function compute(float $rate, float $days, float $otHours, float $allowance, float $other, bool $minimumWage): array
    {
        $c = config('payroll');
        $n = $c['periods_per_month'];
        $gross = round($rate * $days + $rate / 8 * $c['overtime_multiplier'] * $otHours + $allowance, 2);
        $sss = $philhealth = $pagibig = $tax = 0.0;

        if ($gross > 0) {
            $basic = $rate * $c['working_days_per_year'] / 12;
            $msc = min(max(round($gross * $n / 500) * 500, $c['sss']['min_msc']), $c['sss']['max_msc']);
            $sss = round($msc * $c['sss']['rate'] / $n, 2);
            $phBase = min(max($basic, $c['philhealth']['floor']), $c['philhealth']['ceiling']);
            $philhealth = round($phBase * $c['philhealth']['rate'] / $n, 2);
            $pagibig = round(min($basic, $c['pagibig']['ceiling']) * $c['pagibig']['rate'] / $n, 2);

            if (! $minimumWage) {
                $monthly = ($gross - $sss - $philhealth - $pagibig) * $n;
                foreach ($c['tax'] as [$over, $base, $pct]) {
                    if ($monthly > $over) {
                        $tax = round(($base + ($monthly - $over) * $pct) / $n, 2);
                        break;
                    }
                }
            }
        }

        $net = round($gross - $sss - $philhealth - $pagibig - $tax - $other, 2);

        return compact('gross', 'sss', 'philhealth', 'pagibig', 'tax', 'net');
    }
}
