
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        Schema::table('reminders', function (Blueprint $table) {
            $table->dropForeign('reminders_user_location_id_foreign');

            $table->foreign('user_location_id')
                ->references('id')
                ->on('user_locations')
                ->cascadeOnDelete();
        });

        DB::statement("
            ALTER TABLE reminders
            ADD CONSTRAINT reminders_valid_type_configuration
            CHECK (
                (
                    type = 'time'
                    AND trigger_mode = 'exact'
                    AND trigger_at IS NOT NULL
                    AND offset_minutes IS NULL
                    AND user_location_id IS NULL
                )
                OR
                (
                    type = 'time'
                    AND trigger_mode = 'relative'
                    AND trigger_at IS NULL
                    AND offset_minutes IS NOT NULL
                    AND user_location_id IS NULL
                )
                OR
                (
                    type = 'location'
                    AND trigger_mode IS NULL
                    AND trigger_at IS NULL
                    AND offset_minutes IS NULL
                    AND user_location_id IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::statement("
            ALTER TABLE reminders
            DROP CHECK reminders_valid_type_configuration
        ");

        Schema::table('reminders', function (Blueprint $table) {
            $table->dropForeign('reminders_user_location_id_foreign');

            $table->foreign('user_location_id')
                ->references('id')
                ->on('user_locations')
                ->nullOnDelete();
        });
    }
};
