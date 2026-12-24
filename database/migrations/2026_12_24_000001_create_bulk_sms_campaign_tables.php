<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_sms_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->timestamps();
        });

        Schema::create('bulk_sms_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('bulk_sms_campaigns')->cascadeOnDelete();
            $table->string('phone_number', 20);
            $table->string('status', 20)->default('queued');
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'phone_number']);
            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_sms_recipients');
        Schema::dropIfExists('bulk_sms_campaigns');
    }
};
