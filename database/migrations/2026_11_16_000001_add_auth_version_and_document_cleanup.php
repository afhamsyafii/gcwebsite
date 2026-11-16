<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('auth_version', 64)->default(''));
        // Recalled pre-upgrade cookies must not silently establish a new binding.
        DB::table('users')->update(['remember_token' => null]);
        Schema::create('document_file_tasks', function (Blueprint $t) {
            $t->id();
            $t->string('path')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_file_tasks');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('auth_version'));
    }
};
