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
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();           // ex: BASIC, TJ_FUNGSIONAL, OVERTIME, POT_LATE, POT_ABSENT, BPJS_KES, BPJS_TK, CUSTOM_10 ...
            $table->string('name', 120);
            $table->enum('category', ['addition', 'reduction', 'custom']); // untuk layout kolom
            $table->boolean('default_show_on_slip')->default(true);
            $table->boolean('default_is_calculated')->default(false);    // true = dihitung otomatis
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payslip_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payslip_id')->constrained()->cascadeOnDelete();
            $t->foreignId('component_id')->constrained('payroll_components')->cascadeOnDelete();
            $t->decimal('amount', 14, 2)->default(0);
            $t->boolean('show_on_slip')->default(true);
            $t->boolean('is_calculated')->default(false);
            $t->timestamps();
            $t->unique(['payslip_id', 'component_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_components');
        Schema::dropIfExists('payslip_items');
    }
};
