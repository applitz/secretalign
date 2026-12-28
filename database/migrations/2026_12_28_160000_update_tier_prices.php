<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COLUMNS = [
        'tier_name',
        'one_jaw_price_10', 'two_jaw_price_10',
        'one_jaw_price_20', 'two_jaw_price_20',
        'one_jaw_price_30', 'two_jaw_price_30',
        'one_jaw_price_infinite', 'two_jaw_price_infinite',
        'two_jaw_price_confidence',
    ];

    // European price list, excluding VAT
    private const NEW_PRICES = [
        1 => ['Standard', 760, 960, 1140, 1640, 1560, 1960, 1980, 2360, 3140],
        2 => ['Silver', 646, 816, 969, 1394, 1326, 1666, 1683, 2006, 2669],
        3 => ['Gold', 608, 768, 912, 1312, 1248, 1568, 1584, 1888, 2512],
        4 => ['Platinum', 532, 672, 798, 1148, 1092, 1372, 1386, 1652, 2198],
        5 => ['Sapphire', 456, 576, 684, 984, 936, 1176, 1188, 1416, 1884],
        6 => ['Sapphire Elite', 380, 480, 570, 820, 780, 980, 990, 1180, 1570],
    ];

    private const OLD_PRICES = [
        1 => ['None', 499, 730, 730, 1315, 1255, 1770, 1450, 1980, 2415],
        2 => ['Silver', 475, 659, 659, 1185, 1229, 1593, 1299, 1780, 2174],
        3 => ['Gold', 450, 620, 620, 1050, 1004, 1416, 1160, 1584, 1930],
        4 => ['Platinum', 425, 549, 549, 855, 879, 1150, 1015, 1287, 1690],
        5 => ['Sapphire', 399, 511, 511, 789, 815, 1062, 940, 1188, 1570],
        6 => ['Sapphire Elite', 375, 475, 475, 723, 750, 969, 870, 1089, 1450],
    ];

    public function up()
    {
        $this->setPrices(self::OLD_PRICES, self::NEW_PRICES);
    }

    public function down()
    {
        $this->setPrices(self::NEW_PRICES, self::OLD_PRICES);
    }

    private function setPrices(array $from, array $to)
    {
        DB::transaction(function () use ($from, $to) {
            foreach ($to as $id => $values) {
                // Stop if the ids belong to other tiers, so no doctor gets a wrong price
                $name = DB::table('tiers')->where('id', $id)->value('tier_name');
                if (!in_array($name, [$from[$id][0], $values[0]], true)) {
                    throw new RuntimeException("Tier {$id} is '{$name}', expected '{$from[$id][0]}'. No prices were changed.");
                }
                DB::table('tiers')->where('id', $id)->update(array_combine(self::COLUMNS, $values));
            }
        });
    }
};
