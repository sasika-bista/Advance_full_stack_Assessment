
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();

            // Every reminder belongs to a task
            $table->foreignId('task_id')
                ->constrained()
                ->cascadeOnDelete();

            // Reminder type
            $table->enum('type', [
                'time',
                'location',
            ]);

            // Time reminder settings
            $table->enum('trigger_mode', [
                'exact',
                'relative',
            ])->nullable();

            $table->dateTime('trigger_at')->nullable();

            // Positive number representing minutes before task due date
            $table->unsignedInteger('offset_minutes')->nullable();

            // Location reminder settings
            $table->foreignId('user_location_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Reminder activation
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['task_id', 'type']);
            $table->index(['is_active', 'trigger_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
