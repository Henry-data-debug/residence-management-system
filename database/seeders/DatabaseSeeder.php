<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Worker;
use App\Models\Apartment;
use App\Models\ApartmentPrices;
use App\Models\Deposit;
use App\Models\Reservation;
use App\Models\Maintenance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('Henry254@!');

        // 1. Super Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@dms.com'],
            [
                'name' => 'Super Admin',
                'password' => $defaultPassword,
                'role' => 'admin',
                'gender' => 'male',
                'phone_number' => '+254 700 000 001',
                'has_deposit' => true,
            ]
        );

        // 2. Finance Officer
        $finance = User::updateOrCreate(
            ['email' => 'finance@dms.com'],
            [
                'name' => 'Finance Officer',
                'password' => $defaultPassword,
                'role' => 'finance',
                'gender' => 'female',
                'phone_number' => '+254 700 000 002',
                'has_deposit' => true,
            ]
        );

        // 3. Human Resource Officer
        $hr = User::updateOrCreate(
            ['email' => 'hr@dms.com'],
            [
                'name' => 'HR Manager',
                'password' => $defaultPassword,
                'role' => 'hr',
                'gender' => 'female',
                'phone_number' => '+254 700 000 003',
                'has_deposit' => true,
            ]
        );

        // 4. Hostel Workers
        $workerUser = User::updateOrCreate(
            ['email' => 'worker@dms.com'],
            [
                'name' => 'Peter Kamau (Technician)',
                'password' => $defaultPassword,
                'role' => 'worker',
                'gender' => 'male',
                'phone_number' => '+254 712 345 678',
                'has_deposit' => false,
            ]
        );

        $workerProfile = Worker::updateOrCreate(
            ['user_id' => $workerUser->id],
            [
                'staff_id' => 'EMP-1001',
                'department' => 'Maintenance',
                'job_title' => 'Chief Electrician & Plumber',
                'assigned_block' => 'All Blocks',
                'status' => 'active',
                'hire_date' => now()->subMonths(6),
                'notes' => 'Certified in industrial electrical and domestic plumbing.',
            ]
        );

        // Second Worker (Housekeeping Supervisor - On Leave)
        $workerUser2 = User::updateOrCreate(
            ['email' => 'grace@dms.com'],
            [
                'name' => 'Grace Muthoni (Housekeeping)',
                'password' => $defaultPassword,
                'role' => 'worker',
                'gender' => 'female',
                'phone_number' => '+254 722 987 654',
                'has_deposit' => false,
            ]
        );

        $workerProfile2 = Worker::updateOrCreate(
            ['user_id' => $workerUser2->id],
            [
                'staff_id' => 'EMP-1002',
                'department' => 'Housekeeping',
                'job_title' => 'Hostel Custodian & Housekeeper',
                'assigned_block' => 'Block A & B',
                'status' => 'on_leave',
                'hire_date' => now()->subMonths(10),
                'notes' => 'Head of cleaning operations and linens inventory.',
            ]
        );

        // 5. Students
        $student1 = User::updateOrCreate(
            ['email' => 'student@dms.com'],
            [
                'name' => 'John Doe (Student)',
                'password' => $defaultPassword,
                'role' => 'student',
                'gender' => 'male',
                'phone_number' => '+254 722 111 222',
                'has_deposit' => true,
            ]
        );

        $student2 = User::updateOrCreate(
            ['email' => 'sarah@dms.com'],
            [
                'name' => 'Sarah Wanjiku (Student)',
                'password' => $defaultPassword,
                'role' => 'student',
                'gender' => 'female',
                'phone_number' => '+254 733 444 555',
                'has_deposit' => false,
            ]
        );

        // 6. Apartment Prices in Kenyan Shillings (KES)
        ApartmentPrices::updateOrCreate(
            ['apartment_type' => 'economy'],
            [
                'ug_semester_price' => '18000',
                'app_semester_price' => '16000',
                'winter_price' => '6000',
                'summer_price' => '8000',
            ]
        );

        ApartmentPrices::updateOrCreate(
            ['apartment_type' => 'standard'],
            [
                'ug_semester_price' => '25000',
                'app_semester_price' => '22000',
                'winter_price' => '8000',
                'summer_price' => '10000',
            ]
        );

        ApartmentPrices::updateOrCreate(
            ['apartment_type' => 'private'],
            [
                'ug_semester_price' => '38000',
                'app_semester_price' => '35000',
                'winter_price' => '12000',
                'summer_price' => '15000',
            ]
        );

        // 7. Create Apartments (automatically generates rooms)
        if (Apartment::count() === 0) {
            Apartment::create([
                'floor' => 1,
                'number' => 101,
                'gender' => 'male',
                'apartment_type' => 'standard',
            ]);

            Apartment::create([
                'floor' => 1,
                'number' => 102,
                'gender' => 'male',
                'apartment_type' => 'economy',
            ]);

            Apartment::create([
                'floor' => 2,
                'number' => 201,
                'gender' => 'female',
                'apartment_type' => 'private',
            ]);
        }

        // 8. Sample Approved Payment (Student 1)
        Deposit::updateOrCreate(
            ['user_id' => $student1->id],
            [
                'amount' => 25000.00,
                'currency' => 'KES',
                'payment_method' => 'mpesa',
                'transaction_code' => 'QKH782190B',
                'date' => now()->subDays(2)->toDateString(),
                'status' => 'approved',
                'notes' => 'Full semester standard room payment via M-Pesa',
                'created_at' => now(),
            ]
        );

        // 9. Sample Pending Payment (Student 2 - for Finance to test approving!)
        Deposit::updateOrCreate(
            ['user_id' => $student2->id],
            [
                'amount' => 18000.00,
                'currency' => 'KES',
                'payment_method' => 'mpesa',
                'transaction_code' => 'RLM948210C',
                'date' => now()->toDateString(),
                'status' => 'pending',
                'notes' => 'Economy room fee awaiting finance verification',
                'created_at' => now(),
            ]
        );

        // Seed some historic payments so revenue chart displays monthly trends
        $prevMonths = [
            ['months' => 4, 'approved' => 54000, 'pending' => 0],
            ['months' => 3, 'approved' => 78000, 'pending' => 18000],
            ['months' => 2, 'approved' => 125000, 'pending' => 25000],
            ['months' => 1, 'approved' => 95000, 'pending' => 36000],
        ];
        foreach ($prevMonths as $idx => $hist) {
            $date = now()->subMonths($hist['months']);
            Deposit::firstOrCreate(
                ['transaction_code' => 'HIST-APP-' . $idx],
                [
                    'user_id' => $student1->id,
                    'amount' => $hist['approved'],
                    'currency' => 'KES',
                    'payment_method' => 'mpesa',
                    'date' => $date->toDateString(),
                    'status' => 'approved',
                    'notes' => 'Historical semester fee collection',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]
            );
            if ($hist['pending'] > 0) {
                Deposit::firstOrCreate(
                    ['transaction_code' => 'HIST-PND-' . $idx],
                    [
                        'user_id' => $student2->id,
                        'amount' => $hist['pending'],
                        'currency' => 'KES',
                        'payment_method' => 'bank_transfer',
                        'date' => $date->toDateString(),
                        'status' => 'pending',
                        'notes' => 'Pending historical payment record',
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]
                );
            }
        }

        // 10. Sample Reservation for Student 1
        $room = \App\Models\Room::first();
        if ($room) {
            $res = Reservation::firstOrCreate(
                ['user_id' => $student1->id],
                [
                    'room_id' => $room->id,
                    'status' => 'completed',
                    'semester' => 'Fall',
                    'year' => date('Y'),
                ]
            );
            $room->update(['is_available' => false]);

            // Sample Maintenance Tickets
            Maintenance::updateOrCreate(
                ['description' => 'Bathroom faucet is leaking water under the sink in Apt 101.'],
                [
                    'reservation_id' => $res->id,
                    'type' => 'Plumbing',
                    'assigned_to' => $workerUser->id,
                    'status' => 'in_progress',
                    'resolution_notes' => 'Inspected washers, replacement valve fitting in progress.',
                ]
            );

            Maintenance::updateOrCreate(
                ['description' => 'Window latch is loose and bedroom door hinges need oiling.'],
                [
                    'reservation_id' => $res->id,
                    'type' => 'Carpentry',
                    'assigned_to' => null,
                    'status' => 'pending',
                    'resolution_notes' => null,
                ]
            );

            Maintenance::updateOrCreate(
                ['description' => 'Replaced burnt-out hallway LED tube light.'],
                [
                    'reservation_id' => $res->id,
                    'type' => 'Electrical',
                    'assigned_to' => $workerUser->id,
                    'status' => 'completed',
                    'resolution_notes' => 'Fitted new 18W Philips LED tube, tested and operational.',
                ]
            );

            // 11. Sample Room Inventory & Check-In Handover Checklist
            \App\Models\RoomInventory::updateOrCreate(
                ['room_id' => $room->id, 'inspection_type' => 'check_in'],
                [
                    'reservation_id' => $res->id,
                    'student_id' => $student1->id,
                    'inspected_by' => $admin->id,
                    'inspection_date' => now()->subDays(5),
                    'mattress_condition' => 'good',
                    'bed_frame_condition' => 'good',
                    'study_desk_condition' => 'good',
                    'study_chair_condition' => 'good',
                    'wardrobe_condition' => 'good',
                    'curtains_condition' => 'good',
                    'electrical_fixtures_condition' => 'good',
                    'keys_issued' => true,
                    'damage_fee' => 0.00,
                    'student_signature_confirmed' => true,
                    'status' => 'passed',
                    'remarks' => 'Handover complete. Room clean, keys issued to John Doe.',
                ]
            );
        }

        // 12. Staff Leave Requests
        // Grace is currently on approved annual leave
        \App\Models\LeaveRequest::updateOrCreate(
            ['reason' => 'Annual family vacation leave.'],
            [
                'worker_id' => $workerProfile2->id,
                'user_id' => $workerUser2->id,
                'leave_type' => 'annual',
                'start_date' => now()->subDays(2),
                'end_date' => now()->addDays(5),
                'status' => 'approved',
                'reviewed_by' => $hr->id,
                'review_notes' => 'Approved by HR Manager. Cleaning shifts reassigned.',
            ]
        );

        // Peter has a pending leave request awaiting HR review
        \App\Models\LeaveRequest::updateOrCreate(
            ['reason' => 'Attending certified electrical safety refresher workshop in Nairobi.'],
            [
                'worker_id' => $workerProfile->id,
                'user_id' => $workerUser->id,
                'leave_type' => 'annual',
                'start_date' => now()->addDays(7),
                'end_date' => now()->addDays(9),
                'status' => 'pending',
                'reviewed_by' => null,
                'review_notes' => null,
            ]
        );

        // 13. Security Visitor Log Book
        \App\Models\VisitorLog::updateOrCreate(
            ['visitor_name' => 'James Mwangi'],
            [
                'visitor_phone' => '+254 711 223 344',
                'visitor_id_number' => '32849102',
                'student_id' => $student1->id,
                'room_number' => '101',
                'purpose' => 'Parent / Guardian',
                'check_in_time' => now()->subMinutes(45),
                'check_out_time' => null,
                'status' => 'in_building',
                'recorded_by' => $admin->id,
                'security_notes' => 'Visitor badge #012 issued at main gate.',
            ]
        );

        \App\Models\VisitorLog::updateOrCreate(
            ['visitor_name' => 'Mercy Chebet'],
            [
                'visitor_phone' => '+254 722 556 677',
                'visitor_id_number' => '29810234',
                'student_id' => $student2->id,
                'room_number' => '201',
                'purpose' => 'Study Group',
                'check_in_time' => now()->subHours(4),
                'check_out_time' => now()->subHour(),
                'status' => 'checked_out',
                'recorded_by' => $admin->id,
                'security_notes' => 'Badge returned; left premises at 15:30.',
            ]
        );

        // 14. Curfew & Late Arrival Log
        \App\Models\CurfewLog::updateOrCreate(
            ['student_id' => $student1->id],
            [
                'entry_time' => now()->subDays(1)->setTime(22, 45),
                'curfew_limit' => '22:00',
                'minutes_late' => 45,
                'reason' => 'Delayed campus shuttle bus after late library revision.',
                'recorded_by' => $admin->id,
                'disciplinary_action' => 'Warning',
            ]
        );

        // 15. Visit & Login Audit Logs
        $browsers = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        ];

        \App\Models\LoginLog::updateOrCreate(
            ['email' => 'admin@dms.com', 'login_at' => now()->subMinutes(20)],
            [
                'user_id' => $admin->id,
                'role' => 'admin',
                'ip_address' => '127.0.0.1',
                'user_agent' => $browsers[0],
                'status' => 'successful',
            ]
        );

        \App\Models\LoginLog::updateOrCreate(
            ['email' => 'finance@dms.com', 'login_at' => now()->subHours(2)],
            [
                'user_id' => $finance->id,
                'role' => 'finance',
                'ip_address' => '192.168.1.15',
                'user_agent' => $browsers[0],
                'status' => 'successful',
            ]
        );

        \App\Models\LoginLog::updateOrCreate(
            ['email' => 'hacker@unknown.net', 'login_at' => now()->subHours(5)],
            [
                'user_id' => null,
                'role' => null,
                'ip_address' => '41.90.18.234',
                'user_agent' => 'Python-urllib/3.10',
                'status' => 'failed',
            ]
        );
    }
}
