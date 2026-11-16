<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_pricing', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();

            $table->string('pricing_name'); // Basic, Pro, Enterprise
            $table->decimal('price', 10, 2)->default(0);

            $table->enum('pricing_duration', ['month', 'year']);

            $table->text('pricing_details')->nullable();

            $table->boolean('status')->default(true); // is_active
            $table->boolean('is_popular')->default(false);

            $table->timestamps();

            $table->index(['product_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_pricings');
    }
};
