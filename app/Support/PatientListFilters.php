<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Country / treatment plan / continue treatment filters of the admin, partner, staff and doctor patient lists.
 *
 * Continue treatment = the doctor asks for the rest of an order (same plan, no new invoice).
 * Treatment plan 2, 3 ... = a new plan (refinement 1, 2 ...), p_treatment_plans.phase.
 *
 * Expects the list query to use the aliases p (patients), tp (latest plan) and u (doctor).
 */
class PatientListFilters
{
    /** Name of the task saved by CasePhaseController::continue_new_plan. */
    const CONTINUE_TASK = 'Continue an old case';
    const MAX_PLAN = 10;
    const NO_COUNTRY = 'none';

    /** Statuses after which nothing of a continued order is left to send. */
    const DONE_STATUSES = ['Shipped', 'Treatment Plan Completed', 'Cancelled'];

    public static function apply($query, $request): void
    {
        self::applyCountry($query, trim((string) $request->get('ft_country')));
        self::applyPlan($query, (string) $request->get('ft_plan'));
        self::applyContinue($query, (string) $request->get('ft_continue'));
    }

    private static function applyCountry($query, string $country): void
    {
        if ($country === '' || $country === 'all') {
            return;
        }
        if ($country === self::NO_COUNTRY) {
            $query->whereRaw("TRIM(COALESCE(u.country, '')) = ''");
            return;
        }
        // Old accounts have free text ("Nederland", "EGYPT"), so match every spelling of the country.
        $spellings = self::doctorCountries()->filter(fn ($raw) => self::countryLabel($raw) === $country);
        $query->whereIn('u.country', $spellings->values()->all());
    }

    private static function applyPlan($query, string $plan): void
    {
        if ($plan === 'refinements') {
            $query->where('tp.phase', '>=', 2);
        } elseif (ctype_digit($plan) && (int) $plan > 0) {
            $query->where('tp.phase', (int) $plan);
        }
    }

    private static function applyContinue($query, string $continue): void
    {
        if ($continue === 'yes' || $continue === 'no') {
            // Fetched first: as a subquery without indexes, "never continued" takes minutes.
            $patients = DB::table('p_treatment_plans')->where('is_deleted', 0)
                ->where(fn ($q) => $q->where('is_continue', 1)->orWhereIn('id', self::continuedPlanIds()))
                ->distinct()->pluck('patient_id')->all();
            $continue === 'yes' ? $query->whereIn('p.id', $patients) : $query->whereNotIn('p.id', $patients);
        } elseif ($continue === 'open') {
            // Current plan only. Reopening a case resets the flag, so flag and task must both be there.
            $query->where('tp.is_continue', 1)
                ->whereIn('tp.id', self::continuedPlanIds())
                ->whereNotIn('tp.status', self::DONE_STATUSES);
        }
    }

    /**
     * Plans on which the doctor pressed "Continue Treatment". Every press saves this task, whatever
     * the doctor types in the comment. is_continue alone is not enough, reopening a case resets it.
     */
    private static function continuedPlanIds(): array
    {
        return DB::table('tasks')->where('task', self::CONTINUE_TASK)->distinct()->pluck('treatment_plan_id')->all();
    }

    /** Countries to offer: the ones doctors really have (for a partner: their own doctors). */
    public static function countryOptions(?int $partnerId = null): array
    {
        return self::doctorCountries($partnerId)->map(fn ($raw) => self::countryLabel($raw))->unique()->sort()->values()->all();
    }

    public static function countryLabel(?string $raw): string
    {
        return Countries::normalize($raw) ?? trim((string) $raw);
    }

    private static function doctorCountries(?int $partnerId = null)
    {
        return DB::table('users')->where('role', 'doctor')
            ->when($partnerId, fn ($q) => $q->where('registered_by', $partnerId))
            ->whereRaw("TRIM(COALESCE(country, '')) <> ''")
            ->distinct()->pluck('country');
    }

    /**
     * "Treatment Plan" cell per patient: current plan, and how often / what the doctor continued.
     * $patients: rows with id and phase. Returns [patient id => html].
     */
    public static function planBadges($patients): array
    {
        $plans = DB::table('p_treatment_plans')->where('is_deleted', 0)
            ->whereIn('patient_id', collect($patients)->pluck('id'))
            ->get(['id', 'patient_id', 'phase'])->keyBy('id');
        $tasks = DB::table('tasks')->where('task', self::CONTINUE_TASK)
            ->whereIn('treatment_plan_id', $plans->keys())
            ->orderBy('id')->get(['id', 'treatment_plan_id', 'created_at']);
        $comments = DB::table('comments')->whereIn('task_id', $tasks->pluck('id'))->where('from_role', 'doctor')
            ->orderByDesc('id')->pluck('comment', 'task_id'); // first comment of each task
        $tasks = $tasks->groupBy('treatment_plan_id');

        $continued = [];
        foreach ($plans->sortBy('phase') as $id => $plan) {
            if (!$tasks->has($id)) {
                continue;
            }
            $times = $tasks[$id]->count();
            $last = $tasks[$id]->last();
            $hint = 'Last requested ' . date('d.m.Y', strtotime($last->created_at));
            if (!empty($comments[$last->id])) {
                $hint .= ' - ' . trim(strip_tags($comments[$last->id]));
            }
            $continued[$plan->patient_id][] = '<span class="badge fw-semi-bold rounded-pill badge-soft-success" title="' . e($hint) . '">'
                . 'Plan ' . (int) $plan->phase . ' continued' . ($times > 1 ? ' ' . $times . 'x' : '') . '</span>';
        }

        $cells = [];
        foreach ($patients as $patient) {
            $phase = (int) $patient->phase;
            $label = $phase ? 'Plan ' . $phase . ($phase > 1 ? ' (Refinement ' . ($phase - 1) . ')' : '') : 'N/A';
            $cells[$patient->id] = implode('<br>', array_merge(
                ['<span class="badge fw-semi-bold rounded-pill ' . ($phase > 1 ? 'badge-soft-warning' : 'badge-soft-primary') . '">' . $label . '</span>'],
                $continued[$patient->id] ?? []
            ));
        }

        return $cells;
    }
}
