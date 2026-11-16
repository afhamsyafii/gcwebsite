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
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->string('product_name');
            $table->string('product_type')->nullable();
            $table->string('product_group'); // senang product / general product

            $table->text('product_desc')->nullable();
            $table->string('product_url')->nullable();

            $table->string('file_path')->nullable(); // product logo

            $table->boolean('status')->default(true); // is_active

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
