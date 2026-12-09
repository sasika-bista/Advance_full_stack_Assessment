
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('goal_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('title', 255);
            $table->text('description')->nullable();

            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();

            $table->enum('status', [
                'not_started',
                'in_progress',
                'completed',
                'on_hold',
                'cancelled',
            ])->default('not_started');

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
