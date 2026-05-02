<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRequest;
use App\Models\RequestStepInstance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Roles ─────────────────────────────────────────────────
        $adminRole    = Role::firstOrCreate(['name' => 'admin',    'guard_name' => 'api']);
        $employeeRole = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);
        $approverRole = Role::firstOrCreate(['name' => 'approver', 'guard_name' => 'api']);

        // ── Users ──────────────────────────────────────────────────
        $admin = User::firstOrCreate(['email' => 'ahmed@company.com'], [
            'name'     => 'Ahmed Hassan',
            'password' => Hash::make('password'),
            'status'   => 'active',
        ]);
        $admin->assignRole($adminRole);

        $employee = User::firstOrCreate(['email' => 'sara@company.com'], [
            'name'     => 'Sara Mostafa',
            'password' => Hash::make('password'),
            'status'   => 'active',
        ]);
        $employee->assignRole($employeeRole);

        $approver1 = User::firstOrCreate(['email' => 'mohamed@company.com'], [
            'name'     => 'Mohamed Ali',
            'password' => Hash::make('password'),
            'status'   => 'active',
        ]);
        $approver1->assignRole($approverRole);

        $approver2 = User::firstOrCreate(['email' => 'nour@company.com'], [
            'name'     => 'Nour Ibrahim',
            'password' => Hash::make('password'),
            'status'   => 'active',
        ]);
        $approver2->assignRole($approverRole);

        // ── Additional Roles for pipeline builder ──────────────────
        Role::firstOrCreate(['name' => 'manager',  'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'finance',  'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'ceo',      'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'hr',       'guard_name' => 'api']);

        // ── Workflows ──────────────────────────────────────────────
        $wf1 = Workflow::firstOrCreate(['name' => 'Purchase Request'], [
            'description' => 'Standard purchase approval flow with finance review',
            'status'      => 'active',
            'steps'       => [
                ['id' => 's1', 'name' => 'Manager Review',  'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 1, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 24],
                ['id' => 's2', 'name' => 'Finance Review',  'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 2, 'type' => 'parallel',   'approval_mode' => 'all', 'group' => 'g1', 'sla_hours' => 48],
                ['id' => 's3', 'name' => 'Legal Review',    'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 2, 'type' => 'parallel',   'approval_mode' => 'any', 'group' => 'g1', 'sla_hours' => 48],
                ['id' => 's4', 'name' => 'CEO Approval',    'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 3, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 72],
            ],
        ]);

        $wf2 = Workflow::firstOrCreate(['name' => 'Leave Request'], [
            'description' => 'Employee leave approval pipeline',
            'status'      => 'active',
            'steps'       => [
                ['id' => 's1', 'name' => 'HR Approval',      'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 1, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 24],
                ['id' => 's2', 'name' => 'Manager Approval', 'role' => 'approver', 'role_id' => $approverRole->id, 'order' => 2, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 24],
            ],
        ]);

        // ── Sample Request ─────────────────────────────────────────
        $req = WorkflowRequest::firstOrCreate(
            ['title' => 'Purchase 10 Laptops', 'employee_id' => $employee->id],
            [
                'workflow_id'  => $wf1->id,
                'payload'      => ['item' => 'Laptop Dell XPS 15', 'quantity' => 10, 'budget' => 85000],
                'status'       => 'in_progress',
                'current_step' => 2,
                'total_steps'  => 4,
            ]
        );

        if ($req->stepInstances()->count() === 0) {
            $approverIds = [$approver1->id, $approver2->id];
            $steps = [
                ['step_id' => 'si1', 'name' => 'Manager Review',  'status' => 'approved', 'order' => 1, 'group' => null,  'type' => 'sequential', 'approval_mode' => 'any'],
                ['step_id' => 'si2', 'name' => 'Finance Review',  'status' => 'pending',  'order' => 2, 'group' => 'g1',  'type' => 'parallel',   'approval_mode' => 'all'],
                ['step_id' => 'si3', 'name' => 'Legal Review',    'status' => 'pending',  'order' => 2, 'group' => 'g1',  'type' => 'parallel',   'approval_mode' => 'any'],
                ['step_id' => 'si4', 'name' => 'CEO Approval',    'status' => 'waiting',  'order' => 3, 'group' => null,  'type' => 'sequential', 'approval_mode' => 'any'],
            ];
            foreach ($steps as $s) {
                RequestStepInstance::create([
                    'request_id'       => $req->id,
                    'step_id'          => $s['step_id'],
                    'name'             => $s['name'],
                    'role'             => 'approver',
                    'snapshot_members' => $approverIds,
                    'type'             => $s['type'],
                    'approval_mode'    => $s['approval_mode'],
                    'group'            => $s['group'],
                    'order'            => $s['order'],
                    'sla_hours'        => 24,
                    'status'           => $s['status'],
                ]);
            }
        }

        $this->command->info('✅ Database seeded: roles, users, workflows, sample request.');
    }
}
