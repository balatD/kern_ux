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
 * The news views beyond list and detail, through their real Extbase actions.
 *
 * A view without a KERN template does not fail: news falls back to its own markup, and
 * that markup then renders through the KERN partials and layouts the set overrides,
 * which were written for other arguments. So each view is asserted by what reaches the
 * page, not by whether a template file exists.
 */
final class NewsViewsTest extends FunctionalTestCase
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
        $pages->insert('pages', ['uid' => 1, 'pid' => 0, 'is_siteroot' => 1, 'title' => 'Home', 'slug' => '/']);
        $pages->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Insert record', 'slug' => '/datensatz']);

        $news = $pool->getConnectionForTable('tx_news_domain_model_news');
        foreach ([1 => 'Rathaus öffnet wieder', 2 => 'Freibad öffnet', 3 => 'Freibad schließt'] as $uid => $title) {
            $news->insert('tx_news_domain_model_news', [
                'uid' => $uid,
                'pid' => 1,
                'title' => $title,
                'datetime' => strtotime('2026-0' . $uid . '-10 12:00 UTC'),
            ]);
        }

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
        GeneralUtility::writeFile($site . '/setup.typoscript', <<<'TS'
            plugin.tx_news.settings {
                startingpoint = 1
                listPid = 1
                search.paginate.itemsPerPage = 1
            }
            TS);
    }

    #[Test]
    #[IgnoreDeprecations]
    public function theTagListLinksEachTagToTheFilteredListAndMarksTheCurrentOne(): void
    {
        $pool = $this->getConnectionPool();
        $this->insertPlugins('news_taglist', 'news_pi1');
        foreach ([1 => 'Bäder', 2 => 'Rathaus'] as $uid => $title) {
            $pool->getConnectionForTable('tx_news_domain_model_tag')->insert('tx_news_domain_model_tag', ['uid' => $uid, 'pid' => 1, 'title' => $title]);
        }
        foreach ([[2, 1], [3, 1], [1, 2]] as [$newsUid, $tagUid]) {
            $pool->getConnectionForTable('tx_news_domain_model_news_tag_mm')->insert('tx_news_domain_model_news_tag_mm', ['uid_local' => $newsUid, 'uid_foreign' => $tagUid]);
            $pool->getConnectionForTable('tx_news_domain_model_news')->update('tx_news_domain_model_news', ['tags' => 1], ['uid' => $newsUid]);
        }

        $overview = $this->render('/');
        self::assertSame(1.0, $overview->evaluate('count(//main//ul[contains(@class, "kern-list")]/li/a[normalize-space(.)="Rathaus (1)"])'));
        $link = self::xpathString($overview, 'string(//main//ul[contains(@class, "kern-list")]/li/a[normalize-space(.)="Bäder (2)"]/@href)');
        self::assertStringContainsString('tx_news_pi1%5BoverwriteDemand%5D%5Btags%5D=1', $link);

        $filtered = $this->render($link);
        self::assertSame(2.0, $filtered->evaluate('count(//main//article[contains(@class, "kern-card")])'));
        self::assertSame('Bäder (2)', $filtered->evaluate('normalize-space(//main//li/*[@aria-current="page"])'));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function theDateMenuNamesEachMonthWithItsYearAndLinksToTheFilteredList(): void
    {
        $this->insertPlugins('news_newsdatemenu', 'news_pi1');
        $menu = '//main//nav[contains(@class, "kernt3-news-datemenu")]';

        $page = $this->render('/');
        self::assertSame('Meldungsarchiv', $page->evaluate('string(' . $menu . '/@aria-label)'));
        self::assertSame(3.0, $page->evaluate('count(' . $menu . '//li/a)'));
        $link = self::xpathString($page, 'string(' . $menu . '//a[normalize-space(.)="März 2026 (1)"]/@href)');
        self::assertStringContainsString('tx_news_pi1%5BoverwriteDemand%5D%5Bmonth%5D=03', $link);

        $filtered = $this->render($link);
        self::assertSame('Freibad schließt', $filtered->evaluate('normalize-space(//main//article[contains(@class, "kern-card")]//h2)'));
        self::assertSame('März 2026 (1)', $filtered->evaluate('normalize-space(' . $menu . '//li/*[@aria-current="page"])'));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function theSearchFormIsALabelledKernSearchLandmark(): void
    {
        $this->insertPlugins('news_newssearchform');
        $form = '//main//form[@role="search"]';

        $page = $this->render('/');
        self::assertSame('Meldungen durchsuchen', $page->evaluate('string(' . $form . '/@aria-label)'));
        self::assertSame('get', $page->evaluate('string(' . $form . '/@method)'));
        foreach (['subject' => 'Suchbegriff', 'minimumDate' => 'Von', 'maximumDate' => 'Bis'] as $property => $label) {
            $field = $form . '//div[@class="kern-form-input"][label[@class="kern-label"]="' . $label . '"]';
            $id = self::xpathString($page, 'string(' . $field . '/label/@for)');
            self::assertSame('tx_news_pi1[search][' . $property . ']', $page->evaluate('string(' . $field . '/input[@id="' . $id . '"][contains(@class, "kern-form-input__input")]/@name)'));
        }
        self::assertSame('date', $page->evaluate('string(' . $form . '//input[contains(@name, "[minimumDate]")]/@type)'));
        self::assertSame('Suchen', $page->evaluate('normalize-space(' . $form . '//button[@type="submit"][contains(@class, "kern-btn")])'));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function searchResultsCountTheMatchesAndPageWithoutLosingTheQuery(): void
    {
        $this->insertPlugins('news_newssearchresult');
        $pager = '//main//nav[contains(@class, "kernt3-news-pagination")]';

        $first = $this->render('/?tx_news_pi1%5Bsearch%5D%5Bsubject%5D=Freibad');
        self::assertSame('2 Treffer für „Freibad“', $first->evaluate('normalize-space(//main//div[contains(@class, "kernt3-news-list")]/p[1])'));
        self::assertSame(1.0, $first->evaluate('count(//main//article[contains(@class, "kern-card")])'));
        $firstTitle = $first->evaluate('normalize-space(//main//article//h2)');

        $second = $this->render(self::xpathString($first, 'string(' . $pager . '//a[@rel="next"]/@href)'));
        self::assertSame('2 Treffer für „Freibad“', $second->evaluate('normalize-space(//main//div[contains(@class, "kernt3-news-list")]/p[1])'));
        self::assertSame(1.0, $second->evaluate('count(//main//article[contains(@class, "kern-card")])'));
        self::assertNotSame($firstTitle, $second->evaluate('normalize-space(//main//article//h2)'));
        self::assertStringStartsWith('Freibad', self::xpathString($second, 'normalize-space(//main//article//h2)'));
    }

    #[Test]
    // ext:news 14.1 uses extension metadata and FlexForm APIs deprecated by TYPO3 14.3.
    #[IgnoreDeprecations]
    public function anInsertRecordElementRendersReferencedContentAndNewsArticles(): void
    {
        // news registers its record rendering on tt_content.shortcut.20, which the set
        // redefines. Whichever set loads last must not drop the other's half.
        $content = $this->getConnectionPool()->getConnectionForTable('tt_content');
        $content->insert('tt_content', ['uid' => 10, 'pid' => 1, 'CType' => 'kernux_heading', 'header' => 'Öffnungszeiten']);
        $content->insert('tt_content', [
            'pid' => 2,
            'CType' => 'shortcut',
            'records' => 'tt_content_10,tx_news_domain_model_news_1',
        ]);

        $page = $this->render('/datensatz');
        self::assertSame('Öffnungszeiten', $page->evaluate('normalize-space(//main//h2)'));
        self::assertSame('Rathaus öffnet wieder', $page->evaluate('string(//main//article//h1)'));
    }

    private function insertPlugins(string ...$types): void
    {
        foreach ($types as $sorting => $type) {
            $this->getConnectionPool()->getConnectionForTable('tt_content')->insert('tt_content', ['pid' => 1, 'CType' => $type, 'sorting' => $sorting]);
        }
    }

    private static function xpathString(\DOMXPath $dom, string $query): string
    {
        $value = $dom->evaluate($query);
        self::assertIsString($value);
        return $value;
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
