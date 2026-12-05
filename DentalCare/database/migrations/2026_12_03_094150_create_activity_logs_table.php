<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id')->nullable();
                $table->string('user_name', 120);
                $table->string('user_role', 40);
                $table->string('action', 20);
                $table->string('entity', 80);
                $table->unsignedInteger('affected_rows')->default(0);
                $table->string('status', 20)->default('Success');
                $table->string('message', 240)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index('created_at', 'idx_activity_created');
                $table->index('user_id', 'idx_activity_user');
            });
        }
    }

    public function down(): void
    {
        // Keep audit history intact when rolling back application migrations.
    }
};
