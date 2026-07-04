<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The machine is a single aggregate that is always loaded and saved whole,
     * so it lives in a one-row snapshot: each JSON column maps one-to-one to a
     * VendingMachine::reconstitute() argument.
     */
    public function up(): void
    {
        Schema::create('vending_machine', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('products');
            $table->json('coin_inventory');
            $table->json('inserted_coins');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vending_machine');
    }
};
