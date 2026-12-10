
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("
            ALTER TABLE milestones
            ADD CONSTRAINT milestones_exactly_one_parent
            CHECK (
                (goal_id IS NOT NULL AND project_id IS NULL)
                OR
                (goal_id IS NULL AND project_id IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("
            ALTER TABLE milestones
            DROP CHECK milestones_exactly_one_parent
        ");
    }
};
