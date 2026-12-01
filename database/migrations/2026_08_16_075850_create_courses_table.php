
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {

            $table->uuid('id')->primary();

            // Required university
            $table->foreignUuid('university_id')
                ->constrained('universities')
                ->cascadeOnDelete();

            // Optional category
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('course_categories')
                ->nullOnDelete();

            // Required course name
            $table->string('title');

            // Generated automatically by application
            $table->string('slug')->unique();

            // Optional basic information
            $table->string('code')->nullable()->unique();

            $table->string('degree_level', 50)->nullable();

            // Optional duration
            $table->unsignedInteger('duration_months')->nullable();

            // Optional tuition
            $table->decimal('tuition_fee', 12, 2)->nullable();

            $table->char('currency', 3)->nullable()->default('USD');

            $table->decimal('application_fee', 10, 2)
                ->nullable()
                ->default(0);

            // Scholarship
            $table->boolean('is_scholarship_available')->default(false);

            // English requirements
            $table->decimal('ielts_overall', 3, 1)->nullable();

            $table->unsignedInteger('toefl_overall')->nullable();

            $table->unsignedInteger('pte_overall')->nullable();

            $table->string('english_requirement_text', 255)->nullable();

            // Academic requirement
            $table->decimal('gpa_requirement', 4, 2)->nullable();

            // Course details
            $table->text('overview')->nullable();

            $table->json('entry_requirements')->nullable();

            $table->json('outcomes')->nullable();

            // Status
            $table->boolean('is_featured')->default(false);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index(['university_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index(['degree_level', 'is_active']);
            $table->index(['is_featured', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
