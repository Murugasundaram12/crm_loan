<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BankDemoDataSeeder extends Seeder
{
    /**
     * Idempotently seed realistic Bank Telecalling CRM demo data
     * without modifying existing Super Admin credentials or triggering external side effects.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            BankRolePermissionSeeder::class,
            BankLoanCategorySeeder::class,
        ]);

        Model::withoutEvents(function () {
            $stages     = $this->seedLoanStages();
            $categories = $this->seedCategoriesLookup();
            [$branches, $teams] = $this->seedBranchesAndTeams();
            $users      = $this->seedUsers($branches, $teams);

            // Attach team leaders
            $teams['CHN-ALPHA']->update(['leader_id' => $users['tl_alpha']->id]);
            $teams['CBE-GAMMA']->update(['leader_id' => $users['tl_gamma']->id]);

            $customers = $this->seedCustomers($branches, $teams, $users);
            $leads     = $this->seedLoanLeads($branches, $teams, $users, $customers, $stages, $categories);

            $this->seedDocuments($leads, $users);
            $this->seedFollowups($leads, $users);
            $this->seedCallLogs($leads, $users);
            $this->seedAttendanceAndLeaves($users);
        });
    }

    private function seedLoanStages(): array
    {
        $stageNames = [
            1 => 'Waiting',
            2 => 'Document Collected',
            3 => 'Loan In Process',
            4 => 'Payment Hold',
            5 => 'Loan Approved',
            6 => 'Loan Debited',
        ];

        $result = [];
        foreach ($stageNames as $order => $name) {
            $stage = LeadStage::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])->first();
            if (!$stage) {
                $stage = LeadStage::create([
                    'name'       => $name,
                    'sort_order' => $order,
                    'status'     => 1,
                ]);
            }
            $result[$name] = $stage;
        }

        return $result;
    }

    private function seedCategoriesLookup(): array
    {
        return LeadRequirement::whereIn('name', [
            '4-Wheeler Loan',
            'Used Vehicle Loan',
            'New Vehicle Loan',
            'Heavy Vehicle Loan',
        ])->get()->keyBy('name')->all();
    }

    private function seedBranchesAndTeams(): array
    {
        $chennai = Branch::firstOrCreate(
            ['code' => 'CHN-MAIN'],
            ['name' => 'Chennai Main Branch', 'status' => 1]
        );
        $coimbatore = Branch::firstOrCreate(
            ['code' => 'CBE-WEST'],
            ['name' => 'Coimbatore West Branch', 'status' => 1]
        );

        $alpha = Team::firstOrCreate(
            ['code' => 'CHN-ALPHA'],
            ['name' => 'Chennai Alpha Team', 'branch_id' => $chennai->id, 'status' => 1]
        );
        $beta = Team::firstOrCreate(
            ['code' => 'CHN-BETA'],
            ['name' => 'Chennai Beta Team', 'branch_id' => $chennai->id, 'status' => 1]
        );
        $gamma = Team::firstOrCreate(
            ['code' => 'CBE-GAMMA'],
            ['name' => 'Coimbatore Gamma Team', 'branch_id' => $coimbatore->id, 'status' => 1]
        );

        return [
            ['CHN-MAIN' => $chennai, 'CBE-WEST' => $coimbatore],
            ['CHN-ALPHA' => $alpha, 'CHN-BETA' => $beta, 'CBE-GAMMA' => $gamma],
        ];
    }

    private function seedUsers(array $branches, array $teams): array
    {
        $password = Hash::make('Demo@1234');

        $specs = [
            'manager' => [
                'email' => 'manager@bankdemo.local',
                'name' => 'Suresh Bank Manager',
                'role' => 'Bank Manager',
                'branch' => $branches['CHN-MAIN']->id,
                'team' => null,
                'target' => 25,
                'salary' => 55000,
                'designation' => 'Bank Manager',
            ],
            'hr' => [
                'email' => 'hr@bankdemo.local',
                'name' => 'Divya HR',
                'role' => 'HR',
                'branch' => $branches['CHN-MAIN']->id,
                'team' => null,
                'target' => 25,
                'salary' => 35000,
                'designation' => 'HR Executive',
            ],
            'tl_alpha' => [
                'email' => 'tl.alpha@bankdemo.local',
                'name' => 'Vikram Team Leader',
                'role' => 'Team Leader',
                'branch' => $branches['CHN-MAIN']->id,
                'team' => $teams['CHN-ALPHA']->id,
                'target' => 25,
                'salary' => 32000,
                'designation' => 'Team Leader',
            ],
            'tl_gamma' => [
                'email' => 'tl.gamma@bankdemo.local',
                'name' => 'Meena Team Leader',
                'role' => 'Team Leader',
                'branch' => $branches['CBE-WEST']->id,
                'team' => $teams['CBE-GAMMA']->id,
                'target' => 25,
                'salary' => 32000,
                'designation' => 'Team Leader',
            ],
            'arun' => [
                'email' => 'arun@bankdemo.local',
                'name' => 'Arun Telecaller',
                'role' => 'Telecaller',
                'branch' => $branches['CHN-MAIN']->id,
                'team' => $teams['CHN-ALPHA']->id,
                'target' => 25,
                'salary' => 18000,
                'designation' => 'Telecaller',
            ],
            'priya' => [
                'email' => 'priya@bankdemo.local',
                'name' => 'Priya Telecaller',
                'role' => 'Telecaller',
                'branch' => $branches['CHN-MAIN']->id,
                'team' => $teams['CHN-BETA']->id,
                'target' => 30,
                'salary' => 19500,
                'designation' => 'Telecaller',
            ],
            'karthik' => [
                'email' => 'karthik@bankdemo.local',
                'name' => 'Karthik Telecaller',
                'role' => 'Telecaller',
                'branch' => $branches['CBE-WEST']->id,
                'team' => $teams['CBE-GAMMA']->id,
                'target' => 20,
                'salary' => 17500,
                'designation' => 'Telecaller',
            ],
        ];

        $users = [];
        foreach ($specs as $key => $spec) {
            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name'              => $spec['name'],
                    'password'          => $password,
                    'designation'       => $spec['designation'],
                    'branch_id'         => $spec['branch'],
                    'team_id'           => $spec['team'],
                    'daily_call_target' => $spec['target'],
                    'base_salary'       => $spec['salary'],
                    'status'            => 1,
                ]
            );

            $role = Role::where('name', $spec['role'])->where('guard_name', 'web')->first();
            if ($role && !$user->hasRole($role->name)) {
                $user->assignRole($role);
            }

            if ($spec['branch']) {
                $user->branches()->syncWithoutDetaching([$spec['branch'] => ['is_primary' => true]]);
            }
            if ($spec['team']) {
                $user->teams()->syncWithoutDetaching([$spec['team'] => ['is_primary' => true]]);
            }

            $users[$key] = $user;
        }

        return $users;
    }

    private function seedCustomers(array $branches, array $teams, array $users): array
    {
        $customerSpecs = [
            ['key' => 'c1', 'mobile' => '9840100001', 'name' => 'Ramesh Kumar',   'branch' => 'CHN-MAIN', 'team' => 'CHN-ALPHA', 'owner' => 'arun'],
            ['key' => 'c2', 'mobile' => '9840100002', 'name' => 'Lakshmi Narayanan', 'branch' => 'CHN-MAIN', 'team' => 'CHN-ALPHA', 'owner' => 'arun'],
            ['key' => 'c3', 'mobile' => '9840100003', 'name' => 'Senthil Nathan', 'branch' => 'CHN-MAIN', 'team' => 'CHN-BETA',  'owner' => 'priya'],
            ['key' => 'c4', 'mobile' => '9840100004', 'name' => 'Balamurugan S',  'branch' => 'CBE-WEST', 'team' => 'CBE-GAMMA', 'owner' => 'karthik'],
            ['key' => 'c5', 'mobile' => '9840100005', 'name' => 'Anitha Raj',     'branch' => 'CHN-MAIN', 'team' => 'CHN-BETA',  'owner' => 'priya'],
            ['key' => 'c6', 'mobile' => '9840100006', 'name' => 'Prakash V',      'branch' => 'CBE-WEST', 'team' => 'CBE-GAMMA', 'owner' => 'karthik'],
        ];

        $customers = [];
        foreach ($customerSpecs as $spec) {
            $customer = Customer::firstOrCreate(
                ['mobile' => $spec['mobile']],
                [
                    'name'       => $spec['name'],
                    'branch_id'  => $branches[$spec['branch']]->id,
                    'team_id'    => $teams[$spec['team']]->id,
                    'created_by' => $users[$spec['owner']]->id,
                    'owner_by'   => $users[$spec['owner']]->id,
                    'assign_by'  => $users[$spec['owner']]->id,
                ]
            );
            $customers[$spec['key']] = $customer;
        }

        return $customers;
    }

    private function seedLoanLeads(array $branches, array $teams, array $users, array $customers, array $stages, array $categories): array
    {
        $leadSpecs = [
            [
                'key' => 'l1', 'title' => 'DEMO-LOAN-001', 'customer' => 'c1',
                'branch' => 'CHN-MAIN', 'team' => 'CHN-ALPHA', 'owner' => 'arun',
                'category' => '4-Wheeler Loan', 'stage' => 'Waiting',
                'expected' => 650000, 'approved' => null, 'debited' => null,
                'vehicle_model' => 'Hyundai Creta', 'vehicle_number' => 'TN09AB1001', 'vehicle_year' => 2024,
            ],
            [
                'key' => 'l2', 'title' => 'DEMO-LOAN-002', 'customer' => 'c2',
                'branch' => 'CHN-MAIN', 'team' => 'CHN-ALPHA', 'owner' => 'arun',
                'category' => 'Used Vehicle Loan', 'stage' => 'Document Collected',
                'expected' => 420000, 'approved' => null, 'debited' => null,
                'vehicle_model' => 'Maruti Swift Dzire', 'vehicle_number' => 'TN01CD2002', 'vehicle_year' => 2021,
            ],
            [
                'key' => 'l3', 'title' => 'DEMO-LOAN-003', 'customer' => 'c3',
                'branch' => 'CHN-MAIN', 'team' => 'CHN-BETA', 'owner' => 'priya',
                'category' => 'New Vehicle Loan', 'stage' => 'Loan In Process',
                'expected' => 950000, 'approved' => null, 'debited' => null,
                'vehicle_model' => 'Kia Seltos', 'vehicle_number' => 'TN10EF3003', 'vehicle_year' => 2025,
            ],
            [
                'key' => 'l4', 'title' => 'DEMO-LOAN-004', 'customer' => 'c4',
                'branch' => 'CBE-WEST', 'team' => 'CBE-GAMMA', 'owner' => 'karthik',
                'category' => 'Heavy Vehicle Loan', 'stage' => 'Payment Hold',
                'expected' => 2400000, 'approved' => 2000000, 'debited' => 0,
                'vehicle_model' => 'Ashok Leyland 1616', 'vehicle_number' => 'TN37GH4004', 'vehicle_year' => 2023,
            ],
            [
                'key' => 'l5', 'title' => 'DEMO-LOAN-005', 'customer' => 'c5',
                'branch' => 'CHN-MAIN', 'team' => 'CHN-BETA', 'owner' => 'priya',
                'category' => '4-Wheeler Loan', 'stage' => 'Loan Approved',
                'expected' => 800000, 'approved' => 750000, 'debited' => 300000,
                'vehicle_model' => 'Tata Nexon', 'vehicle_number' => 'TN02IJ5005', 'vehicle_year' => 2024,
            ],
            [
                'key' => 'l6', 'title' => 'DEMO-LOAN-006', 'customer' => 'c6',
                'branch' => 'CBE-WEST', 'team' => 'CBE-GAMMA', 'owner' => 'karthik',
                'category' => 'Used Vehicle Loan', 'stage' => 'Loan Debited',
                'expected' => 500000, 'approved' => 480000, 'debited' => 480000,
                'vehicle_model' => 'Honda City', 'vehicle_number' => 'TN38KL6006', 'vehicle_year' => 2020,
            ],
        ];

        $leads = [];
        foreach ($leadSpecs as $spec) {
            $customer = $customers[$spec['customer']];
            $lead = Lead::firstOrCreate(
                ['lead_title' => $spec['title']],
                [
                    'customer_id'         => $customer->customer_id,
                    'branch_id'           => $branches[$spec['branch']]->id,
                    'team_id'             => $teams[$spec['team']]->id,
                    'customer_name'       => $customer->name,
                    'mobile'              => $customer->mobile,
                    'lead_stage_id'       => $stages[$spec['stage']]->lead_stage_id,
                    'lead_requirement_id' => $categories[$spec['category']]->lead_requirements_id,
                    'assigned_to'         => $users[$spec['owner']]->id,
                    'created_by'          => $users[$spec['owner']]->id,
                    'expected_amount'     => $spec['expected'],
                    'approved_amount'     => $spec['approved'],
                    'debited_amount'      => $spec['debited'],
                    'vehicle_model'       => $spec['vehicle_model'],
                    'vehicle_number'      => $spec['vehicle_number'],
                    'vehicle_year'        => $spec['vehicle_year'],
                    'status'              => 1,
                ]
            );
            $leads[$spec['key']] = $lead;
        }

        return $leads;
    }

    private function seedDocuments(array $leads, array $users): void
    {
        $allVehicleDocs = ['Aadhaar', 'PAN', 'Address Proof', 'Bank Statements', 'Vehicle Documents'];

        // Pending document leads (l1, l3)
        LeadDocument::firstOrCreate(
            ['lead_id' => $leads['l1']->lead_id, 'document_type' => 'Aadhaar'],
            ['file_name' => 'demo_aadhaar_l1.pdf', 'file_path' => '', 'uploaded_by' => $users['arun']->id]
        );
        foreach (['Aadhaar', 'PAN'] as $type) {
            LeadDocument::firstOrCreate(
                ['lead_id' => $leads['l3']->lead_id, 'document_type' => $type],
                ['file_name' => 'demo_' . strtolower($type) . '_l3.pdf', 'file_path' => '', 'uploaded_by' => $users['priya']->id]
            );
        }

        // Complete document leads (l2, l4, l5, l6)
        foreach (['l2' => 'arun', 'l4' => 'karthik', 'l5' => 'priya', 'l6' => 'karthik'] as $leadKey => $ownerKey) {
            foreach ($allVehicleDocs as $type) {
                LeadDocument::firstOrCreate(
                    ['lead_id' => $leads[$leadKey]->lead_id, 'document_type' => $type],
                    [
                        'file_name'   => 'demo_' . strtolower(str_replace(' ', '_', $type)) . '_' . $leadKey . '.pdf',
                        'file_path'   => '',
                        'uploaded_by' => $users[$ownerKey]->id,
                    ]
                );
            }
        }
    }

    private function seedFollowups(array $leads, array $users): void
    {
        $now = Carbon::now();

        $specs = [
            [
                'lead' => 'l1', 'user' => 'arun', 'status' => 'Pending',
                'date' => $now->copy()->setTime(15, 0, 0),
                'remarks' => 'DEMO-FU-TODAY: Customer asked to call back today afternoon for KYC.',
            ],
            [
                'lead' => 'l3', 'user' => 'priya', 'status' => 'Pending',
                'date' => $now->copy()->addDays(3)->setTime(11, 0, 0),
                'remarks' => 'DEMO-FU-UPCOMING: Follow up on bank statement submission.',
            ],
            [
                'lead' => 'l4', 'user' => 'karthik', 'status' => 'Pending',
                'date' => $now->copy()->subDays(2)->setTime(16, 0, 0),
                'remarks' => 'DEMO-FU-OVERDUE: Payment hold clarification with branch.',
            ],
            [
                'lead' => 'l2', 'user' => 'arun', 'status' => 'Completed',
                'date' => $now->copy()->subDay()->setTime(12, 0, 0),
                'remarks' => 'DEMO-FU-COMPLETED: All vehicle documents collected and verified.',
            ],
        ];

        foreach ($specs as $spec) {
            $lead = $leads[$spec['lead']];
            Followup::firstOrCreate(
                ['lead_id' => $lead->lead_id, 'remarks' => $spec['remarks']],
                [
                    'customer_id'        => $lead->customer_id,
                    'followup_type'      => 'Call',
                    'followup_status'    => $spec['status'],
                    'next_followup_date' => $spec['date'],
                    'forward_to'         => $users[$spec['user']]->id,
                    'created_by'         => $users[$spec['user']]->id,
                ]
            );
        }
    }

    private function seedCallLogs(array $leads, array $users): void
    {
        $today = Carbon::today();
        $callSpecs = [
            ['user' => 'arun',    'lead' => 'l1', 'status' => 'Answered',  'min' => 10],
            ['user' => 'arun',    'lead' => 'l1', 'status' => 'Completed', 'min' => 25],
            ['user' => 'arun',    'lead' => 'l2', 'status' => 'Answered',  'min' => 40],
            ['user' => 'arun',    'lead' => 'l2', 'status' => 'Missed',    'min' => 55],
            ['user' => 'priya',   'lead' => 'l3', 'status' => 'Answered',  'min' => 15],
            ['user' => 'priya',   'lead' => 'l5', 'status' => 'Completed', 'min' => 35],
            ['user' => 'karthik', 'lead' => 'l4', 'status' => 'Completed', 'min' => 20],
            ['user' => 'karthik', 'lead' => 'l6', 'status' => 'Missed',    'min' => 50],
        ];

        foreach ($callSpecs as $idx => $spec) {
            $lead = $leads[$spec['lead']];
            $startTime = $today->copy()->setTime(10, $spec['min'], 0);
            $phone = $lead->mobile ?: ('984010900' . $idx);

            CallLog::firstOrCreate(
                [
                    'user_id'         => $users[$spec['user']]->id,
                    'lead_id'         => $lead->lead_id,
                    'call_start_time' => $startTime,
                ],
                [
                    'customer_id' => $lead->customer_id,
                    'phone'       => $phone,
                    'call_status' => $spec['status'],
                ]
            );
        }
    }

    private function seedAttendanceAndLeaves(array $users): void
    {
        $today = Carbon::today()->toDateString();

        $attendanceSpecs = [
            ['user' => 'arun',    'in' => '09:15:00', 'out' => null, 'status' => 'Present'],
            ['user' => 'priya',   'in' => '09:50:00', 'out' => null, 'status' => 'Late'],
            ['user' => 'karthik', 'in' => '09:20:00', 'out' => null, 'status' => 'Present'],
        ];

        foreach ($attendanceSpecs as $spec) {
            Attendance::firstOrCreate(
                [
                    'user_id' => $users[$spec['user']]->id,
                    'date'    => $today,
                ],
                [
                    'check_in' => $spec['in'],
                    'check_out' => $spec['out'],
                    'status'   => $spec['status'],
                ]
            );
        }

        LeaveRequest::firstOrCreate(
            ['user_id' => $users['arun']->id, 'reason' => 'DEMO-LEAVE: Personal family function'],
            [
                'from_date'      => Carbon::today()->addDays(5)->toDateString(),
                'to_date'        => Carbon::today()->addDays(5)->toDateString(),
                'number_of_days' => 1,
                'leave_type'     => 'Casual Leave',
                'status'         => 'Pending',
                'approval_stage' => 'Pending TL',
            ]
        );

        LeaveRequest::firstOrCreate(
            ['user_id' => $users['karthik']->id, 'reason' => 'DEMO-LEAVE: Medical checkup'],
            [
                'from_date'      => Carbon::today()->subDays(4)->toDateString(),
                'to_date'        => Carbon::today()->subDays(4)->toDateString(),
                'number_of_days' => 1,
                'leave_type'     => 'Sick Leave',
                'status'         => 'Approved',
                'approval_stage' => 'Approved',
            ]
        );
    }
}
