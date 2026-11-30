<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('type', 12);
            $table->unsignedInteger('rate');
            $table->string('status', 24)->default('Kosong');
            $table->text('notes')->nullable();
        });
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('gender', 20)->nullable();
            $table->string('origin')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->text('notes')->nullable();
        });
        Schema::create('room_occupancies', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('room_id')
                ->constrained('rooms')
                ->restrictOnDelete();
            $table
                ->foreignId('tenant_id')
                ->constrained('tenants')
                ->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->index(['room_id', 'start_date']);
            $table->index(['tenant_id', 'start_date']);
        });
        // Generated nullable keys preserve the partial-unique-index rule on MySQL:
        // only active records have a non-null key, and MySQL allows multiple NULLs.
        Schema::table('room_occupancies', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('active_room_id')
                ->nullable()
                ->storedAs(
                    'CASE WHEN end_date IS NULL THEN room_id ELSE NULL END',
                );
            $table
                ->unsignedBigInteger('active_tenant_id')
                ->nullable()
                ->storedAs(
                    'CASE WHEN end_date IS NULL THEN tenant_id ELSE NULL END',
                );
            $table->unique('active_room_id', 'occupancy_active_room');
            $table->unique('active_tenant_id', 'occupancy_active_tenant');
        });
        Schema::create('room_rate_history', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('room_id')
                ->constrained('rooms')
                ->restrictOnDelete();
            $table->date('effective_date');
            $table->unsignedInteger('rate');
            $table->index(['room_id', 'effective_date']);
        });
        for ($i = 1; $i <= 22; $i++) {
            $rate = $i <= 2 ? 1200000 : 650000;
            $id = DB::table('rooms')->insertGetId([
                'number' => str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'type' => $i <= 2 ? 'AC' : 'Non-AC',
                'rate' => $rate,
                'status' => 'Kosong',
            ]);
            DB::table('room_rate_history')->insert([
                'room_id' => $id,
                'effective_date' => '1970-01-01',
                'rate' => $rate,
            ]);
        }
    }
    public function down(): void
    {
        foreach (
            ['room_rate_history', 'room_occupancies', 'tenants', 'rooms']
            as $name
        ) {
            Schema::dropIfExists($name);
        }
    }
};
