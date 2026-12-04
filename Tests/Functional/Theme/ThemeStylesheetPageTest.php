<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Theme;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The theme stylesheet as a page links it, through f:asset.css on both TYPO3 majors.
 *
 * A path f:asset.css cannot resolve does not fail: TYPO3 13 runs it through
 * GeneralUtility::getFileAbsFileName() and renders the empty result as a link to the
 * site root. So the link is asserted on the page, not the path the ViewHelper returns.
 */
final class ThemeStylesheetPageTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'friendsoftypo3/content-blocks',
        'balatd/kern-ux',
    ];

    #[Test]
    public function linksTheGeneratedThemeFileOnThePage(): void
    {
        $this->getConnectionPool()->getConnectionForTable('pages')->insert('pages', [
            'uid' => 1, 'pid' => 0, 'is_siteroot' => 1, 'title' => 'Start', 'slug' => '/',
        ]);
        $site = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($site);
        GeneralUtility::writeFile($site . '/config.yaml', <<<'YAML'
            base: 'http://localhost/'
            rootPageId: 1
            dependencies:
              - kern-ux/kern-ux
            languages:
              -
                title: Deutsch
                enabled: true
                languageId: 0
                base: /
                locale: de_DE.UTF-8
                navigationTitle: Deutsch
                flag: de
            YAML);
        GeneralUtility::writeFile($site . '/settings.yaml', <<<'YAML'
            kernUx.tokens.light:
              - '--kern-color-action-default: #00594f'
            YAML);

        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/'));
        $html = (string)$response->getBody();
        self::assertSame(200, $response->getStatusCode(), mb_substr(strip_tags($html), 0, 1000));

        preg_match_all('/<link href="([^"]*)" rel="stylesheet"/', $html, $links);
        self::assertNotContains('/', $links[1], 'An empty asset path became a link to the site root.');
        $theme = array_values(preg_grep('#/typo3temp/assets/kern-ux/theme-[0-9a-f]{16}\.css#', $links[1]) ?: []);
        self::assertCount(1, $theme, 'Stylesheets on the page: ' . implode(', ', $links[1]));
    }
}
