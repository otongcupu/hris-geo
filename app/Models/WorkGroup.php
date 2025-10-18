<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkGroup extends Model
{
    protected $fillable = ['name', 'work_days_mask'];

    // Helper konstan bit per hari (Mon=1..Sun=64)
    public const DAY_BITS = [
        'mon' => 1,
        'tue' => 2,
        'wed' => 4,
        'thu' => 8,
        'fri' => 16,
        'sat' => 32,
        'sun' => 64,
    ];

    /** Decode mask -> array bit yang aktif (mis. [1,2,4,8,16]) */
    public static function decodeDays(int $mask): array
    {
        $bits = array_values(self::DAY_BITS);
        return array_values(array_filter($bits, fn($b) => ($mask & $b) === $b));
    }

    /** Convenience: cek apakah hari tertentu aktif */
    public function hasDay(int $bit): bool
    {
        return (($this->work_days_mask ?? 0) & $bit) === $bit;
    }
}
