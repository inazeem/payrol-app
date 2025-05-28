<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\HmrcSubmission;
use Carbon\Carbon;

class HmrcSubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $submissions = [
            [
                'submission_type' => 'FPS',
                'tax_year' => '2024-25',
                'pay_period' => '2024-11',
                'employee_ids' => [1, 2, 3],
                'status' => 'accepted',
                'correlation_id' => 'FPS-20241115-ABC123XY',
                'submission_data' => [
                    'employer' => [
                        'paye_reference' => '123/AB12345',
                        'accounts_office_reference' => '123PA00012345'
                    ],
                    'pay_period' => '2024-11',
                    'tax_year' => '2024-25',
                    'employees' => [
                        [
                            'employee_id' => 'EMP001',
                            'nino' => 'AB123456C',
                            'first_name' => 'John',
                            'last_name' => 'Doe',
                            'gross_pay' => 2500.00,
                            'tax_deducted' => 350.00,
                            'ni_deducted' => 200.00,
                            'net_pay' => 1950.00
                        ],
                        [
                            'employee_id' => 'EMP002',
                            'nino' => 'CD789012E',
                            'first_name' => 'Jane',
                            'last_name' => 'Smith',
                            'gross_pay' => 3000.00,
                            'tax_deducted' => 450.00,
                            'ni_deducted' => 240.00,
                            'net_pay' => 2310.00
                        ]
                    ],
                    'totals' => [
                        'gross_pay' => 5500.00,
                        'tax_deducted' => 800.00,
                        'ni_deducted' => 440.00,
                        'net_pay' => 4260.00
                    ]
                ],
                'response_data' => [
                    'status' => 'accepted',
                    'correlation_id' => 'FPS-20241115-ABC123XY',
                    'message' => 'FPS submission accepted by HMRC',
                    'submission_id' => 'HMRC-FPS-SANDBOX001',
                    'timestamp' => '2024-11-15T10:30:00Z'
                ],
                'submitted_at' => Carbon::now()->subDays(5),
                'acknowledged_at' => Carbon::now()->subDays(5)->addMinutes(15),
                'retry_count' => 0
            ],
            [
                'submission_type' => 'EPS',
                'tax_year' => '2024-25',
                'pay_period' => '2024-11',
                'employee_ids' => [],
                'status' => 'accepted',
                'correlation_id' => 'EPS-20241115-DEF456UV',
                'submission_data' => [
                    'employer' => [
                        'paye_reference' => '123/AB12345',
                        'accounts_office_reference' => '123PA00012345'
                    ],
                    'pay_period' => '2024-11',
                    'tax_year' => '2024-25',
                    'no_payment_for_period' => false,
                    'summary' => [
                        'total_gross_pay' => 5500.00,
                        'total_tax' => 800.00,
                        'total_ni' => 440.00,
                        'total_pension' => 275.00,
                        'employee_count' => 2
                    ]
                ],
                'response_data' => [
                    'status' => 'accepted',
                    'correlation_id' => 'EPS-20241115-DEF456UV',
                    'message' => 'EPS submission accepted by HMRC',
                    'submission_id' => 'HMRC-EPS-SANDBOX001',
                    'timestamp' => '2024-11-15T11:00:00Z'
                ],
                'submitted_at' => Carbon::now()->subDays(5),
                'acknowledged_at' => Carbon::now()->subDays(5)->addMinutes(10),
                'retry_count' => 0
            ],
            [
                'submission_type' => 'FPS',
                'tax_year' => '2024-25',
                'pay_period' => '2024-10',
                'employee_ids' => [1, 2],
                'status' => 'submitted',
                'correlation_id' => 'FPS-20241015-GHI789ST',
                'submission_data' => [
                    'employer' => [
                        'paye_reference' => '123/AB12345',
                        'accounts_office_reference' => '123PA00012345'
                    ],
                    'pay_period' => '2024-10',
                    'tax_year' => '2024-25',
                    'employees' => [
                        [
                            'employee_id' => 'EMP001',
                            'nino' => 'AB123456C',
                            'first_name' => 'John',
                            'last_name' => 'Doe',
                            'gross_pay' => 2500.00,
                            'tax_deducted' => 350.00,
                            'ni_deducted' => 200.00,
                            'net_pay' => 1950.00
                        ]
                    ]
                ],
                'response_data' => [
                    'status' => 'submitted',
                    'correlation_id' => 'FPS-20241015-GHI789ST',
                    'message' => 'FPS submission received, processing',
                    'submission_id' => 'HMRC-FPS-SANDBOX002',
                    'timestamp' => '2024-10-15T14:20:00Z'
                ],
                'submitted_at' => Carbon::now()->subDays(10),
                'retry_count' => 0
            ],
            [
                'submission_type' => 'FPS',
                'tax_year' => '2024-25',
                'pay_period' => '2024-09',
                'employee_ids' => [3],
                'status' => 'failed',
                'correlation_id' => 'FPS-20240915-JKL012QR',
                'submission_data' => [
                    'employer' => [
                        'paye_reference' => '123/AB12345',
                        'accounts_office_reference' => '123PA00012345'
                    ],
                    'pay_period' => '2024-09',
                    'tax_year' => '2024-25',
                    'employees' => [
                        [
                            'employee_id' => 'EMP003',
                            'nino' => 'INVALID',
                            'first_name' => 'Bob',
                            'last_name' => 'Wilson',
                            'gross_pay' => 2800.00,
                            'tax_deducted' => 400.00,
                            'ni_deducted' => 220.00,
                            'net_pay' => 2180.00
                        ]
                    ]
                ],
                'response_data' => [
                    'status' => 'failed',
                    'correlation_id' => 'FPS-20240915-JKL012QR',
                    'error' => 'VALIDATION_ERROR',
                    'message' => 'Invalid employee National Insurance number format',
                    'details' => [
                        'field' => 'employee.nino',
                        'code' => 'INVALID_NINO_FORMAT'
                    ],
                    'timestamp' => '2024-09-15T09:45:00Z'
                ],
                'error_message' => 'Invalid employee National Insurance number format',
                'submitted_at' => Carbon::now()->subDays(30),
                'retry_count' => 2
            ],
            [
                'submission_type' => 'EPS',
                'tax_year' => '2024-25',
                'pay_period' => '2024-08',
                'employee_ids' => [],
                'status' => 'accepted',
                'correlation_id' => 'EPS-20240815-MNO345PQ',
                'submission_data' => [
                    'employer' => [
                        'paye_reference' => '123/AB12345',
                        'accounts_office_reference' => '123PA00012345'
                    ],
                    'pay_period' => '2024-08',
                    'tax_year' => '2024-25',
                    'no_payment_for_period' => true
                ],
                'response_data' => [
                    'status' => 'accepted',
                    'correlation_id' => 'EPS-20240815-MNO345PQ',
                    'message' => 'EPS submission accepted by HMRC',
                    'submission_id' => 'HMRC-EPS-SANDBOX002',
                    'timestamp' => '2024-08-15T16:30:00Z'
                ],
                'submitted_at' => Carbon::now()->subDays(45),
                'acknowledged_at' => Carbon::now()->subDays(45)->addMinutes(5),
                'retry_count' => 0
            ]
        ];

        foreach ($submissions as $submission) {
            HmrcSubmission::create($submission);
        }
    }
} 