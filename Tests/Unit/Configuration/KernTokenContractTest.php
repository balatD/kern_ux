<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Every `--kern-*` custom property this extension reads has to be declared by the KERN
 * stylesheet it fetches.
 *
 * KERN renames and removes tokens between minors (2.8 changed its colour-token model, for
 * one). Nothing complains when that happens: `var(--kern-x)` with no declaration is simply
 * invalid at computed-value time, so the property falls back to its initial value - or, in
 * this extension's own rules, to the literal written as the `var()` fallback. The page
 * renders, the CSS parses, axe passes, and the colour or spacing is wrong. This test turns
 * that silent drift into a failure at upgrade time.
 *
 * Only declarations count (`--kern-x:`), not mentions: a token that appears in KERN's CSS
 * solely as `var(--kern-x)` is not defined there either.
 *
 * A unit test that reads the fetched distribution from disk, so it needs no database and
 * no TYPO3 bootstrap. The distribution is not committed (see THIRD-PARTY.md), which is why
 * it skips where it is absent. The `coverage` CI job fetches it and runs this class; the
 * unit matrix does not.
 */
final class KernTokenContractTest extends UnitTestCase
{
    private const EXT_ROOT = __DIR__ . '/../../..';

    private const STYLESHEET = 'Resources/Public/Vendor/KernUx/kern.css';

    /**
     * Where this extension's own code lives. Documentation, Tests and Build talk about
     * tokens without reading them, and Resources/Public/Vendor is KERN's own file.
     *
     * @var list<string>
     */
    private const SCANNED_DIRECTORIES = ['Resources', 'Classes', 'Configuration', 'ContentBlocks'];

    /**
     * @var list<string>
     */
    private const SCANNED_EXTENSIONS = ['css', 'html', 'php', 'yaml', 'xml', 'xlf', 'js', 'typoscript', 'tsconfig'];

    /**
     * The lookahead stops a prose placeholder such as `--kern-color-*` from reading as the
     * token `--kern-color`: a name has to end at a character that cannot continue it.
     */
    private const TOKEN = '--kern-[a-z0-9]+(?:-[a-z0-9]+)*';

    #[Test]
    public function everyTokenTheExtensionReadsIsDeclaredByTheFetchedStylesheet(): void
    {
        $declared = self::declaredTokens();
        $read = self::tokensReadByTheExtension();

        $missing = [];
        foreach ($read as $token => $files) {
            if (!isset($declared[$token])) {
                $missing[] = $token . ' (' . implode(', ', $files) . ')';
            }
        }

        self::assertSame(
            [],
            $missing,
            'KERN does not declare these tokens, so reading them yields nothing or a stale '
            . 'literal fallback. Find the successor in the new release before bumping '
            . 'KernAssetInstaller::PINNED_VERSION.',
        );
    }

    /**
     * Guards the test against passing for the wrong reason: a scan that found nothing, or a
     * stylesheet that parsed to nothing, would make the check above vacuously green.
     */
    #[Test]
    public function theScanSeesBothSidesOfTheComparison(): void
    {
        self::assertGreaterThan(100, count(self::declaredTokens()), 'kern.css should declare hundreds of tokens.');
        self::assertNotSame([], self::tokensReadByTheExtension(), 'The extension reads KERN tokens in its stylesheets.');
    }

    /**
     * @return array<string, true>
     */
    private static function declaredTokens(): array
    {
        $file = self::EXT_ROOT . '/' . self::STYLESHEET;
        if (!is_file($file)) {
            self::markTestSkipped(
                'The KERN distribution is not fetched here. Run kern-ux:assets:install; the '
                . 'CI job that owns this check does.',
            );
        }

        preg_match_all('/(' . self::TOKEN . ')\s*:/', (string)file_get_contents($file), $matches);

        return array_fill_keys($matches[1], true);
    }

    /**
     * @return array<string, list<string>> token => files that read it, relative to the extension root
     */
    private static function tokensReadByTheExtension(): array
    {
        $root = realpath(self::EXT_ROOT);
        self::assertIsString($root);

        $read = [];
        foreach (self::SCANNED_DIRECTORIES as $directory) {
            $path = $root . '/' . $directory;
            if (!is_dir($path)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            );
            foreach ($files as $file) {
                if (!$file instanceof \SplFileInfo || !in_array($file->getExtension(), self::SCANNED_EXTENSIONS, true)) {
                    continue;
                }

                $relative = ltrim(str_replace([$root, '\\'], ['', '/'], $file->getPathname()), '/');
                if (str_starts_with($relative, 'Resources/Public/Vendor/')) {
                    continue;
                }

                preg_match_all(
                    '/' . self::TOKEN . '(?![a-z0-9-])/',
                    (string)file_get_contents($file->getPathname()),
                    $matches,
                );
                foreach (array_unique($matches[0]) as $token) {
                    $read[$token][] = $relative;
                }
            }
        }

        ksort($read);

        return $read;
    }
}
