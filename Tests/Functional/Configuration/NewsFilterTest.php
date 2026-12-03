<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Configuration;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Follow the generated GET links through Extbase and the news repository: merely
 * rendering a current filter marker doesn't prove that news narrowed the records.
 */
final class NewsFilterTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'friendsoftypo3/content-blocks',
        'georgringer/news',
        'balatd/kern-ux',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $pool = $this->getConnectionPool();
        $pages = $pool->getConnectionForTable('pages');
        $pages->insert('pages', ['uid' => 1, 'pid' => 0, 'is_siteroot' => 1, 'title' => 'Meldungen', 'slug' => '/']);
        $pages->insert('pages', ['uid' => 2, 'pid' => 1, 'doktype' => 254, 'title' => 'Meldungsarchiv', 'slug' => '/archiv']);
        $pages->insert('pages', ['uid' => 3, 'pid' => 1, 'doktype' => 254, 'title' => 'Anderes Archiv', 'slug' => '/extern']);
        $pool->getConnectionForTable('tt_content')->insert('tt_content', [
            'pid' => 1,
            'CType' => 'news_pi1',
            'pi_flexform' => <<<'XML'
                <T3FlexForms>
                    <data><sheet index="sDEF"><language index="lDEF">
                        <field index="settings.categoryConjunction"><value index="vDEF"></value></field>
                        <field index="settings.dateField"><value index="vDEF"></value></field>
                    </language></sheet></data>
                </T3FlexForms>
                XML,
        ]);

        $categories = $pool->getConnectionForTable('sys_category');
        $categories->insert('sys_category', ['uid' => 1, 'pid' => 2, 'title' => 'Verwaltung']);
        $categories->insert('sys_category', ['uid' => 2, 'pid' => 2, 'title' => 'Bürgerservice']);
        $news = $pool->getConnectionForTable('tx_news_domain_model_news');
        $relations = $pool->getConnectionForTable('sys_category_record_mm');
        foreach ([
            [1, 2, '2025-11-24', 'Rathaus im November', 1],
            [2, 2, '2025-11-22', 'Weitere Meldung im November', 1],
            [3, 2, '2025-10-12', 'Bürgerbüro im Oktober', 2],
            [4, 2, '2024-06-11', 'Meldung aus dem Vorjahr', 1],
            [5, 3, '2025-11-26', 'Nicht im Startordner', 1],
        ] as [$uid, $pid, $date, $title, $category]) {
            $news->insert('tx_news_domain_model_news', [
                'uid' => $uid, 'pid' => $pid, 'datetime' => strtotime($date . ' 12:00 UTC'), 'title' => $title, 'categories' => 1,
            ]);
            $relations->insert('sys_category_record_mm', [
                'uid_local' => $category, 'uid_foreign' => $uid, 'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'categories',
            ]);
        }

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
            routeEnhancers:
              Directory:
                type: Plugin
                namespace: tx_directory_pi1
                routePath: '/directory/{section}/{view}'
                aspects:
                  section:
                    type: StaticValueMapper
                    map:
                      services: '1'
                  view:
                    type: StaticValueMapper
                    map:
                      compact: '2'
            YAML);
        GeneralUtility::writeFile($site . '/setup.typoscript', <<<'TS'
            plugin.tx_news_pi1.settings {
                startingpoint = 2
                orderBy = datetime
                orderDirection = desc
                list.paginate.itemsPerPage = 1
            }
            # Minimal companion plugin, with its own routed selection state.
            page.20 = COA
            page.20 {
                if.isTrue.data = GP:tx_directory_pi1|section
                wrap = <output id="directory-selection">|</output>
                10 = TEXT
                10.data = GP:tx_directory_pi1|section
                10.wrap = section:|;
                20 = TEXT
                20.data = GP:tx_directory_pi1|view
                20.wrap = view:|
            }
            TS);
    }

    #[Test]
    // ext:news 14.1 uses extension metadata and FlexForm APIs deprecated by TYPO3 14.3.
    // Keep that dependency's bootstrap deprecations out of this isolated frontend test.
    #[IgnoreDeprecations]
    public function combinesFiltersAndKeepsThemWhenPagingOrWhenNoRecordsMatch(): void
    {
        $all = $this->render('/');
        self::assertStringContainsString('Meldungen filtern', $all);
        self::assertStringContainsString('Rathaus im November', $all);
        self::assertStringNotContainsString('Nicht im Startordner', $all);

        $onlyServices = $this->render(self::href($all, 'Bürgerservice'));
        self::assertStringContainsString('Bürgerbüro im Oktober', $onlyServices);
        self::assertStringNotContainsString('Rathaus im November', $onlyServices);

        $previousYear = $this->render(self::href($all, '2024'));
        self::assertStringContainsString('Meldung aus dem Vorjahr', $previousYear);
        self::assertStringNotContainsString('Rathaus im November', $previousYear);

        $category = $this->render(self::href($all, 'Verwaltung'));
        self::assertStringContainsString('aria-current="true">Verwaltung', $category);
        $year = $this->render(self::href($category, '2025'));
        $month = $this->render(self::href($year, 'November'));
        self::assertStringContainsString('aria-current="true">November', $month);
        self::assertStringContainsString('Rathaus im November', $month);

        $secondPage = $this->render(self::href($month, '2'));
        self::assertStringContainsString('Weitere Meldung im November', $secondPage);
        self::assertStringContainsString('aria-current="true">Verwaltung', $secondPage);
        self::assertStringContainsString('aria-current="true">November', $secondPage);
        self::assertStringNotContainsString('Bürgerbüro im Oktober', $secondPage);

        $empty = $this->render(self::href($secondPage, 'Bürgerservice'));
        self::assertStringContainsString('Keine Meldungen gefunden.', $empty);
        self::assertStringNotContainsString('Bürgerbüro im Oktober', $empty);
        $clearedMonth = $this->render(self::href($empty, 'Alle Monate'));
        self::assertStringContainsString('Bürgerbüro im Oktober', $clearedMonth);

        $reset = self::href($empty, 'Filter zurücksetzen');
        self::assertSame('/', $reset);
        self::assertStringContainsString('Rathaus im November', $this->render($reset));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function keepsAnotherPluginSelectionAcrossFilterChangesPagingAndReset(): void
    {
        $selection = '/directory/services/compact';
        $all = $this->render($selection . '?utm_source=discard');
        self::assertStringContainsString('section:1;view:2', $all);

        $year = $this->followDirectoryLink($all, '2025', $selection);
        $month = $this->followDirectoryLink($year, 'November', $selection);
        self::assertStringContainsString('Rathaus im November', $month);
        $secondPage = $this->followDirectoryLink($month, '2', $selection);
        self::assertStringContainsString('Weitere Meldung im November', $secondPage);
        self::assertStringNotContainsString('Rathaus im November', $secondPage);
        self::assertStringNotContainsString('Bürgerbüro im Oktober', $secondPage);

        $changed = $this->followDirectoryLink($secondPage, 'Alle Monate', $selection);
        self::assertStringContainsString('Rathaus im November', $changed);
        self::assertStringContainsString('aria-current="true">2025', $changed);
        self::assertStringNotContainsString('aria-current="true">November', $changed);

        $reset = self::href($secondPage, 'Filter zurücksetzen');
        self::assertSame($selection, $reset);
        $resetPage = $this->render($reset);
        self::assertStringContainsString('section:1;view:2', $resetPage);
        self::assertStringContainsString('Rathaus im November', $resetPage);
        self::assertStringNotContainsString('Filter zurücksetzen', $resetPage);
    }

    private function followDirectoryLink(string $html, string $label, string $selection): string
    {
        $href = self::href($html, $label);
        self::assertSame($selection, parse_url($href, PHP_URL_PATH));
        self::assertStringNotContainsString('utm_source', $href);
        self::assertStringContainsString('cHash=', $href);
        $page = $this->render($href);
        self::assertStringContainsString('section:1;view:2', $page);
        return $page;
    }

    private function render(string $uri): string
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $uri));
        $html = (string)$response->getBody();
        self::assertSame(200, $response->getStatusCode(), mb_substr(strip_tags($html), 0, 1000));
        self::assertStringNotContainsString('Oops, an error occurred', $html);
        return $html;
    }

    private static function href(string $html, string $label): string
    {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $href = (new \DOMXPath($document))->evaluate('string(//main//nav//a[normalize-space(.)="' . $label . '"]/@href)');
        self::assertIsString($href);
        self::assertNotSame('', $href, 'No filter or pagination link labelled ' . $label);
        return $href;
    }
}
