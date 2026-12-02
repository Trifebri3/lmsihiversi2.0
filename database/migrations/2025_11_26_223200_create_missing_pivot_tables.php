<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('program_admin')) {
            Schema::create('program_admin', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['program_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('program_instructor')) {
            Schema::create('program_instructor', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['program_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('kelas_user')) {
            Schema::create('kelas_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_id')->constrained('kelas')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['kelas_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_user');
        Schema::dropIfExists('program_instructor');
        Schema::dropIfExists('program_admin');
    }
};
