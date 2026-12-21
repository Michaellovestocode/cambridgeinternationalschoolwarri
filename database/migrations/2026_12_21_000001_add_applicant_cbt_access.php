<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'teacher', 'student', 'parent', 'blog_manager', 'non_teaching_staff', 'nurse', 'applicant') DEFAULT 'student'");

        Schema::table('admission_enquiries', function (Blueprint $table) {
            $table->foreignId('applicant_user_id')->nullable()->unique()->after('student_id')->constrained('users')->nullOnDelete();
            $table->foreignId('entrance_exam_id')->nullable()->after('applicant_user_id')->constrained('exams')->nullOnDelete();
            $table->timestamp('entrance_exam_scheduled_at')->nullable()->after('entrance_exam_id');
            $table->timestamp('applicant_access_issued_at')->nullable()->after('entrance_exam_scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('admission_enquiries', function (Blueprint $table) {
            $table->dropForeign(['applicant_user_id']);
            $table->dropForeign(['entrance_exam_id']);
            $table->dropColumn(['applicant_user_id', 'entrance_exam_id', 'entrance_exam_scheduled_at', 'applicant_access_issued_at']);
        });

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'teacher', 'student', 'parent', 'blog_manager', 'non_teaching_staff', 'nurse') DEFAULT 'student'");
    }
};
