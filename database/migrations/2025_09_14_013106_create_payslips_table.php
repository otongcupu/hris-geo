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
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();

            // header info snapshot (agar slip historis tak berubah saat master update)
            $table->string('nik', 30);
            $table->string('employee_name', 120);
            $table->string('position', 80)->nullable();
            $table->string('work_location', 80)->nullable();
            $table->date('hire_date')->nullable();
            $table->string('payroll_bank', 60)->nullable();
            $table->string('payroll_account', 60)->nullable();
            $table->unsignedTinyInteger('work_days_default')->default(30);
            $table->unsignedTinyInteger('work_days_actual')->default(30); // 30 - pengurang

            // komponen manual melekat
            $table->decimal('basic_salary', 14, 2)->default(0);
            $table->decimal('allow_grade', 14, 2)->default(0);   // tunjangan_tetap1
            $table->decimal('allow_position', 14, 2)->default(0); // tunjangan_tetap2

            // komponen manual tidak melekat (per slip)
            $table->decimal('allow_operational', 14, 2)->default(0);
            $table->decimal('allow_kos', 14, 2)->default(0);
            $table->decimal('allow_bbm', 14, 2)->default(0);
            $table->decimal('allow_other', 14, 2)->default(0);
            $table->decimal('allow_facility', 14, 2)->default(0);
            $table->decimal('allow_rapelan', 14, 2)->default(0);

            // metrik kehadiran periode
            $table->unsignedSmallInteger('late_count')->default(0);     // DT + TCM + TCK - forgiven
            $table->unsignedSmallInteger('late_forgiven')->default(0);  // IDT terpakai (max 2)
            $table->unsignedSmallInteger('absent_days')->default(0);    // MK + CTD
            $table->unsignedSmallInteger('reducer_days')->default(0);   // MK+CTD+SD+CT+CK+DLK untuk pengurang hari kerja

            // lembur
            $table->decimal('ot_hours_effective', 8, 2)->default(0); // jam_efektif (x1.5/x2)
            $table->decimal('ot_amount', 14, 2)->default(0);

            // potongan bertingkat telat + potongan absen
            $table->decimal('penalty_late', 14, 2)->default(0);
            $table->decimal('deduction_absent', 14, 2)->default(0);

            // potongan lain manual & BPJS
            $table->decimal('deduction_loan', 14, 2)->default(0);
            $table->decimal('deduction_bpjs_kes', 14, 2)->default(0);
            $table->decimal('deduction_bpjs_tk', 14, 2)->default(0);
            $table->decimal('deduction_kigb', 14, 2)->default(0);

            // total
            $table->decimal('gross_income', 14, 2)->default(0);
            $table->decimal('total_deduction', 14, 2)->default(0);
            $table->decimal('net_income', 14, 2)->default(0);
            $table->timestamps();
            $table->unique(['period_id', 'employee_id']);
            $table->index(['period_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};
