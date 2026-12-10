<?php

namespace Tests\Unit;

use App\Support\DateTimeDisplay;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class DateTimeDisplayTest extends TestCase
{
    public function test_utc_timestamp_is_formatted_in_bangkok_time_without_mutating_the_value(): void
    {
        $utc = Carbon::parse('2026-12-05 18:30:00', 'UTC');

        $this->assertSame('06/12/2026 01:30', DateTimeDisplay::format($utc));
        $this->assertSame('UTC', $utc->getTimezone()->getName());
    }

    public function test_null_timestamp_formats_as_empty_text(): void
    {
        $this->assertSame('', DateTimeDisplay::format(null));
    }
}
