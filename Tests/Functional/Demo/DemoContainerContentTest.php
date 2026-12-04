<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Demo;

use BalatD\KernUx\Demo\DemoContentInstaller;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The column layouts page of the demo, installed only where b13/container is loaded.
 *
 * Rendered rather than counted: a child only lands in its column when the DataHandler
 * accepted its tx_container_parent and colPos together, and a child it attached to the
 * page instead would render below the grid without an error.
 */
final class DemoContainerContentTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = [
        'friendsoftypo3/content-blocks',
        'b13/container',
        'balatd/kern-ux',
    ];

    #[Test]
    #[RequiresPhpExtension('gd')]
    public function placesEveryLayoutWithItsChildrenInTheirColumns(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/DefaultStorage.csv');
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

        $installer = $this->get(DemoContentInstaller::class);
        self::assertInstanceOf(DemoContentInstaller::class, $installer);
        $installer->install(1);

        self::assertSame(5, self::countRows("CType LIKE 'kernux_container_%'"));
        self::assertSame(13, self::countRows('tx_container_parent > 0'));

        $page = $this->render('/kern-ux-demo/elemente/spaltenlayouts');
        self::assertSame(5.0, $page->evaluate('count(//main//div[@class="kern-grid kern-gap-lg"])'));
        self::assertSame(1.0, $page->evaluate('count(//main//div[contains(@class, "kern-col-8-lg")]//h3[.="Unterlagen für den Personalausweis"])'));
        self::assertSame(1.0, $page->evaluate('count(//main//div[contains(@class, "kern-col-3-lg")]//h3[.="Freitag"])'));
        self::assertSame(1.0, $page->evaluate('count(//main//h3[.="Bürgerbüro"])'), 'Rendered in its column only, not again on the page.');
    }

    private static function countRows(string $where): int
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('tt_content');

        $count = $connection->executeQuery("SELECT COUNT(*) FROM tt_content WHERE deleted = 0 AND {$where}")->fetchOne();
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
