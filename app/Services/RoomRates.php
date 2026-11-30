<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class RoomRates
{
    /** Call within the same transaction as the audited room or settings change. */
    public static function change(int $roomId, int $newRate): void
    {
        $room = DB::table('rooms')
            ->where('id', $roomId)
            ->lockForUpdate()
            ->firstOrFail();
        if ((int) $room->rate === $newRate) {
            return;
        }
        DB::table('rooms')
            ->where('id', $roomId)
            ->update(['rate' => $newRate]);
        DB::table('room_rate_history')->insert([
            'room_id' => $roomId,
            'effective_date' => today()->toDateString(),
            'rate' => $newRate,
        ]);
    }
}
