<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'kos_name')
            ->where('value', 'Kos Management System')
            ->update(['value' => 'Kos Griya Adem']);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'kos_name')
            ->where('value', 'Kos Griya Adem')
            ->update(['value' => 'Kos Management System']);
    }
};
