<?php

namespace Tests\Unit;

use App\Support\TreatmentDuration;
use PHPUnit\Framework\TestCase;

class TreatmentDurationTest extends TestCase
{
    /**
     * @dataProvider cases
     */
    public function test_end_date($package, $firstPlanSteps, $totalSteps, $expected)
    {
        $this->assertSame($expected, TreatmentDuration::calculate('2026-01-01 15:30:00', $package, $firstPlanSteps, $totalSteps));
    }

    public function cases()
    {
        return [
            'select 20' => ['AL-SECRET-SELECT', 20, 20, '2027-01-08'],
            'select 20 with a refinement of 10' => ['AL-SECRET-SELECT', 20, 30, '2027-05-25'],
            'select 10' => ['AL-SECRET-SELECT', 10, 10, '2026-08-21'],
            'select 30 gets 6 months' => ['AL-SECRET-SELECT', 21, 21, '2027-04-22'],
            'confidence' => ['AL-SECRET-CONFIDENCE', 40, 40, '2029-01-01'],
            'confidence refinement adds nothing' => ['AL-SECRET-CONFIDENCE', 40, 90, '2029-01-01'],
        ];
    }
}
