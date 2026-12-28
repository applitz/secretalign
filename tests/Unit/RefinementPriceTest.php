<?php

namespace Tests\Unit;

use App\Http\Services\PriceCalculation;
use PHPUnit\Framework\TestCase;

class RefinementPriceTest extends TestCase
{
    /**
     * @dataProvider cases
     */
    public function test_smart_select_refinement_price($firstPlanSteps, $phase, $steps, $dual, $expected)
    {
        $this->assertSame($expected, PriceCalculation::refinementPrice($firstPlanSteps, $phase, $steps, $dual));
    }

    public function cases()
    {
        return [
            'select 10: first refinement is paid' => [10, 2, 10, true, 199],
            'select 20: first refinement is free' => [11, 2, 25, true, 0],
            'select 20 upper limit is free' => [20, 2, 5, false, 0],
            'select 30: first refinement is free' => [30, 2, 40, true, 0],
            'select infinite: first refinement is free' => [31, 2, 40, true, 0],
            'second refinement is paid' => [31, 3, 10, false, 149],
            'up to 10, dual' => [20, 3, 10, true, 199],
            'up to 20 starts at 11, single' => [20, 3, 11, false, 249],
            'up to 20, dual' => [20, 3, 20, true, 299],
            '21 or more, single' => [20, 3, 21, false, 349],
            '21 or more, dual' => [20, 4, 60, true, 399],
            'first plan without steps is not free' => [null, 2, 5, true, 199],
        ];
    }
}
