
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('title', 255);
            $table->text('description')->nullable();

            // Selected weekdays, e.g. ["monday", "wednesday", "friday"]
            $table->json('frequency_days');

            $table->date('start_date');
            $table->date('end_date')->nullable();

            $table->enum('status', [
                'active',
                'archived',
            ])->default('active');

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habits');
    }
};
