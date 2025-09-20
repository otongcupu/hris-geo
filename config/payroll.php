<?php

return [
    'lateness' => [
        'free_per_period' => 2,
        'tiers' => [
            1 => 25000,
            2 => 25000,
            3 => 25000,
            4 => 50000,
            5 => 50000,
            6 => 100000,
            7 => 100000,
            8 => 100000,
            9 => 100000,
            10 => 100000,
            '>10' => 200000
        ],
    ],
    'bpjs' => [
        'kes_employee_rate' => 0.01, // silakan sesuaikan
        'tk_employee_rate'  => 0.02,
    ],
];
