<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dateTime('first_shipped_at')->nullable();
        });

        // Continuing a treatment overwrites shipping_date_time, so also use the
        // "View Tracking Nr." notifications, which are sent for every shipment.
        // expiry_date is only set on a real shipment.
        DB::statement("
            UPDATE patients p
            JOIN (
                SELECT patient_id, MIN(shipped_at) AS first_shipped_at FROM (
                    SELECT patient_id, shipping_date_time AS shipped_at
                    FROM p_treatment_plans
                    WHERE is_deleted = 0 AND shipping_date_time IS NOT NULL
                      AND (status = 'Shipped' OR expiry_date IS NOT NULL)
                    UNION ALL
                    SELECT tp.patient_id, n.created_at
                    FROM notifications n
                    JOIN p_treatment_plans tp ON tp.id = n.treatment_plan_id
                    WHERE tp.is_deleted = 0 AND tp.status != 'Cancelled'
                      AND n.body LIKE 'View Tracking Nr%'
                ) shipments GROUP BY patient_id
            ) s ON s.patient_id = p.id
            SET p.first_shipped_at = s.first_shipped_at
        ");
    }

    public function down()
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('first_shipped_at');
        });
    }
};
