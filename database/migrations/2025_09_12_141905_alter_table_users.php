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
        Schema::table('users', function (Blueprint $table) {
            // name (jika belum ada di template projekmu)
            if (!Schema::hasColumn('users', 'name')) {
                $table->string('name', 100)->after('id');
            }

            // username unique (login pakai NIK atau "admin")
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 50)->unique()->after('name');
            }

            // jadikan email nullable (opsional)
            if (Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->change();
                // pastikan unique index tetap/atau lepaskan jika perlu
            }

            // relasi ke employees (nullable utk admin)
            if (!Schema::hasColumn('users', 'employee_id')) {
                $table->foreignId('employee_id')->nullable()->after('password')
                    ->constrained('employees')->nullOnDelete();
            }

            // is_active
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('employee_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_active')) {
                $table->dropColumn('is_active');
            }
            if (Schema::hasColumn('users', 'employee_id')) {
                $table->dropConstrainedForeignId('employee_id');
            }
            if (Schema::hasColumn('users', 'username')) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            }
            // name dibiarkan; kalau ingin mengembalikan, uncomment:
            // if (Schema::hasColumn('users','name')) $table->dropColumn('name');
        });
    }
};
