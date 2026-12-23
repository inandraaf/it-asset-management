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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_type')->nullable(); // polymorphic: App\Models\User
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event'); // created, updated, deleted, restored, assigned, returned, etc.
            $table->string('auditable_type'); // polymorphic: App\Models\App, App\Models\Component, etc.
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable(); // data sebelum perubahan
            $table->json('new_values')->nullable(); // data setelah perubahan
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            // Index untuk query cepat
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id']);
            $table->index(['event']);
            $table->index('created_at');

            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
