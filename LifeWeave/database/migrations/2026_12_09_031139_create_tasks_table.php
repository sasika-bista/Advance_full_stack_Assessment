
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();

            // Task owner (required)
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Optional relationships
            $table->foreignId('category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('project_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('goal_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('milestone_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Task information
            $table->string('title', 255);
            $table->text('description')->nullable();

            // Scheduling
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();

            // Priority
            $table->enum('priority', [
                'low',
                'medium',
                'high',
                'urgent',
            ])->nullable();

            // Status
            $table->enum('status', [
                'pending',
                'in_progress',
                'completed',
                'cancelled',
            ])->default('pending');

            $table->timestamps();

            // Indexes
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'due_date']);
            $table->index(['user_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
