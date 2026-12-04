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
 * Check the selected-list override and the pager through their real Extbase actions.
 */
final class NewsPresentationTest extends FunctionalTestCase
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
        $pages->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'News', 'slug' => '/news']);
        $content = $pool->getConnectionForTable('tt_content');
        $content->insert('tt_content', ['pid' => 2, 'CType' => 'news_pi1']);
        $content->insert('tt_content', [
            'pid' => 1,
            'CType' => 'news_newsselectedlist',
            'header' => 'Selected news',
            'pi_flexform' => <<<'XML'
                <T3FlexForms><data>
                    <sheet index="sDEF"><language index="lDEF">
                        <field index="settings.selectedList"><value index="vDEF">2,3</value></field>
                        <field index="settings.orderBy"><value index="vDEF"></value></field>
                    </language></sheet>
                    <sheet index="additional"><language index="lDEF">
                        <field index="settings.detailPid"><value index="vDEF">2</value></field>
                    </language></sheet>
                </data></T3FlexForms>
                XML,
        ]);
        $news = $pool->getConnectionForTable('tx_news_domain_model_news');
        foreach ([1 => 'Unselected story', 2 => 'Library opening', 3 => 'Park restoration'] as $uid => $title) {
            $news->insert('tx_news_domain_model_news', [
                'uid' => $uid,
                'pid' => 1,
                'title' => $title,
                'datetime' => strtotime('2026-03-0' . $uid . ' 12:00 UTC'),
                'teaser' => '<p>Teaser for ' . $title . '.</p>',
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
                title: English
                enabled: true
                languageId: 0
                base: /
                locale: en_US.UTF-8
                navigationTitle: English
                flag: us
            YAML);
        GeneralUtility::writeFile($site . '/setup.typoscript', <<<'TS'
            plugin.tx_news_pi1.settings {
                startingpoint = 1
                orderBy = datetime
                orderDirection = desc
                list.paginate.itemsPerPage = 1
                list.paginate.insertAbove = 1
                list.paginate.insertBelow = 1
            }
            TS);
    }

    #[Test]
    // ext:news 14.1 uses extension metadata and FlexForm APIs deprecated by TYPO3 14.3.
    #[IgnoreDeprecations]
    public function selectedCardsRetainEditorialOrderCopyAndWorkingDetailLinks(): void
    {
        $dom = $this->render('/');
        $grid = '//main//div[contains(@class, "kernt3-news-selected")]/div[contains(@class, "kern-grid-cols-2-lg")]';
        self::assertSame(2.0, $dom->evaluate('count(' . $grid . '/article[contains(@class, "kern-card--small")])'));
        self::assertSame('Library opening', $dom->evaluate('string(' . $grid . '/article[1]//h3/a)'));
        self::assertSame('Park restoration', $dom->evaluate('string(' . $grid . '/article[2]//h3/a)'));
        self::assertSame('02.03.2026', $dom->evaluate('string(' . $grid . '/article[1]//p[@class="kern-preline"])'));
        self::assertSame('Teaser for Library opening.', $dom->evaluate('string(' . $grid . '/article[1]/div/section/p)'));
        self::assertSame(0.0, $dom->evaluate('count(//main//nav[contains(@class, "kernt3-news-pagination")])'));

        $href = $dom->evaluate('string(' . $grid . '/article[1]//h3/a/@href)');
        self::assertIsString($href);
        self::assertStringStartsWith('/news?', $href);
        self::assertSame('Library opening', $this->render($href)->evaluate('string(//main//h1)'));
    }

    #[Test]
    #[IgnoreDeprecations]
    public function pagerLabelsEachPageAndExposesOnlyAvailableDirections(): void
    {
        $pager = '//main//nav[@class="kernt3-news-pagination"]';
        $first = $this->render('/news');
        // Two navigation landmarks need two names, or a screen reader lists the same entry twice.
        self::assertSame('Page 1 of 3, above the list', $first->evaluate('string((' . $pager . ')[1]/@aria-label)'));
        self::assertSame('Page 1 of 3', $first->evaluate('string((' . $pager . ')[2]/@aria-label)'));
        self::assertSame(2.0, $first->evaluate('count(' . $pager . '//span[@aria-current="page"][span[@aria-hidden="true"]="1"])'));
        self::assertSame(0.0, $first->evaluate('count(' . $pager . '//a[@rel="prev" or @aria-current])'));
        self::assertSame(0.0, $first->evaluate('count(//main//article[contains(@class, "kern-card--small")])'));
        self::assertSame('Park restoration', $first->evaluate('string(//main//article//h2/a)'));

        $next = $first->evaluate('string(' . $pager . '//a[@rel="next"]/@href)');
        self::assertIsString($next);
        self::assertNotSame('', $next);
        self::assertSame($next, $first->evaluate('string(' . $pager . '//a[@aria-label="Page 2"]/@href)'));
        $second = $this->render($next);
        self::assertSame('Library opening', $second->evaluate('string(//main//article//h2/a)'));
        self::assertSame(2.0, $second->evaluate('count(' . $pager . '//a[@rel="prev" and normalize-space(.)="Previous"])'));

        $lastLink = $second->evaluate('string(' . $pager . '//a[@rel="next"]/@href)');
        self::assertIsString($lastLink);
        self::assertNotSame('', $lastLink);
        $last = $this->render($lastLink);
        self::assertSame('Unselected story', $last->evaluate('string(//main//article//h2/a)'));
        self::assertSame(0.0, $last->evaluate('count(' . $pager . '//a[@rel="next"])'));
        self::assertSame($next, $last->evaluate('string(' . $pager . '//a[@rel="prev"]/@href)'));
    }

    private function render(string $uri): \DOMXPath
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $uri));
        $html = (string)$response->getBody();
        self::assertSame(200, $response->getStatusCode(), mb_substr(strip_tags($html), 0, 1000));
        $document = new \DOMDocument();
        self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING));
        return new \DOMXPath($document);
    }
}
