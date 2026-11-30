<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Leave Requests for Workers
        if (!Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('worker_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('leave_type')->default('annual'); // annual, sick, compassionate, emergency, unpaid
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason')->nullable();
                $table->string('status')->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
            });
        }

        // 2. Enhance Maintenance Table with Scheduling & Priority
        Schema::table('maintenance', function (Blueprint $table) {
            if (!Schema::hasColumn('maintenance', 'priority')) {
                $table->string('priority')->default('medium'); // low, medium, high, urgent
            }
            if (!Schema::hasColumn('maintenance', 'scheduled_date')) {
                $table->dateTime('scheduled_date')->nullable();
            }
            if (!Schema::hasColumn('maintenance', 'due_date')) {
                $table->dateTime('due_date')->nullable();
            }
            if (!Schema::hasColumn('maintenance', 'assigned_by')) {
                $table->unsignedBigInteger('assigned_by')->nullable();
            }
        });

        // 3. Room Inventory & Check-In / Check-Out Checklist
        if (!Schema::hasTable('room_inventories')) {
            Schema::create('room_inventories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('reservation_id')->nullable()->index();
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->string('inspection_type')->default('check_in'); // check_in, check_out, routine
                $table->unsignedBigInteger('inspected_by')->nullable();
                $table->date('inspection_date');
                
                // Item conditions
                $table->string('mattress_condition')->default('good'); // good, fair, damaged, missing
                $table->string('bed_frame_condition')->default('good');
                $table->string('study_desk_condition')->default('good');
                $table->string('study_chair_condition')->default('good');
                $table->string('wardrobe_condition')->default('good');
                $table->boolean('keys_issued')->default(true);
                $table->string('curtains_condition')->default('good');
                $table->string('electrical_fixtures_condition')->default('good');
                
                $table->decimal('damage_fee', 10, 2)->default(0.00); // KES fee deducted from deposit if damages
                $table->boolean('student_signature_confirmed')->default(false);
                $table->string('status')->default('passed'); // passed, action_required, cleared
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        // 4. Security / Visitor Log Book
        if (!Schema::hasTable('visitor_logs')) {
            Schema::create('visitor_logs', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_name');
                $table->string('visitor_id_number')->nullable();
                $table->string('visitor_phone');
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->string('room_number')->nullable();
                $table->string('purpose')->default('Personal Visit');
                $table->dateTime('check_in_time');
                $table->dateTime('check_out_time')->nullable();
                $table->string('status')->default('in_building'); // in_building, checked_out
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->text('security_notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Curfew & Late Arrival Log
        if (!Schema::hasTable('curfew_logs')) {
            Schema::create('curfew_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->dateTime('entry_time');
                $table->string('curfew_limit')->default('22:00');
                $table->integer('minutes_late')->default(0);
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('disciplinary_action')->default('Warning'); // Warning, Fine, Dean Referral, Cleared
                $table->timestamps();
            });
        }

        // 6. Visit / Login Audit Logs for Super Admin
        if (!Schema::hasTable('login_logs')) {
            Schema::create('login_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('email');
                $table->string('role')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->dateTime('login_at');
                $table->string('status')->default('successful'); // successful, failed
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_logs');
        Schema::dropIfExists('curfew_logs');
        Schema::dropIfExists('visitor_logs');
        Schema::dropIfExists('room_inventories');
        Schema::dropIfExists('leave_requests');

        Schema::table('maintenance', function (Blueprint $table) {
            $table->dropColumn(['priority', 'scheduled_date', 'due_date', 'assigned_by']);
        });
    }
};
