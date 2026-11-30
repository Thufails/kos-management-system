<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class AccountAudit
{
    public static function write(?int $actor, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $actor,
            'description' => $description,
            'created_at' => now(),
        ]);
    }

    public static function revokeSessions(
        int $userId,
        ?string $except = null,
    ): void {
        $sessions = DB::table('sessions')->where('user_id', $userId);
        if ($except !== null) {
            $sessions->where('id', '!=', $except);
        }
        $sessions->delete();
    }
}
