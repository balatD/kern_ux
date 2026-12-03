<?php

declare(strict_types=1);

namespace BalatD\KernUx\ViewHelpers;

use BalatD\KernUx\Theme\ThemeStylesheetBuilder;
use BalatD\KernUx\Theme\ThemeStylesheetWriter;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * The public path of the site's theme stylesheet, or an empty string when it has none.
 *
 * Empty is the common case and has to cost nothing: no file, no extra request. A problem
 * with the settings is logged, never thrown - a typo in a colour must not take the
 * frontend down, and the page is better with KERN's own value than with an error.
 */
final class ThemeStylesheetViewHelper extends AbstractViewHelper
{
    /**
     * `mixed` rather than `array`: a site that has not been updated yet hands over null for
     * a setting that does not exist, and that has to read as "no overrides", not as a type
     * error that takes the page down.
     */
    public function initializeArguments(): void
    {
        $this->registerArgument('shared', 'mixed', 'Entries of kernUx.tokens.shared.', false, []);
        $this->registerArgument('light', 'mixed', 'Entries of kernUx.tokens.light.', false, []);
        $this->registerArgument('dark', 'mixed', 'Entries of kernUx.tokens.dark.', false, []);
    }

    public function render(): string
    {
        $logger = GeneralUtility::makeInstance(LogManager::class)->getLogger(self::class);

        $theme = (new ThemeStylesheetBuilder())->build(
            self::entries($this->arguments['shared'] ?? null),
            self::entries($this->arguments['light'] ?? null),
            self::entries($this->arguments['dark'] ?? null),
        );

        foreach ($theme->warnings as $warning) {
            $logger->warning('KERN theme: ' . $warning);
        }

        if ($theme->isEmpty()) {
            return '';
        }

        try {
            return (new ThemeStylesheetWriter())->write($theme->css);
        } catch (\RuntimeException $exception) {
            $logger->error($exception->getMessage());

            return '';
        }
    }

    /**
     * @return list<mixed>
     */
    private static function entries(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }
}
