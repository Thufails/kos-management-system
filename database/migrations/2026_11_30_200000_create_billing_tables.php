<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')
                ->constrained('tenants')
                ->restrictOnDelete();
            $t->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $t->string('room_number');
            $t->string('room_type');
            $t->char('period', 7)->index();
            $t->unsignedBigInteger('amount');
            $t->date('due_date')->index();
            $t->timestamps();
            $t->unique(['tenant_id', 'period']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->uuid('request_id')->unique();
            $t->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $t->bigInteger('amount');
            $t->date('paid_at')->index();
            $t->string('method', 80);
            $t->string('note', 500)->nullable();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('reversed_payment_id')
                ->nullable()
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
