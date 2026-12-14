<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_clearances', function (Blueprint $table) {
            $table->decimal('school_fees_due', 12, 2)->default(0);
            $table->decimal('school_fees_discount', 12, 2)->default(0);
        });

        Schema::table('class_fee_schedules', function (Blueprint $table) {
            $table->decimal('school_fees_amount', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('class_fee_schedules', function (Blueprint $table) {
            $table->dropColumn('school_fees_amount');
        });

        Schema::table('fee_clearances', function (Blueprint $table) {
            $table->dropColumn(['school_fees_due', 'school_fees_discount']);
        });
    }
};
