<?php

namespace App\Jobs;

use App\Models\Presence;
use App\Models\PresenceCode;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class CloseAttendanceJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(private ?string $forDateIso = null)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $tz   = config('app.timezone', 'Asia/Jakarta');
        $base = $this->forDateIso ? Carbon::parse($this->forDateIso, $tz) : now($tz);
        $day  = $base->copy()->startOfDay();

        // TCK: sudah CI tapi belum CO
        Presence::whereDate('date', $day)
            ->whereNotNull('check_in_at')->whereNull('check_out_at')
            ->update(['status_code_id' => PresenceCode::where('code', 'TCK')->value('id')]);

        // MK: buat record MK untuk karyawan aktif yang sama sekali tidak absen
        $empIds = Employee::active()->pluck('id');
        $hasIds = Presence::whereDate('date', $day)->pluck('employee_id');
        foreach ($empIds->diff($hasIds) as $id) {
            Presence::create([
                'employee_id' => $id,
                'date' => $day,
                'status_code_id' => PresenceCode::where('code', 'MK')->value('id'),
            ]);
        }
    }
}
