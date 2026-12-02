<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_visit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('parent_name', 150);
            $table->string('phone', 50);
            $table->string('email')->nullable();
            $table->string('student_name')->nullable();
            $table->string('class_level', 100)->nullable();
            $table->date('preferred_date');
            $table->string('preferred_time', 5);
            $table->text('message')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->date('confirmed_date')->nullable();
            $table->string('confirmed_time', 5)->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['preferred_date', 'preferred_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_visit_requests');
    }
};