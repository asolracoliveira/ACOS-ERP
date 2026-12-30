<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acquirer_fee_card_brand', function (Blueprint $table): void {
            $table->foreignUuid('acquirer_fee_id')->constrained('acquirer_fees')->cascadeOnDelete();
            $table->foreignUuid('card_brand_id')->constrained('card_brands')->restrictOnDelete();
            $table->timestampsTz();

            $table->primary(['acquirer_fee_id', 'card_brand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acquirer_fee_card_brand');
    }
};
