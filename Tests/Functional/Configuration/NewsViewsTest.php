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
            }
            TS);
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
