<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Configuration;

use BalatD\KernUx\Demo\DemoAssetFactory;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Exercise the optional news fields through a real frontend request: the article
 * markup must not lose linked records, image descriptions or the configured return.
 */
final class NewsDetailTest extends FunctionalTestCase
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
    public function rendersRichLeadMediaAndRelatedRecordsAndKeepsNewsNavigation(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Demo/Fixtures/DefaultStorage.csv');
        $pool = $this->getConnectionPool();
        $pages = $pool->getConnectionForTable('pages');
        $pages->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Detail', 'slug' => '/meldung']);
        foreach ([1, 2] as $pid) {
            $pool->getConnectionForTable('tt_content')->insert('tt_content', ['pid' => $pid, 'CType' => 'news_pi1']);
        }

        $news = $pool->getConnectionForTable('tx_news_domain_model_news');
        $news->insert('tx_news_domain_model_news', [
            'uid' => 1, 'pid' => 1, 'title' => 'Rathaus öffnet wieder',
            'alternative_title' => 'Rathaus: Wiedereröffnung',
            'datetime' => strtotime('2026-03-03 12:00 UTC'),
            'teaser' => '<p>Der erste <strong>Absatz</strong>.</p><p>Der zweite Absatz.</p>',
            'bodytext' => '<h2>Öffnungszeiten</h2><p><a href="t3://page?uid=1">Alle Meldungen</a></p>',
            'author' => 'Stadtverwaltung', 'categories' => 1, 'tags' => 1, 'related' => 1, 'fal_media' => 4,
        ]);
        $news->insert('tx_news_domain_model_news', ['uid' => 2, 'pid' => 1, 'title' => 'Termin buchen']);
        $news->insert('tx_news_domain_model_news', ['uid' => 3, 'pid' => 1, 'title' => 'Rundgang im Video', 'fal_media' => 1]);

        $pool->getConnectionForTable('sys_category')->insert('sys_category', ['uid' => 1, 'pid' => 1, 'title' => 'Verwaltung']);
        $pool->getConnectionForTable('sys_category_record_mm')->insert('sys_category_record_mm', [
            'uid_local' => 1, 'uid_foreign' => 1, 'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'categories',
        ]);
        $pool->getConnectionForTable('tx_news_domain_model_tag')->insert('tx_news_domain_model_tag', ['uid' => 1, 'pid' => 1, 'title' => 'Rathaus']);
        $pool->getConnectionForTable('tx_news_domain_model_news_tag_mm')->insert('tx_news_domain_model_news_tag_mm', ['uid_local' => 1, 'uid_foreign' => 1]);
        $pool->getConnectionForTable('tx_news_domain_model_news_related_mm')->insert('tx_news_domain_model_news_related_mm', ['uid_local' => 1, 'uid_foreign' => 2]);

        $factory = $this->get(DemoAssetFactory::class);
        self::assertInstanceOf(DemoAssetFactory::class, $factory);
        $files = $factory->create([
            'rathaus' => ['type' => 'image', 'title' => 'Rathaus'],
            'vorschau' => ['type' => 'image', 'alternative' => 'Nur für die Vorschau'],
            'innenhof' => ['type' => 'image', 'alternative' => 'Innenhof'],
        ]);
        $storageRepository = $this->get(StorageRepository::class);
        self::assertInstanceOf(StorageRepository::class, $storageRepository);
        $storage = $storageRepository->getDefaultStorage();
        self::assertInstanceOf(ResourceStorage::class, $storage);
        $video = $storage->getRootLevelFolder()->createFile('rundgang.mp4');
        self::assertInstanceOf(File::class, $video);
        // An MP4 file-type box is sufficient for FAL identification; this test asserts markup, not playback.
        $video->setContents("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom");
        $references = $pool->getConnectionForTable('sys_file_reference');
        foreach ([
            [1, $files['vorschau'], 1, 2],
            [1, $video->getUid(), 2, 1],
            [1, $files['innenhof'], 4, 0],
            [3, $video->getUid(), 1, 0],
        ] as [$newsUid, $fileUid, $sorting, $visibility]) {
            $references->insert('sys_file_reference', [
                'pid' => 1, 'uid_local' => $fileUid, 'uid_foreign' => $newsUid, 'sorting_foreign' => $sorting,
                'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'fal_media', 'showinpreview' => $visibility,
                'title' => $fileUid === $video->getUid() ? 'Rundgang' : '',
                'description' => $fileUid === $video->getUid() ? 'Ein Rundgang durch das Rathaus.' : '',
            ]);
        }
        $references->insert('sys_file_reference', [
            'pid' => 1, 'uid_local' => $files['rathaus'], 'uid_foreign' => 1,
            'tablenames' => 'tx_news_domain_model_news', 'fieldname' => 'fal_media', 'showinpreview' => 0, 'sorting_foreign' => 3,
            'alternative' => 'Rathausfassade', 'description' => 'Das Rathaus am Markt.',
            'tx_kernux_longdesc' => 'Der Eingang liegt links neben der Uhr.',
        ]);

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
            plugin.tx_news_pi1.settings {
                startingpoint = 1
                detailPid = 2
                backPid = 1
            }
            TS);

        $overview = $this->render('/');
        $detailUrl = $overview->evaluate('string(//main//a[normalize-space(.)="Rathaus öffnet wieder"]/@href)');
        self::assertIsString($detailUrl);
        self::assertStringStartsWith('/meldung?', $detailUrl);
        $detail = $this->render($detailUrl);
        self::assertStringContainsString('Rathaus: Wiedereröffnung', self::xpathString($detail, 'string(//title)'));
        self::assertSame('Rathaus öffnet wieder', $detail->evaluate('string(//main//h1)'));
        self::assertSame('Verwaltung', $detail->evaluate('normalize-space(//article/header//li)'));
        self::assertSame('03.03.2026', $detail->evaluate('string(//article/header//time)'));
        self::assertStringStartsWith('2026-03-03T', self::xpathString($detail, 'string(//article/header//time/@datetime)'));
        self::assertSame(2.0, $detail->evaluate('count(//div[contains(@class, "kernt3-news-detail__lead")]/p)'));
        self::assertSame('Absatz', $detail->evaluate('string(//article/header//strong)'));
        self::assertSame('Rathausfassade', $detail->evaluate('string(//article/figure/img/@alt)'));
        self::assertSame(1.0, $detail->evaluate('count(//article/figure/img)'));
        self::assertNotSame('', $detail->evaluate('string(//article/figure/img/@srcset)'));
        self::assertStringContainsString('Das Rathaus am Markt.', self::xpathString($detail, 'string(//article/figure/figcaption)'));
        $descriptionId = self::xpathString($detail, 'string(//article/figure/img/@aria-describedby)');
        self::assertNotSame('', $descriptionId);
        self::assertSame('Der Eingang liegt links neben der Uhr.', $detail->evaluate('normalize-space(//div[@id="' . $descriptionId . '"])'));
        self::assertVideoPlayer($detail);
        self::assertSame('/', $detail->evaluate('string(//article//a[normalize-space(.)="Alle Meldungen"]/@href)'));
        // kern_ux's own labels: news ships no German, so its keys stay English without a language pack.
        self::assertSame('Schlagworte', $detail->evaluate('normalize-space((//article/dl//dt)[1])'));
        self::assertSame('Rathaus', $detail->evaluate('normalize-space((//article/dl//dd)[1])'));
        self::assertSame('Verfasst von', $detail->evaluate('normalize-space((//article/dl//dt)[2])'));
        self::assertSame('Stadtverwaltung', $detail->evaluate('normalize-space((//article/dl//dd)[2])'));
        self::assertSame('Weitere Meldungen zum Thema', $detail->evaluate('string(//article/section/h2)'));
        self::assertSame('/', $detail->evaluate('string(//article/footer/a[normalize-space(.)="Zurück zur Meldungsübersicht"]/@href)'));
        $relatedUrl = $detail->evaluate('string(//article/section//h3/a[normalize-space(.)="Termin buchen"]/@href)');
        self::assertIsString($relatedUrl);
        self::assertStringStartsWith('/meldung?', $relatedUrl);
        $related = $this->render($relatedUrl);
        self::assertSame('Termin buchen', $related->evaluate('string(//main//h1)'));
        // The article's own media and facts; the related card may bring a preview image.
        self::assertSame(0.0, $related->evaluate('count(//main//article/figure | //main//article/dl)'));
        self::assertSame('Rathaus öffnet wieder', $related->evaluate('string(//article/section//h3/a)'));

        $videoOnlyUrl = self::xpathString($overview, 'string(//main//a[normalize-space(.)="Rundgang im Video"]/@href)');
        self::assertStringStartsWith('/meldung?', $videoOnlyUrl);
        $videoOnly = $this->render($videoOnlyUrl);
        self::assertSame(0.0, $videoOnly->evaluate('count(//article/figure/img)'));
        self::assertVideoPlayer($videoOnly);
    }

    private static function assertVideoPlayer(\DOMXPath $dom): void
    {
        self::assertSame(1.0, $dom->evaluate('count(//article//video[@controls and not(@autoplay)])'));
        self::assertStringEndsWith('/rundgang.mp4', self::xpathString($dom, 'string(//article//video/@src)'));
        self::assertSame('Rundgang', $dom->evaluate('string(//article/figure[.//video]/figcaption/p[1])'));
        self::assertSame('Ein Rundgang durch das Rathaus.', $dom->evaluate('string(//article/figure[.//video]/figcaption/p[2])'));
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
