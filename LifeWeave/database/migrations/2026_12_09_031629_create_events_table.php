
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_location_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Event information
            $table->string('title', 255);
            $table->text('description')->nullable();

            // Event date and time
            $table->dateTime('start_at');
            $table->dateTime('end_at');

            // Recurrence settings
            $table->enum('recurrence_frequency', [
                'daily',
                'weekly',
                'monthly',
            ])->nullable();

            $table->unsignedInteger('recurrence_interval')
                ->default(1);

            $table->json('recurrence_days')->nullable();

            $table->date('recurrence_until')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'start_at']);
            $table->index(['user_id', 'recurrence_frequency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
