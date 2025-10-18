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
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('province', 100);
            $table->timestamps();

            $table->index(['name', 'province']);
        });

        Schema::create('work_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique(); // "Senin-Jumat", "Senin-Sabtu"
            $table->unsignedTinyInteger('work_days_mask'); // bitmask 7 hari
            $table->timestamps();
        });

        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique(); // "08-17", "08-16", "08-13"
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->integer('radius_meters')->default(100);
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 100);
            $table->enum('type', ['HB', 'OF']);
            $table->timestamps();
        });

        Schema::create('presence_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // MK, IN, SD, CT, CK, DLK, TCK, TCM, DT, IDT, PA, IPA, HB, OF
            $table->string('label', 100);
            $table->enum('badge_color', ['red', 'yellow', 'green', 'white']);
            $table->boolean('is_payable')->default(true);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 30)->unique();
            $table->string('full_name', 100);
            $table->date('dob');
            $table->enum('gender', ['M', 'F']);
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->string('position', 120)->nullable();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('default_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('work_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_shift_id')->constrained()->cascadeOnDelete();
            $table->date('hire_date');
            $table->date('fire_date')->nullable(); // <— tambahan sesuai permintaan
            $table->enum('employment_status', ['active', 'resign'])->default('active');
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['division_id', 'work_group_id', 'work_shift_id']);
        });

        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->enum('contract_type', ['PKWT', 'PKWTT', 'Intern', 'Other']);
            $table->date('start_date');
            $table->date('end_date')->nullable(); // PKWTT biasanya NULL
            $table->enum('status', ['active', 'ended', 'extended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        Schema::create('employee_location_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'location_id']);
        });

        Schema::create('presences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->dateTime('check_in_at')->nullable();
            $table->string('check_in_photo')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->foreignId('check_in_location_id')->nullable()->constrained('locations')->nullOnDelete();

            $table->dateTime('check_out_at')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->foreignId('check_out_location_id')->nullable()->constrained('locations')->nullOnDelete();

            $table->foreignId('status_code_id')->nullable()->constrained('presence_codes')->nullOnDelete();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
            $table->index(['date']);
            $table->index(['employee_id', 'status_code_id']);
        });

        Schema::create('presence_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presence_id')->constrained('presences')->cascadeOnDelete();
            $table->foreignId('from_code_id')->nullable()->constrained('presence_codes')->nullOnDelete();
            $table->foreignId('to_code_id')->constrained('presence_codes')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['presence_id', 'to_code_id']);
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // CT, CK, dst.
            $table->string('name', 100);
            $table->boolean('is_annual')->default(false);
            $table->boolean('need_h_minus_7')->default(false);
            $table->integer('quota_yearly')->nullable();
            $table->timestamps();
        });

        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days_count', 5, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'start_date']);
            $table->index(['status']);
        });

        Schema::create('attendance_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('from_code_id')->nullable()->constrained('presence_codes')->nullOnDelete();
            $table->foreignId('to_code_id')->constrained('presence_codes')->cascadeOnDelete(); // SD, CT, CTD, dll
            $table->text('reason')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('approved_at');
            $table->timestamps();

            $table->unique(['employee_id', 'date', 'to_code_id']);
        });

        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();

            // Rentang lembur — gunakan DATETIME agar aman untuk kasus melintasi tengah malam
            $table->dateTime('start_at');
            $table->dateTime('end_at');

            // Klasifikasi hari saat DISETUJUI (snapshot)
            // "normal" = hari kerja biasa; "holiday" = hari libur (minggu/hari non-workday wg) atau tanggal merah dari holidays
            $table->enum('day_type', ['normal', 'holiday'])->nullable();

            // Perkalian tarif (snapshot) sesuai aturan: normal=1.5, holiday=2.0
            $table->decimal('multiplier', 3, 2)->nullable(); // 1.50 / 2.00

            // Jam lembur hasil hitung (snapshot) — opsional untuk performa payroll
            $table->decimal('hours', 6, 2)->nullable();          // durasi murni jam
            $table->decimal('payable_hours', 6, 2)->nullable();  // hours * multiplier

            $table->string('reason', 255)->nullable();

            // Approval
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();

            $table->timestamps();

            // Index untuk query payroll per periode & status
            $table->index(['employee_id', 'start_at']);
            $table->index(['status', 'start_at']);

            // (Opsional) CHECK — MySQL 8+ (tidak fatal jika diabaikan)
            // $table->check('end_at > start_at');
        });

        Schema::create('business_trip_masters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique(); // grade/area paket
            $table->integer('daily_allowance');
            $table->integer('meal_allowance');
            $table->integer('transport_allowance');
            $table->integer('hotel_cap')->nullable();
            $table->timestamps();
        });

        Schema::create('business_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bt_master_id')->constrained('business_trip_masters')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 255);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('use_office_vehicle')->default(false);
            $table->integer('total_allowance')->default(0);
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'closed'])->default('submitted');
            $table->timestamps();

            $table->index(['employee_id', 'start_date', 'end_date']);
        });

        Schema::create('business_trip_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_trip_id')->constrained('business_trips')->cascadeOnDelete();
            $table->date('date');
            $table->integer('hotel_cost')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['business_trip_id', 'date']);
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->string('period_code', 7)->unique(); // YYYY-MM
            $table->date('start_date'); // 16 bulan-1
            $table->date('end_date');   // 15 bulan ini
            $table->date('pay_date');   // default 28
            $table->enum('status', ['open', 'processing', 'closed'])->default('open');
            $table->timestamps();
        });

        Schema::create('employee_compensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->integer('base_salary');
            $table->integer('allowance_fixed_1')->default(0);
            $table->integer('allowance_fixed_2')->default(0);
            $table->date('effective_start');
            $table->date('effective_end')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'effective_start']);
        });

        Schema::create('lateness_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->integer('used_count')->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'period_id']);
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->integer('gross_amount');
            $table->integer('total_deduction');
            $table->integer('net_amount');
            $table->json('json_breakdown')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->timestamps();

            $table->unique(['period_id', 'employee_id']);
        });

        Schema::create('payroll_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();

            // Jenis pendapatan — kita gunakan OVERTIME untuk lembur
            $table->enum('type', ['OVERTIME', 'ALLOWANCE', 'OTHER'])->default('OVERTIME');

            // Khusus overtime: qty = total jam lembur TERBAYAR (setara payable_hours)
            $table->decimal('qty', 8, 2)->default(0);

            // rate opsional — bisa diisi = (base+allow_fix1+allow_fix2)/173 untuk transparansi
            $table->decimal('rate', 18, 2)->nullable();

            // amount = qty * rate
            $table->decimal('amount', 18, 2);

            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['type']);
        });

        Schema::create('payroll_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->enum('type', ['MK', 'DT', 'TCK', 'TCM', 'PA', 'OTHER']);
            $table->integer('qty')->default(1);
            $table->integer('amount'); // total amount utk item ini
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('work_groups');
        Schema::dropIfExists('work_shifts');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('presence_codes');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('employee_contracts');
        Schema::dropIfExists('employee_location_overrides');
        Schema::dropIfExists('presences');
        Schema::dropIfExists('presence_status_logs');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('attendance_adjustments');
        Schema::dropIfExists('overtime_requests');
        Schema::dropIfExists('business_trip_masters');
        Schema::dropIfExists('business_trips');
        Schema::dropIfExists('business_trip_details');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('employee_compensations');
        Schema::dropIfExists('lateness_waivers');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_earnings');
        Schema::dropIfExists('payroll_deductions');
    }
};
