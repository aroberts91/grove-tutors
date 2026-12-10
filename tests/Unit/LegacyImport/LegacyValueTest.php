<?php

declare(strict_types=1);

namespace App\Tests\Unit\LegacyImport;

use App\LegacyImport\LegacyValue;
use App\LegacyImport\UnmappedLegacyValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyValueTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null, string|null}>
     */
    public static function dates(): iterable
    {
        yield 'real date'               => ['2025-11-12', '2025-11-12'];
        yield 'MySQL zero date'         => ['0000-00-00', null];
        yield 'empty string'            => ['', null];
        yield 'null'                    => [null, null];
        yield 'datetime keeps the date' => ['2024-01-10 09:00:00', '2024-01-10'];
    }

    #[DataProvider('dates')]
    public function testDateTreatsLegacyEmptyValuesAsNoDate(?string $legacy, ?string $expected): void
    {
        self::assertSame($expected, LegacyValue::date($legacy)?->format('Y-m-d'));
    }

    public function testUnixTimestampsAreReadAsUkCalendarDates(): void
    {
        // 2025-06-30 23:30 UTC is already 1 July in London (BST); legacy pages showed the London date.
        self::assertSame('2025-07-01', LegacyValue::dateFromUnix('1751326200')?->format('Y-m-d'));
        self::assertNull(LegacyValue::dateFromUnix('0'));
        self::assertNull(LegacyValue::dateFromUnix(null));
    }

    public function testJsonListAcceptsLegacyEmptyForms(): void
    {
        self::assertSame(['public', 'car'], LegacyValue::jsonList('["public","car"]', 'tz_tutors.transport'));
        self::assertSame([], LegacyValue::jsonList('[]', 'tz_tutors.transport'));
        self::assertSame([], LegacyValue::jsonList('', 'tz_tutors.transport'));
        self::assertSame([], LegacyValue::jsonList(null, 'tz_tutors.transport'));
    }

    public function testJsonListRejectsMalformedValuesNamingTheField(): void
    {
        $this->expectException(UnmappedLegacyValue::class);
        $this->expectExceptionMessage('tz_tutors.transport');

        LegacyValue::jsonList('public, car', 'tz_tutors.transport');
    }

    public function testCsvListSplitsAndTrims(): void
    {
        self::assertSame(['ADHD', 'Dyslexia'], LegacyValue::csvList('ADHD, Dyslexia'));
        self::assertSame([], LegacyValue::csvList(''));
    }

    public function testPenceAvoidsFloatRounding(): void
    {
        self::assertSame(2750, LegacyValue::pence('27.50'));
        self::assertSame(1999, LegacyValue::pence('19.99'));
        self::assertSame(1500, LegacyValue::pence('15'));
        self::assertNull(LegacyValue::pence(null));
        self::assertNull(LegacyValue::pence(''));
    }

    public function testTextTrimsAndTreatsEmptyAsMissing(): void
    {
        self::assertSame('Windsor', LegacyValue::text('  Windsor '));
        self::assertNull(LegacyValue::text('   '));
        self::assertNull(LegacyValue::text(null));
    }
}
