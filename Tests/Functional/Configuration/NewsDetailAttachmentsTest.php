<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Configuration;

use BalatD\KernUx\Demo\DemoAssetFactory;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * What an editor attaches to an article beyond its lead image must reach the page.
 *
 * Its own class rather than a second method in NewsDetailTest: news memoises its
 * settings in a shared service, so a second request in the same instance would build
 * its links from the first test's site.
 */
final class NewsDetailAttachmentsTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'friendsoftypo3/content-blocks',
        'georgringer/news',
        'balatd/kern-ux',
    ];

    #[Test]
    // ext:news 14.1 uses extension metadata and FlexForm APIs deprecated by TYPO3 14.3.
    #[IgnoreDeprecations]
    #[RequiresPhpExtension('gd')]
    public function rendersEveryDetailImageTheRelatedFilesAndLinksAndTheMetaDescription(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Demo/Fixtures/DefaultStorage.csv');
        $pool = $this->getConnectionPool();
        $pool->getConnectionForTable('tt_content')->insert('tt_content', ['pid' => 1, 'CType' => 'news_pi1']);
        $pool->getConnectionForTable('tx_news_domain_model_news')->insert('tx_news_domain_model_news', [
            'uid' => 1, 'pid' => 1, 'title' => 'Neue Satzung',
            'description' => 'Der Rat hat die neue Satzung beschlossen.',
            'fal_media' => 3, 'fal_related_files' => 1, 'related_links' => 1,
        ]);
        $pool->getConnectionForTable('tx_news_domain_model_link')->insert('tx_news_domain_model_link', [
            'pid' => 1, 'parent' => 1, 'title' => 'Ratsinformationssystem',
            'uri' => 'https://example.org/rat', 'description' => 'Alle Beschlüsse des Rates.',
        ]);

        $factory = $this->get(DemoAssetFactory::class);
        self::assertInstanceOf(DemoAssetFactory::class, $factory);
        $files = $factory->create([
            'markt' => ['type' => 'image'],
            'innenhof' => ['type' => 'image'],
            'vorschau' => ['type' => 'image'],
            'satzung' => ['type' => 'pdf', 'title' => 'Satzung 2026'],
        ]);
        $references = $pool->getConnectionForTable('sys_file_reference');
        foreach ([
            ['markt', 'fal_media', 1, 0, 'Marktplatz'],
            ['innenhof', 'fal_media', 2, 1, 'Innenhof'],
            ['vorschau', 'fal_media', 3, 2, 'Nur in der Liste'],
            ['satzung', 'fal_related_files', 1, 0, ''],
        ] as [$file, $field, $sorting, $visibility, $alternative]) {
            $references->insert('sys_file_reference', [
                'pid' => 1, 'uid_local' => $files[$file], 'uid_foreign' => 1, 'sorting_foreign' => $sorting,
                'tablenames' => 'tx_news_domain_model_news', 'fieldname' => $field,
                'showinpreview' => $visibility, 'alternative' => $alternative,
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
            plugin.tx_news_pi1.settings.startingpoint = 1
            TS);

        $detailUrl = self::xpathString($this->render('/'), 'string(//main//a[normalize-space(.)="Neue Satzung"]/@href)');
        $detail = $this->render($detailUrl);

        self::assertSame('Der Rat hat die neue Satzung beschlossen.', $detail->evaluate('string(//meta[@name="description"]/@content)'));
        self::assertSame('Neue Satzung', $detail->evaluate('string(//meta[@property="og:title"]/@content)'));

        self::assertSame('Marktplatz', $detail->evaluate('string(//article/figure/img/@alt)'));
        self::assertSame(1.0, $detail->evaluate('count(//article//li/figure/img)'), 'Each further detail image, never a list-only one.');
        self::assertSame('Innenhof', $detail->evaluate('string(//article//li/figure/img/@alt)'));

        $downloads = '//article//section[h2="Downloads"]//ul[contains(@class, "kernt3-download-list")]';
        self::assertStringEndsWith('/satzung.pdf', self::xpathString($detail, 'string(' . $downloads . '//a/@href)'));
        self::assertStringStartsWith('Satzung 2026 (PDF, ', self::xpathString($detail, 'normalize-space(' . $downloads . '//a)'));

        $links = '//article//section[h2="Weiterführende Links"]';
        self::assertSame('https://example.org/rat', $detail->evaluate('string(' . $links . '//a[normalize-space(.)="Ratsinformationssystem"]/@href)'));
        self::assertSame('Alle Beschlüsse des Rates.', $detail->evaluate('normalize-space(' . $links . '//li/p)'));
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

    private static function xpathString(\DOMXPath $dom, string $query): string
    {
        $value = $dom->evaluate($query);
        self::assertIsString($value);
        return $value;
    }
}
