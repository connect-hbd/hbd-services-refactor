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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            // Address Type
            $table->string('type'); // current / permanent

            // Address
            $table->text('address')->nullable();

            // Bangladesh Location (JSON IDs)
            $table->string('division_id', 20)->nullable();
            $table->string('district_id', 20)->nullable();
            $table->string('upazila_id', 30)->nullable();

            $table->string('post_code', 20)->nullable();

            $table->timestamps();

            // One current + one permanent address per student
            $table->unique(['student_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
