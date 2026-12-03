<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Theme;

use BalatD\KernUx\Theme\ThemeStylesheetBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ThemeStylesheetBuilderTest extends UnitTestCase
{
    #[Test]
    public function nothingSetMeansNothingToServe(): void
    {
        $theme = (new ThemeStylesheetBuilder())->build([], [], []);

        self::assertTrue($theme->isEmpty());
        self::assertSame([], $theme->warnings);
    }

    #[Test]
    public function colourOverridesReachTheSystemPreferenceAndTheExplicitScope(): void
    {
        $theme = (new ThemeStylesheetBuilder())->build(
            [],
            ['--kern-color-action-default: #005a9c'],
            ['--kern-color-action-default: #8ab4f8'],
        );

        self::assertFalse($theme->isEmpty());
        // Both scopes, because KERN redeclares the token on [data-kern-theme]: a :root-only
        // override would be shadowed on <body> and look as if it did nothing.
        self::assertStringContainsString('@media (prefers-color-scheme: light) {', $theme->css);
        self::assertStringContainsString('[data-kern-theme=light], .kern-light {', $theme->css);
        self::assertStringContainsString('@media (prefers-color-scheme: dark) {', $theme->css);
        self::assertStringContainsString('[data-kern-theme=dark], .kern-dark {', $theme->css);
        self::assertStringContainsString('--kern-color-action-default: #005a9c;', $theme->css);
        self::assertStringContainsString('--kern-color-action-default: #8ab4f8;', $theme->css);
        self::assertSame([], $theme->warnings);
    }

    #[Test]
    public function aSchemeWithoutEntriesIsLeftToKern(): void
    {
        $css = (new ThemeStylesheetBuilder())->build([], ['--kern-color-action-default: #005a9c'], [])->css;

        self::assertStringNotContainsString('dark', $css, 'KERN keeps its own dark values.');
    }

    #[Test]
    public function sharedTokensGoOnRootOnly(): void
    {
        $css = (new ThemeStylesheetBuilder())->build(
            ["--kern-typography-font-family-default: 'Open Sans', sans-serif", '--kern-metric-border-radius-default: 0'],
            [],
            [],
        )->css;

        self::assertStringContainsString(":root {\n    --kern-typography-font-family-default: 'Open Sans', sans-serif;", $css);
        self::assertStringNotContainsString('@media', $css);
        self::assertStringNotContainsString('data-kern-theme', $css);
    }

    #[Test]
    public function theLastEntryForATokenWins(): void
    {
        $css = (new ThemeStylesheetBuilder())->build(
            ['--kern-metric-border-radius-default: 2px', '--kern-metric-border-radius-default: 8px'],
            [],
            [],
        )->css;

        self::assertSame(1, substr_count($css, '--kern-metric-border-radius-default'));
        self::assertStringContainsString('8px', $css);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedEntries(): array
    {
        return [
            'no colon' => ['--kern-color-action-default #005a9c'],
            'not a kern token' => ['--my-color: red'],
            'a token group that is not themable' => ['--kern-spacing-x: 1px'],
            'missing leading dashes' => ['kern-color-action-default: red'],
            'a semicolon breaks out of the rule' => ['--kern-color-action-default: red; } body { display: none'],
            'a brace' => ['--kern-color-action-default: red}'],
            'an at-rule' => ['--kern-color-action-default: @import "x"'],
            'url()' => ['--kern-color-action-default: url(https://example.org/x)'],
            'a comment' => ['--kern-color-action-default: red /* x */'],
            'an empty value' => ['--kern-color-action-default:   '],
            'a tag' => ['--kern-color-action-default: <script>'],
        ];
    }

    #[Test]
    #[DataProvider('rejectedEntries')]
    public function rejectsWhatCouldBreakTheStylesheet(string $entry): void
    {
        $theme = (new ThemeStylesheetBuilder())->build([], [$entry], []);

        self::assertTrue($theme->isEmpty(), 'The entry must not reach the stylesheet.');
        self::assertCount(1, $theme->warnings);
    }

    #[Test]
    public function ignoresNonStringAndBlankEntriesWithoutComplaint(): void
    {
        $theme = (new ThemeStylesheetBuilder())->build([], [null, 42, '', '   ', ['x']], []);

        self::assertTrue($theme->isEmpty());
        self::assertSame([], $theme->warnings);
    }

    #[Test]
    public function warnsWhenAnOverrideDropsBelowWcagContrast(): void
    {
        $theme = (new ThemeStylesheetBuilder())->build(
            [],
            [
                '--kern-color-action-default: #777777',
                '--kern-color-layout-background-default: #ffffff',
            ],
            [],
        );

        // The stylesheet is still produced - the warning informs, it does not veto.
        self::assertFalse($theme->isEmpty());
        self::assertCount(1, $theme->warnings);
        self::assertStringContainsString('light: --kern-color-action-default on --kern-color-layout-background-default', $theme->warnings[0]);
        self::assertStringContainsString('4.48', $theme->warnings[0]);
    }

    #[Test]
    public function aPairWithOnlyOneSideOverriddenIsNotJudged(): void
    {
        $theme = (new ThemeStylesheetBuilder())->build([], ['--kern-color-action-default: #777777'], []);

        self::assertSame([], $theme->warnings, 'The other side is KERN\'s value, which this class cannot see.');
    }

    #[Test]
    public function theDocumentedExampleThemeIsAccessible(): void
    {
        $doc = (string)file_get_contents(__DIR__ . '/../../../Documentation/Theming.md');
        $light = ['--kern-color-action-default: #005a9c', '--kern-color-action-on-default: #ffffff', '--kern-color-layout-background-default: #ffffff', '--kern-color-layout-text-default: #1a1a1a'];
        $dark = ['--kern-color-action-default: #8ab4f8', '--kern-color-action-on-default: #0b1a2e', '--kern-color-layout-background-default: #0b1a2e', '--kern-color-layout-text-default: #f2f2f2'];

        foreach ([...$light, ...$dark] as $entry) {
            self::assertStringContainsString($entry, $doc, 'The example in Theming.md drifted from this test.');
        }

        $theme = (new ThemeStylesheetBuilder())->build([], $light, $dark);
        self::assertSame([], $theme->warnings);
    }
}
