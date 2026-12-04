<?php

declare(strict_types=1);

namespace BalatD\KernUx\Theme;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Stores a built theme as a file and returns its path relative to the public directory.
 *
 * A file rather than an inline <style>: inline CSS needs a nonce or hash under a strict
 * Content Security Policy, and the f:asset.css argument that asks for one is called
 * `useNonce` on TYPO3 13 and `csp` from 14.2 on. A same-origin stylesheet needs neither,
 * and `style-src-elem 'self'` is already what this extension's CSP declares.
 *
 * The name carries a hash of the content, so a changed setting is a new URL and no cache
 * has to be told. Old files are left alone: sites that share an installation share this
 * directory, and one site's change must not delete another site's theme. typo3temp is
 * the place TYPO3's own maintenance cleans.
 */
final class ThemeStylesheetWriter
{
    private const DIRECTORY = 'typo3temp/assets/kern-ux/';

    public function write(string $css): string
    {
        $path = self::DIRECTORY . 'theme-' . substr(hash('sha256', $css), 0, 16) . '.css';
        $file = Environment::getPublicPath() . '/' . $path;

        if (!is_file($file)) {
            GeneralUtility::mkdir_deep(dirname($file));
            if (!GeneralUtility::writeFile($file, $css)) {
                throw new \RuntimeException('The KERN theme stylesheet could not be written to ' . $file . '.', 1763660000);
            }
        }

        // The one href form f:asset.css resolves on both majors: TYPO3 13 turns the
        // root-relative path a web request would get into a link to the site root.
        return $path;
    }
}
