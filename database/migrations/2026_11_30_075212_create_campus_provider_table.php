
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_provider', function (Blueprint $table) {
            $table->id();

            // Campus UUID
            $table->foreignUuid('campus_id')
                ->constrained('university_campuses')
                ->cascadeOnDelete();

            // Provider BIGINT
            $table->foreignId('provider_id')
                ->constrained('providers')
                ->cascadeOnDelete();

            $table->timestamps();

            // Prevent duplicate assignments
            $table->unique(['campus_id', 'provider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_provider');
    }
};
