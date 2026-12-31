<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_serials', function (Blueprint $table): void {
            $table->bigInteger('cost_cents')->default(0)->after('location');
            $table->text('notes')->nullable()->after('cost_cents');
        });

        Schema::create('product_serial_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_serial_id')->constrained('product_serials')->cascadeOnDelete();
            $table->uuid('user_id')->nullable();
            $table->uuid('service_order_id')->nullable();
            $table->string('type', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestampTz('occurred_at');
            $table->json('meta')->nullable();
            $table->timestampsTz();

            $table->index(['product_serial_id', 'occurred_at']);
            $table->index('user_id');
            $table->index('service_order_id');
            $table->index('type');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('product_serial_events', function (Blueprint $table): void {
                $table->foreign('service_order_id')->references('id')->on('service_orders')->nullOnDelete();
            });
        }

        $now = now();

        foreach (DB::table('product_serials')->orderBy('created_at')->get(['id', 'company_id', 'created_at']) as $serial) {
            DB::table('product_serial_events')->insert([
                'id' => (string) Str::uuid7(),
                'company_id' => $serial->company_id,
                'product_serial_id' => $serial->id,
                'user_id' => null,
                'service_order_id' => null,
                'type' => 'entry',
                'title' => 'Entrada',
                'description' => 'Unidade recebida e identificada no estoque.',
                'occurred_at' => $serial->created_at ?? $now,
                'meta' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('product_serial_events', function (Blueprint $table): void {
                $table->dropForeign(['service_order_id']);
            });
        }

        Schema::dropIfExists('product_serial_events');

        Schema::table('product_serials', function (Blueprint $table): void {
            $table->dropColumn(['cost_cents', 'notes']);
        });
    }
};
