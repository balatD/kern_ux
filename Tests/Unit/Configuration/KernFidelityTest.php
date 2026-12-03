<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Keeps the extension's own stylesheets on KERN's tokens.
 *
 * A literal next to a token is a second copy of its value. It drifts when KERN changes
 * the token and it hides a project's theme override, so the frontend stylesheets carry
 * none. rte-editor.css is exempt on purpose and pinned the other way round: kern.css is
 * not loaded into the CKEditor editing view, so without its fallbacks the rules would
 * lose their values there.
 */
final class KernFidelityTest extends UnitTestCase
{
    private const CSS = __DIR__ . '/../../../Resources/Public/Css/';

    /**
     * @return array<string, array{string}>
     */
    public static function frontendStylesheets(): array
    {
        return ['kernt3.css' => ['kernt3.css'], 'rte.css' => ['rte.css']];
    }

    #[Test]
    #[DataProvider('frontendStylesheets')]
    public function noKernTokenCarriesAFallbackLiteral(string $file): void
    {
        self::assertSame(
            [],
            self::matchAll('/var\(\s*--kern-[a-z0-9-]+\s*,/', self::stripComments($file)),
            "{$file} gives a token a fallback value.",
        );
    }

    #[Test]
    #[DataProvider('frontendStylesheets')]
    public function noHexColourOrPixelLiteralIsHardCoded(string $file): void
    {
        $css = self::stripComments($file);

        $hex = array_values(array_diff(self::matchAll('/#[0-9a-fA-F]{3,8}\b/', $css), ['#000']));
        self::assertSame([], $hex, "{$file} hard-codes a colour.");

        // 1px CanvasText is the forced-colors rule, which has to use system colours.
        $px = array_values(array_diff(self::matchAll('/\b\d+(?:\.\d+)?px\b/', $css), ['1px']));
        self::assertSame([], $px, "{$file} hard-codes a pixel size. Use a --kern-metric-* token.");
    }

    #[Test]
    public function theEditingViewKeepsItsFallbacks(): void
    {
        self::assertNotSame(
            [],
            self::matchAll('/var\(\s*--kern-[a-z0-9-]+\s*,/', self::stripComments('rte-editor.css')),
            'kern.css is not loaded into the editing view, so rte-editor.css needs its fallbacks.',
        );
    }

    private static function stripComments(string $file): string
    {
        $css = (string)file_get_contents(self::CSS . $file);

        return (string)preg_replace('#/\*.*?\*/#s', '', $css);
    }

    /**
     * @return list<string>
     */
    private static function matchAll(string $pattern, string $subject): array
    {
        preg_match_all($pattern, $subject, $found);

        return $found[0];
    }
}
