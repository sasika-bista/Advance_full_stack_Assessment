
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_occurrences', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')
                ->constrained()
                ->cascadeOnDelete();

            // Identifies the original occurrence in the recurring series
            $table->dateTime('original_start_at');

            // Optional changes to this occurrence
            $table->dateTime('override_start_at')->nullable();
            $table->dateTime('override_end_at')->nullable();

            $table->string('override_title', 255)->nullable();
            $table->text('override_description')->nullable();

            $table->foreignId('override_user_location_id')
                ->nullable()
                ->constrained('user_locations')
                ->nullOnDelete();

            // Marks this occurrence as cancelled
            $table->boolean('is_cancelled')->default(false);

            $table->timestamps();

            // Only one exception per original occurrence
            $table->unique(['event_id', 'original_start_at']);

            $table->index(['event_id', 'is_cancelled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_occurrences');
    }
};
