<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Theme;

use BalatD\KernUx\Theme\Contrast;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ContrastTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string, float}>
     */
    public static function knownRatios(): array
    {
        return [
            'black on white is the maximum' => ['#000', '#fff', 21.0],
            'order does not matter' => ['#ffffff', '#000000', 21.0],
            'identical colours' => ['#336699', '#336699', 1.0],
            // The classic borderline: #767676 is the lightest grey that passes 4.5:1 on white.
            'lightest grey passing AA' => ['#767676', '#ffffff', 4.54],
            'one step lighter fails' => ['#777777', '#ffffff', 4.48],
            'rgb notation' => ['rgb(0, 0, 0)', 'rgb(255,255,255)', 21.0],
        ];
    }

    #[Test]
    #[DataProvider('knownRatios')]
    public function computesTheWcagRatio(string $foreground, string $background, float $expected): void
    {
        $ratio = Contrast::ratio($foreground, $background);

        self::assertNotNull($ratio);
        self::assertEqualsWithDelta($expected, $ratio, 0.01);
    }

    #[Test]
    #[DataProvider('unjudgeable')]
    public function saysNothingAboutValuesItCannotRead(string $value): void
    {
        self::assertNull(Contrast::ratio($value, '#ffffff'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unjudgeable(): array
    {
        return [
            'a token reference' => ['var(--kern-color-darkblue-500)'],
            'oklch' => ['oklch(0.5 0.1 250)'],
            'a keyword' => ['rebeccapurple'],
            'a channel out of range' => ['rgb(300, 0, 0)'],
            'five hex digits' => ['#12345'],
        ];
    }
}
