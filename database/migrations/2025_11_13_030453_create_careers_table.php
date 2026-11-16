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
        Schema::create('careers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('career_title');
            $table->string('slug')->unique();
            $table->longtext('career_description')->nullable();
            $table->string('work_type')->nullable(); // e.g. Remote, On-site, Hybrid
            $table->string('employment_type')->nullable(); // e.g. Full-time, Part-time, Contract
            $table->enum('status', ['open','closed'])->default('open');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careers');
    }
};
