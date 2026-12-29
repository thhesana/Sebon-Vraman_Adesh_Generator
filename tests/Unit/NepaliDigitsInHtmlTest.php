<?php

namespace Tests\Unit;

use App\Support\NepaliNumber;
use PHPUnit\Framework\TestCase;

class NepaliDigitsInHtmlTest extends TestCase
{
    public function test_only_visible_text_digits_change(): void
    {
        $html = '<td class="c1" data-ad-date="2026-11-27">Rs 1,234.50 (47)</td><!-- 9 --><script>var a = 12;</script><style>.x{width:10px}</style>';

        $this->assertSame(
            '<td class="c1" data-ad-date="2026-11-27">Rs १,२३४.५० (४७)</td><!-- 9 --><script>var a = 12;</script><style>.x{width:10px}</style>',
            NepaliNumber::digitsInHtml($html)
        );
    }
}
