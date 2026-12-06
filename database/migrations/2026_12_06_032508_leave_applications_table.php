
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();

            // Employee & Leave Type
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            $table->foreignId('leave_type_id')
                ->constrained('leave_types')
                ->restrictOnDelete();

            // Leave Period
            $table->date('start_date');
            $table->date('end_date');

            $table->decimal('total_days', 5, 2);

            // Half Day
            $table->boolean('is_half_day')->default(false);

            $table->enum('half_day_type', [
                'first_half',
                'second_half',
            ])->nullable();

            // Application Details
            $table->text('reason');
            $table->string('attachment')->nullable();

            // Application Status
            $table->string('status', 20)->default('pending')
                ->comment('pending, approved, rejected, cancelled');

            $table->timestamp('applied_at')->useCurrent();

            // Review Details
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comments')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['employee_id', 'status']);
            $table->index(['employee_id', 'start_date', 'end_date']);
            $table->index(['status', 'applied_at']);
            $table->index('leave_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_applications');
    }
};
