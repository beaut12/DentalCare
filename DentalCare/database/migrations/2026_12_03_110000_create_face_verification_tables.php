<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('user_faces')) {
            Schema::create('user_faces', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->longText('descriptor');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('user_verifications')) {
            Schema::create('user_verifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->string('id_type', 30);
                $table->string('id_number', 100);
                $table->string('full_name', 150);
                $table->date('birth_date')->nullable();
                $table->string('address', 255)->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('id_file', 255)->nullable();
                $table->longText('id_descriptor')->nullable();
                $table->decimal('match_distance', 8, 5)->nullable();
                $table->string('status', 30)->default('verified');
                $table->string('fail_reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_verifications');
        Schema::dropIfExists('user_faces');
    }
};
