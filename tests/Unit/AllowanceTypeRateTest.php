<?php

namespace Tests\Unit;

use App\Models\InternationalTada;
use PHPUnit\Framework\TestCase;

class AllowanceTypeRateTest extends TestCase
{
    public function test_general_type_keeps_the_33_percent_rule(): void
    {
        $this->assertSame(200.0, InternationalTada::dailyRateFor(200, false));
        $this->assertSame(266.0, InternationalTada::dailyRateFor(200, true, InternationalTada::TYPE_GENERAL));
        $this->assertSame(1100.0, InternationalTada::storedUsd(5.5, 200));
    }

    public function test_half_type_is_half_the_level_rate_without_33_percent(): void
    {
        $this->assertSame(100.0, InternationalTada::dailyRateFor(200, true, InternationalTada::TYPE_HALF));
        $this->assertSame(100.0, InternationalTada::dailyRateFor(200, false, InternationalTada::TYPE_HALF));
        $this->assertSame(550.0, InternationalTada::storedUsd(5.5, 200, InternationalTada::TYPE_HALF));
    }

    public function test_day_weights_count_the_last_date_as_half(): void
    {
        $w = InternationalTada::dayWeights('2026-12-01', '2026-12-05');
        $this->assertSame(['2026-12-01' => 1.0, '2026-12-02' => 1.0, '2026-12-03' => 1.0, '2026-12-04' => 1.0, '2026-12-05' => 0.5], $w);
        $this->assertSame(InternationalTada::daysBetween('2026-12-01', '2026-12-05'), array_sum($w));
        $this->assertSame(['2026-12-01' => 0.5], InternationalTada::dayWeights('2026-12-01', '2026-12-01'));
    }

    public function test_sponsored_split_ignores_dates_outside_the_trip(): void
    {
        $this->assertSame([2.5, 2.0], InternationalTada::sponsoredSplit('2026-12-01', '2026-12-05', ['2026-12-02', '2026-12-03', '2026-11-30']));
        $this->assertSame([4.0, 0.5], InternationalTada::sponsoredSplit('2026-12-01', '2026-12-05', ['2026-12-05']));
    }

    public function test_sponsored_amount(): void
    {
        // Level $200, 4.5 days, 2 sponsored dates: 2.5 x 200 + 2 x 25 = 550.
        $this->assertSame(550.0, InternationalTada::sponsoredUsd(200, '2026-12-01', '2026-12-05', ['2026-12-02', '2026-12-03'], false, false));
        // Extra-33% country: normal days at 266, sponsored a flat 25: 2.5 x 266 + 2 x 25 = 715.
        $this->assertSame(715.0, InternationalTada::sponsoredUsd(200, '2026-12-01', '2026-12-05', ['2026-12-02', '2026-12-03'], false, true));
        // Hosted by a 50% receiving country: normal days at 100 (no 33%), sponsored a flat 25: 2.5 x 100 + 2 x 25 = 300.
        $this->assertSame(300.0, InternationalTada::sponsoredUsd(200, '2026-12-01', '2026-12-05', ['2026-12-02', '2026-12-03'], true, true));
        // Half last date ticked: 4 x 200 + 0.5 x 25 = 812.5. Nothing ticked = the normal rule.
        $this->assertSame(812.5, InternationalTada::sponsoredUsd(200, '2026-12-01', '2026-12-05', ['2026-12-05'], false, false));
        // Same flat 25 at any level.
        $this->assertSame(2.5 * 500 + 2 * 25.0, InternationalTada::sponsoredUsd(500, '2026-12-01', '2026-12-05', ['2026-12-02', '2026-12-03'], false, false));
        $this->assertSame(900.0, InternationalTada::sponsoredUsd(200, '2026-12-01', '2026-12-05', [], false, false));
    }

    public function test_type_c_follows_the_type_b_lists_only_when_hosted_by_a_50_percent_country(): void
    {
        $this->assertContains(InternationalTada::TYPE_SPONSORED, InternationalTada::SAVABLE_TYPES);
        $this->assertSame(InternationalTada::TYPE_HALF, InternationalTada::listTypeFor(InternationalTada::TYPE_SPONSORED, true));
        $this->assertSame(InternationalTada::TYPE_GENERAL, InternationalTada::listTypeFor(InternationalTada::TYPE_SPONSORED, false));
        $this->assertSame(InternationalTada::TYPE_HALF, InternationalTada::listTypeFor(InternationalTada::TYPE_HALF, false));
        $this->assertSame(['2026-12-01', '2026-12-03'], InternationalTada::parseSponsoredDates('2026-12-03, 2026-12-01,bad,2026-12-03'));
    }
}
