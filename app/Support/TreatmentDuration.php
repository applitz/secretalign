<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Treatment time always counts from the patient's first shipment.
 *
 * Confidence: 3 years, refinements do not extend it.
 * Smart Select: 2 weeks per aligner (first plan and refinements), plus once
 * 3 months (Select 10 and 20) or 6 months (Select 30 and infinite).
 */
class TreatmentDuration
{
    /**
     * Pure rule. $firstPlanSteps decides the package, $totalSteps the aligners to wear.
     */
    public static function calculate(string $firstShippedAt, string $package, int $firstPlanSteps, int $totalSteps): string
    {
        $start = date('Y-m-d', strtotime($firstShippedAt));
        if ($package == 'AL-SECRET-CONFIDENCE') {
            return date('Y-m-d', strtotime($start . ' +3 years'));
        }
        $months = $firstPlanSteps > 0 && $firstPlanSteps <= 20 ? 3 : 6;
        $scheduledEnd = date('Y-m-d', strtotime($start . ' +' . ($totalSteps * 2) . ' weeks'));

        return date('Y-m-d', strtotime($scheduledEnd . ' +' . $months . ' months'));
    }

    /**
     * End date once this plan is shipped. $shippedAt is only used if nothing was shipped before.
     */
    public static function endDate($treatmentPlanId, string $shippedAt): string
    {
        $plan = DB::table('p_treatment_plans')->where('id', $treatmentPlanId)->first();
        $patient = DB::table('patients')->where('id', $plan->patient_id)->first();

        $plans = DB::table('p_treatment_plans')
            ->where('patient_id', $plan->patient_id)
            ->where('phase', '<=', $plan->phase)
            ->where('is_deleted', 0)
            ->where(function ($query) use ($plan) {
                $query->where('id', $plan->id)->orWhere('status', '!=', 'Cancelled');
            })
            ->orderBy('phase')
            ->get(['phase', 'aligner_steps']);

        return self::calculate(
            $patient->first_shipped_at ?? $shippedAt,
            $patient->pricing_package,
            (int) optional($plans->first())->aligner_steps,
            (int) $plans->sum('aligner_steps')
        );
    }

    /**
     * Call when a plan is shipped: remembers the first shipment and returns the end date.
     */
    public static function recordShipment($treatmentPlanId, string $shippedAt): string
    {
        $patientId = DB::table('p_treatment_plans')->where('id', $treatmentPlanId)->value('patient_id');
        DB::table('patients')->where('id', $patientId)->whereNull('first_shipped_at')->update([
            'first_shipped_at' => date('Y-m-d H:i:s', strtotime($shippedAt)),
        ]);

        return self::endDate($treatmentPlanId, $shippedAt);
    }

    /**
     * The patient's current end date, or null if nothing was shipped yet.
     * While a refinement is in progress, the date of the last shipped plan stays valid.
     */
    public static function currentEndDate($patientId): ?string
    {
        $plans = DB::table('p_treatment_plans')
            ->where('patient_id', $patientId)
            ->orderByDesc('id')
            ->get(['id', 'status', 'expiry_date', 'shipping_date_time']);

        if (!$plans->contains('status', 'Shipped')) {
            return null;
        }
        foreach ($plans as $plan) {
            if ($plan->expiry_date) {
                return $plan->expiry_date;
            }
            if ($plan->status == 'Shipped' && $plan->shipping_date_time) {
                return self::endDate($plan->id, $plan->shipping_date_time);
            }
        }

        return null;
    }
}
