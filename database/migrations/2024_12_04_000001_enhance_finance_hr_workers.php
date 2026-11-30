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
        // 1. Enhance users table for workers & temporary password policy
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }
        });

        // 2. Enhance deposits table for KES currency, M-Pesa, and reservation linkage
        Schema::table('deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('deposits', 'reservation_id')) {
                $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete()->after('user_id');
            }
            if (!Schema::hasColumn('deposits', 'payment_method')) {
                $table->string('payment_method')->default('mpesa')->after('amount');
            }
            if (!Schema::hasColumn('deposits', 'transaction_code')) {
                $table->string('transaction_code')->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('deposits', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });

        // 3. Create workers table for HR management
        if (!Schema::hasTable('workers')) {
            Schema::create('workers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('staff_id')->unique();
                $table->string('department'); // Maintenance, Housekeeping, Warden, Security, Administration
                $table->string('job_title'); // e.g. Electrician, Cleaner, Hostel Matron, Guard
                $table->string('assigned_block')->nullable(); // e.g. Block A, East Wing, All
                $table->string('status')->default('active'); // active, on_leave, inactive
                $table->date('hire_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 4. Enhance maintenance table to assign repair tasks to workers
        Schema::table('maintenance', function (Blueprint $table) {
            if (!Schema::hasColumn('maintenance', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete()->after('description');
            }
            if (!Schema::hasColumn('maintenance', 'resolution_notes')) {
                $table->text('resolution_notes')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn(['assigned_to', 'resolution_notes']);
        });

        Schema::dropIfExists('workers');

        Schema::table('deposits', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropColumn(['reservation_id', 'payment_method', 'transaction_code', 'notes']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_number', 'must_change_password']);
        });
    }
};
