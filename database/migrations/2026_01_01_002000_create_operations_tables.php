<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
        });
        foreach (
            [
                'kos_name' => 'Kos Griya Adem',
                'address' => '',
                'contact' => '',
                'owner' => '',
                'due_day' => '10',
                'billing_day' => '1',
                'default_ac' => '1200000',
                'default_nonac' => '650000',
                'partial_payments' => '1',
                'payment_methods' => '["Tunai","Transfer","Lainnya"]',
            ]
            as $key => $value
        ) {
            DB::table('settings')->insert(compact('key', 'value'));
        }
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('description');
            $table->timestamp('created_at')->index();
        });
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('status');
            $table->timestamp('created_at');
        });
    }
    public function down(): void
    {
        foreach (['backup_logs', 'activity_logs', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
