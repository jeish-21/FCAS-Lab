<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add indexes to frequently queried/filtered columns.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('role', 'users_role_index');
            $table->index('status', 'users_status_index');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->index('student_id', 'appointments_student_id_index');
            $table->index('faculty_id', 'appointments_faculty_id_index');
            $table->index('appointment_date', 'appointments_appointment_date_index');
            $table->index('status', 'appointments_status_index');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->index('user_id', 'support_tickets_user_id_index');
            $table->index('status', 'support_tickets_status_index');
            $table->index('created_at', 'support_tickets_created_at_index');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index('user_id', 'announcements_user_id_index');
            $table->index('created_at', 'announcements_created_at_index');
        });

        Schema::table('faculty_schedules', function (Blueprint $table) {
            $table->index('faculty_id', 'faculty_schedules_faculty_id_index');
            $table->index('schedule_date', 'faculty_schedules_schedule_date_index');
            $table->index('day_of_week', 'faculty_schedules_day_of_week_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_index');
            $table->dropIndex('users_status_index');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_student_id_index');
            $table->dropIndex('appointments_faculty_id_index');
            $table->dropIndex('appointments_appointment_date_index');
            $table->dropIndex('appointments_status_index');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropIndex('support_tickets_user_id_index');
            $table->dropIndex('support_tickets_status_index');
            $table->dropIndex('support_tickets_created_at_index');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('announcements_user_id_index');
            $table->dropIndex('announcements_created_at_index');
        });

        Schema::table('faculty_schedules', function (Blueprint $table) {
            $table->dropIndex('faculty_schedules_faculty_id_index');
            $table->dropIndex('faculty_schedules_schedule_date_index');
            $table->dropIndex('faculty_schedules_day_of_week_index');
        });
    }
};