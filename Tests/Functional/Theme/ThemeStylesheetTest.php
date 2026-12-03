<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Theme;

use BalatD\KernUx\Tests\Functional\Components\AbstractComponentTestCase;
use BalatD\KernUx\Theme\ThemeStylesheetWriter;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;

final class ThemeStylesheetTest extends AbstractComponentTestCase
{
    #[Test]
    public function theWriterStoresTheCssUnderAContentHashedName(): void
    {
        $css = ":root {\n    --kern-metric-border-radius-default: 8px;\n}\n";
        $writer = new ThemeStylesheetWriter();

        $path = $writer->write($css);

        // getAbsoluteWebPath() only prefixes the site path in a web request, not on the CLI.
        self::assertMatchesRegularExpression('#(^|/)typo3temp/assets/kern-ux/theme-[0-9a-f]{16}\.css$#', $path);
        $file = Environment::getPublicPath() . '/typo3temp/assets/kern-ux/' . basename($path);
        self::assertSame($css, file_get_contents($file));
        self::assertSame($path, $writer->write($css), 'The same content is the same URL.');
        self::assertNotSame($path, $writer->write($css . ' '), 'Changed content is a new URL, so no cache needs telling.');
    }

    #[Test]
    public function theViewHelperReturnsAPathForATheme(): void
    {
        $rendered = $this->renderSource(
            '<kux:themeStylesheet light="{light}" />',
            ['light' => ['--kern-color-action-default: #005a9c']],
        );

        self::assertMatchesRegularExpression('#theme-[0-9a-f]{16}\.css$#', $rendered);
    }

    #[Test]
    public function theViewHelperIsEmptyWithoutAThemeAndWithOnlyRejectedEntries(): void
    {
        self::assertSame('', $this->renderSource('<kux:themeStylesheet />'));
        self::assertSame(
            '',
            $this->renderSource('<kux:themeStylesheet light="{light}" />', ['light' => ['--nope: red']]),
            'A rejected entry is logged, never rendered, and never an error.',
        );
    }
}
