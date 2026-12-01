
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();

            /*
             * User & Student Relationships
             */
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('student_id')
                ->nullable()
                ->constrained('students')
                ->nullOnDelete();

            /*
             * Form Information
             */
            $table->string('form_type', 50);
            $table->string('source', 50)->default('website');

            /*
             * Employee / Assignment
             */
            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            /*
             * Event Information
             */
            $table->foreignId('event_id')
                ->nullable()
                ->constrained('events')
                ->nullOnDelete();

            /*
             * Appointment Information
             */
            $table->string('service')->nullable();
            $table->date('appointment_date')->nullable();
            $table->time('appointment_time')->nullable();
            $table->string('timezone')->nullable();

            /*
             * Additional Form Information
             */
            $table->text('message')->nullable();
            $table->text('notes')->nullable();

            // Keep a record of user consent
            $table->timestamp('consent_at')->nullable();

            // Additional fields for future form types
            $table->json('form_data')->nullable();

            /*
             * Management
             */
            $table->string('status', 30)->default('submitted');

            $table->softDeletes();
            $table->timestamps();

            $table->index('form_type');
            $table->index('source');
            $table->index('status');
            $table->index('employee_id');
            $table->index('event_id');
            $table->index('appointment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
