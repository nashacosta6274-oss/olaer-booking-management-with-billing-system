<?php

// Semi-monthly payroll. Update these when the government changes its rates.
return [
    'periods_per_month' => 2,
    'working_days_per_year' => 313,
    'overtime_multiplier' => '1.25',
    'sss' => ['rate' => '0.05', 'min_msc' => 5000, 'max_msc' => 35000],
    'philhealth' => ['rate' => '0.025', 'floor' => 10000, 'ceiling' => 100000],
    'pagibig' => ['rate' => '0.02', 'ceiling' => 10000],
    // Monthly withholding tax: [over, base tax, rate on excess], highest first.
    'tax' => [
        [666667, 183541.80, 0.35], [166667, 33541.80, 0.30], [66667, 8541.80, 0.25],
        [33333, 1875, 0.20], [20833, 0, 0.15],
    ],
];
