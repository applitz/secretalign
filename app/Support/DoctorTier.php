<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * A doctor's tier is either set by hand (users.auto_tier = 0) or follows
 * the number of cases approved in the last 12 months (users.auto_tier = 1).
 */
class DoctorTier
{
    // Tier id => cases per year needed
    private const MIN_CASES = [6 => 151, 5 => 101, 4 => 51, 3 => 21, 2 => 11, 1 => 1];

    public static function forCases(int $cases): int
    {
        foreach (self::MIN_CASES as $tier => $min) {
            if ($cases >= $min) {
                return $tier;
            }
        }

        return 1;
    }

    /**
     * New aligner cases approved in the last 12 months. Refinements are part of
     * their case, and planning-only cases are not on the price list.
     */
    public static function casesLastYear($doctorId): int
    {
        return DB::table('p_treatment_plans as tp')
            ->join('patients as p', 'p.id', '=', 'tp.patient_id')
            ->where('p.user_id', $doctorId)
            ->where('p.is_deleted', 0)
            ->where('tp.is_deleted', 0)
            ->where('tp.phase', 1)
            ->where('tp.treatment_type', 2)
            ->where('tp.status', '!=', 'Cancelled')
            ->where('tp.completed_at', '>=', now()->subYear())
            ->count();
    }

    /**
     * Automatic tier for the doctor's next case, so the 11th case is already Silver.
     */
    public static function automatic($doctorId): int
    {
        return self::forCases(self::casesLastYear($doctorId) + 1);
    }

    /**
     * Tier to price with right now.
     */
    public static function current($user): int
    {
        return $user->role == 'doctor' && $user->auto_tier ? self::automatic($user->id) : (int) $user->tier;
    }

    /**
     * Saves the choice from the user form: 'auto' or a tier id.
     */
    public static function save($doctorId, $choice): void
    {
        $auto = $choice === 'auto';
        DB::table('users')->where('id', $doctorId)->update([
            'auto_tier' => $auto,
            'tier' => $auto ? self::automatic($doctorId) : ($choice ?: 1),
        ]);
    }

    /**
     * Keeps users.tier, which the lists show, up to date for automatic doctors.
     */
    public static function refresh($doctorId = null): int
    {
        $changed = 0;
        $doctors = DB::table('users')->where('role', 'doctor')->where('auto_tier', 1)
            ->when($doctorId, fn ($query) => $query->where('id', $doctorId))
            ->get(['id', 'tier']);
        foreach ($doctors as $doctor) {
            $tier = self::automatic($doctor->id);
            if ($tier != $doctor->tier) {
                DB::table('users')->where('id', $doctor->id)->update(['tier' => $tier]);
                $changed++;
            }
        }

        return $changed;
    }
}
