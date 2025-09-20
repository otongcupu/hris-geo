<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function hasIndex(string $table, string $index): bool
    {
        $row = DB::selectOne("
            SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND INDEX_NAME = ?
            LIMIT 1
        ", [$table, $index]);
        return (bool)$row;
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1) Bersihkan index lama yang tidak kita pakai
        //    - Pertahankan 'bt_emp_date_idx' sebagai index komposit kanonik
        if ($this->hasIndex('business_trips', 'business_trips_employee_id_start_date_index')) {
            DB::statement("ALTER TABLE business_trips DROP INDEX business_trips_employee_id_start_date_index");
        }

        // Index yang tersisa dari bekas FK (sebenarnya bukan FK lagi)
        if ($this->hasIndex('business_trips', 'business_trips_bt_master_id_foreign')) {
            DB::statement("ALTER TABLE business_trips DROP INDEX business_trips_bt_master_id_foreign");
        }
        if ($this->hasIndex('business_trips', 'business_trips_city_id_foreign')) {
            DB::statement("ALTER TABLE business_trips DROP INDEX business_trips_city_id_foreign");
        }

        // Pastikan index komposit ada (kalau sudah ada, langkah ini dilewati)
        if (!$this->hasIndex('business_trips', 'bt_emp_date_idx')) {
            Schema::table('business_trips', function (Blueprint $t) {
                $t->index(['employee_id', 'start_date', 'end_date'], 'bt_emp_date_idx');
            });
        }

        // 2) Drop kolom lama jika masih ada
        Schema::table('business_trips', function (Blueprint $t) {
            if (Schema::hasColumn('business_trips', 'bt_master_id')) {
                $t->dropColumn('bt_master_id');
            }
            if (Schema::hasColumn('business_trips', 'city_id')) {
                $t->dropColumn('city_id');
            }
            if (Schema::hasColumn('business_trips', 'total_allowance')) {
                $t->dropColumn('total_allowance');
            }
        });

        // 3) Tambahkan kolom baru sesuai skema target (buat hanya jika belum ada)
        Schema::table('business_trips', function (Blueprint $t) {
            if (!Schema::hasColumn('business_trips', 'rate_id')) {
                $t->unsignedBigInteger('rate_id')->nullable()->after('employee_id');
            }
            if (!Schema::hasColumn('business_trips', 'destination')) {
                $t->string('destination', 120)->nullable()->after('end_date');
            }
            if (!Schema::hasColumn('business_trips', 'hotel_nights')) {
                $t->unsignedSmallInteger('hotel_nights')->default(0)->after('use_office_vehicle');
            }
            if (!Schema::hasColumn('business_trips', 'hotel_amount')) {
                $t->decimal('hotel_amount', 14, 2)->default(0)->after('hotel_nights');
            }
            if (!Schema::hasColumn('business_trips', 'days')) {
                $t->unsignedSmallInteger('days')->default(0)->after('hotel_amount');
            }
            if (!Schema::hasColumn('business_trips', 'amount_pocket')) {
                $t->decimal('amount_pocket', 14, 2)->default(0)->after('days');
            }
            if (!Schema::hasColumn('business_trips', 'amount_meal')) {
                $t->decimal('amount_meal', 14, 2)->default(0)->after('amount_pocket');
            }
            if (!Schema::hasColumn('business_trips', 'amount_transport')) {
                $t->decimal('amount_transport', 14, 2)->default(0)->after('amount_meal');
            }
            if (!Schema::hasColumn('business_trips', 'amount_hotel')) {
                $t->decimal('amount_hotel', 14, 2)->default(0)->after('amount_transport');
            }
            if (!Schema::hasColumn('business_trips', 'amount_total')) {
                $t->decimal('amount_total', 14, 2)->default(0)->after('amount_hotel');
            }
            if (!Schema::hasColumn('business_trips', 'approver_id')) {
                $t->unsignedBigInteger('approver_id')->nullable()->after('amount_total');
            }
            if (!Schema::hasColumn('business_trips', 'approved_at')) {
                $t->timestamp('approved_at')->nullable()->after('approver_id');
            }
            if (!Schema::hasColumn('business_trips', 'attachment_path')) {
                $t->string('attachment_path')->nullable()->after('approved_at');
            }
            if (!Schema::hasColumn('business_trips', 'created_by')) {
                $t->unsignedBigInteger('created_by')->nullable()->after('attachment_path');
            }
        });

        // 4) Modifikasi tipe kolom tertentu (pakai ALTER raw agar idempotent)
        try {
            DB::statement("ALTER TABLE business_trips MODIFY purpose VARCHAR(200) NULL");
        } catch (\Throwable $e) {
        }
        try {
            DB::statement("ALTER TABLE business_trips MODIFY status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
        } catch (\Throwable $e) {
        }

        // 5) Backfill minimal created_by supaya bisa dibuat NOT NULL
        $defaultUserId = DB::table('users')->orderBy('id')->value('id');
        if ($defaultUserId) {
            DB::table('business_trips')->whereNull('created_by')->update(['created_by' => $defaultUserId]);
        }

        // 6) Tambahkan FK baru (abaikan jika sudah ada)
        $fkExists = function (string $table, string $column): bool {
            $row = DB::selectOne("
        SELECT 1
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
          AND REFERENCED_TABLE_NAME IS NOT NULL
        LIMIT 1
    ", [$table, $column]);
            return (bool)$row;
        };
        $addFk = function (string $table, string $column, string $refTable, string $refColumn, string $constraintName, string $onDelete = 'RESTRICT') {
            if (! $GLOBALS['fkExists']($table, $column)) {
                // MySQL butuh index pada kolom FK; jika belum ada, buat index ringan
                $hasIdx = DB::selectOne("
            SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1
        ", [$table, $column]);
                if (! $hasIdx) {
                    DB::statement("ALTER TABLE {$table} ADD INDEX idx_{$column} ({$column})");
                }

                $onDeleteSql = match (strtoupper($onDelete)) {
                    'CASCADE'  => ' ON DELETE CASCADE',
                    'SET NULL' => ' ON DELETE SET NULL',
                    default    => '',
                };
                DB::statement(
                    "ALTER TABLE {$table}
             ADD CONSTRAINT {$constraintName}
             FOREIGN KEY (`{$column}`)
             REFERENCES `{$refTable}`(`{$refColumn}`)
             {$onDeleteSql}"
                );
            }
        };

        $GLOBALS['fkExists'] = $fkExists;

        // Tambahkan FK untuk masing-masing kolom
        $addFk('business_trips', 'employee_id', 'employees', 'id', 'bt_employee_fk', 'CASCADE');
        $addFk('business_trips', 'rate_id',     'business_trip_rates', 'id', 'bt_rate_fk');            // default RESTRICT
        $addFk('business_trips', 'approver_id', 'users', 'id', 'bt_approver_fk', 'SET NULL');
        $addFk('business_trips', 'created_by',  'users', 'id', 'bt_creator_fk',  'CASCADE');

        // 7) Jadikan kolom wajib
        try {
            DB::statement('ALTER TABLE business_trips MODIFY rate_id BIGINT UNSIGNED NOT NULL');
        } catch (\Throwable $e) {
        }
        try {
            DB::statement('ALTER TABLE business_trips MODIFY created_by BIGINT UNSIGNED NOT NULL');
        } catch (\Throwable $e) {
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ini guard migration; tidak perlu rollback penuh.
        // (Opsional) Drop index komposit jika ingin
        try {
            Schema::table('business_trips', fn(Blueprint $t) => $t->dropIndex('bt_emp_date_idx'));
        } catch (\Throwable $e) {
        }
    }
};
