<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Demo;

use BalatD\KernUx\Demo\DemoContentInstaller;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The news part of the demo, installed only where georgringer/news is loaded.
 *
 * Asserted through rendered pages rather than stored rows alone: plugin settings are
 * FlexForm values the DataHandler validates against news's data structures, and a
 * value in the wrong sheet is dropped without an error, which only shows as an empty
 * list. DemoContentInstallerTest runs without news and so covers the other half, that
 * nothing marked `requires: news` is written there.
 */
final class DemoNewsContentTest extends FunctionalTestCase
{
    private const ROOT_PAGE = 1;

    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = [
        'friendsoftypo3/content-blocks',
        'georgringer/news',
        'balatd/kern-ux',
    ];

    #[Test]
    // ext:news 14.1 uses extension metadata and FlexForm APIs deprecated by TYPO3 14.3.
    #[IgnoreDeprecations]
    #[RequiresPhpExtension('gd')]
    public function installsBrowsableNewsAndRemovesThemWithTheTree(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/DefaultStorage.csv');
        $site = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($site);
        GeneralUtility::writeFile($site . '/config.yaml', <<<'YAML'
            base: 'http://localhost/'
            rootPageId: 1
            dependencies:
              - georgringer/news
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

        $installer = $this->get(DemoContentInstaller::class);
        self::assertInstanceOf(DemoContentInstaller::class, $installer);
        $installer->install(self::ROOT_PAGE);

        self::assertSame(7, self::countRows('tx_news_domain_model_news'));
        self::assertSame(3, self::countRows('sys_category'));
        self::assertSame(4, self::countRows('tx_news_domain_model_tag'));
        self::assertSame(3, self::countRows('tx_news_domain_model_link'));
        self::assertSame(1, self::countRows('pages', 'doktype = 254'));

        $list = $this->render('/rathaus/aktuelles');
        self::assertSame(4.0, $list->evaluate('count(//main//article[contains(@class, "kern-card")])'), 'Four per page.');
        self::assertGreaterThan(0.0, $list->evaluate('count(//main//nav[@class="kernt3-news-pagination"])'));
        self::assertSame(1.0, $list->evaluate('count(//main//nav[contains(@class, "kernt3-news-filter")])'));
        self::assertSame(1.0, $list->evaluate('count(//main//nav[contains(@class, "kernt3-news-datemenu")]//p[.="2025"])'));
        self::assertSame(1.0, $list->evaluate('count(//main//a[normalize-space(.)="Bauen und Verkehr (1)"])'));
        self::assertSame(1.0, $list->evaluate('count(//main//a[normalize-space(.)="Bürgerservice (2)"])'));

        $detailUrl = $list->evaluate('string(//main//article//a[normalize-space(.)="Lindenallee im Stadtpark wird nachgepflanzt"]/@href)');
        self::assertIsString($detailUrl);
        self::assertStringStartsWith('/rathaus/aktuelles/meldung?', $detailUrl);
        $detail = $this->render($detailUrl);
        self::assertSame('Lindenallee im Stadtpark wird nachgepflanzt', $detail->evaluate('string(//main//article/header/h1)'));
        self::assertSame(1.0, $detail->evaluate('count(//main//article/figure/img)'));
        self::assertSame(1.0, $detail->evaluate('count(//main//article//li/figure/img)'), 'The second image goes into the gallery.');
        self::assertSame('/rathaus/aktuelles', $detail->evaluate('string(//main//article/footer/a/@href)'));

        $roadworksUrl = $list->evaluate('string(//main//article//a[normalize-space(.)="Sanierung der Ringstraße beginnt im Mai"]/@href)');
        self::assertIsString($roadworksUrl);
        $roadworks = $this->render($roadworksUrl);
        $related = '//main//article/section[h2[@class="kern-heading-medium"]="Weitere Meldungen zum Thema"]';
        self::assertSame('Verwaltung · 10.09.2026', $roadworks->evaluate('normalize-space(' . $related . '//p[@class="kern-preline"])'), 'Topic and date, as on the list.');
        self::assertSame('Stadtrat beschließt den Haushalt 2027', $roadworks->evaluate('normalize-space(' . $related . '//h3/a)'));
        self::assertSame(1.0, $roadworks->evaluate('count(' . $related . '//div[contains(@class, "kern-grid-cols-2-lg")])'));

        self::assertSame(1.0, $this->render('/rathaus/aktuelles/suche')->evaluate('count(//main//form[@role="search"])'));

        $teaser = '//main//div[@class="kernt3-news-list"]';
        $example = $this->render('/kern-ux-demo/beispiele/meldungen-einbinden');
        self::assertSame(3.0, $example->evaluate('count(' . $teaser . '//article[contains(@class, "kern-card")])'), 'The three newest.');
        self::assertSame('Bürgerbüro mit neuen Öffnungszeiten', $example->evaluate('normalize-space((' . $teaser . '//article//h3)[1])'));
        self::assertSame(0.0, $example->evaluate('count(//main//nav[contains(@class, "kernt3-news-filter") or contains(@class, "kernt3-news-pagination")])'), 'A teaser has no filter and no pager.');
        self::assertSame(2.0, $example->evaluate('count(//main//div[contains(@class, "kernt3-news-selected")]//article)'));
        self::assertSame(1.0, $example->evaluate('count(//main//form[@role="search"])'));

        $installer->remove(self::ROOT_PAGE);
        self::assertSame(0, self::countRows('tx_news_domain_model_news'), 'The articles live in the demo tree and go with it.');
        self::assertSame(0, self::countRows('sys_category'));
    }

    private static function countRows(string $table, string $where = '1=1'): int
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($table);

        $count = $connection->executeQuery("SELECT COUNT(*) FROM {$table} WHERE deleted = 0 AND {$where}")->fetchOne();
        self::assertIsNumeric($count);

        return (int)$count;
    }

    private function render(string $uri): \DOMXPath
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $uri));
        $html = (string)$response->getBody();
        self::assertSame(200, $response->getStatusCode(), mb_substr(strip_tags($html), 0, 1000));
        self::assertStringNotContainsString('Oops, an error occurred', $html);
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
    }
}
