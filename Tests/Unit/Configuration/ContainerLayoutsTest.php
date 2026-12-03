<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Keeps the container registry, the TypoScript and the language files in step.
 *
 * The three are written by hand in different formats, and a layout missing from one of
 * them fails quietly: no CType rendering, or a label the editor sees as a raw key.
 */
final class ContainerLayoutsTest extends UnitTestCase
{
    private const ROOT = __DIR__ . '/../../..';

    /**
     * @return array<string, array{columns: int, icon: string}>
     */
    private static function layouts(): array
    {
        /** @var array<string, array{columns: int, icon: string}> $layouts */
        $layouts = require self::ROOT . '/Configuration/Container/Layouts.php';

        return $layouts;
    }

    #[Test]
    public function everyLayoutHasBetweenTwoAndFourColumns(): void
    {
        self::assertNotSame([], self::layouts());
        foreach (self::layouts() as $name => $definition) {
            self::assertGreaterThanOrEqual(2, $definition['columns'], $name);
            self::assertLessThanOrEqual(4, $definition['columns'], $name . ': the template knows four slots.');
        }
    }

    #[Test]
    public function everyLayoutHasATypoScriptObjectNamingIt(): void
    {
        $typoscript = (string)file_get_contents(self::ROOT . '/Configuration/TypoScript/Container.typoscript');
        foreach (array_keys(self::layouts()) as $name) {
            $cType = 'kernux_container_' . str_replace('-', '_', $name);
            self::assertStringContainsString("tt_content.{$cType} <", $typoscript, "No rendering for {$cType}.");
            self::assertStringContainsString("layout.value = {$name}", $typoscript, "{$cType} hands over the wrong layout name.");
        }
    }

    #[Test]
    public function everyLayoutIsKnownToTheComponent(): void
    {
        $component = (string)file_get_contents(self::ROOT . '/Resources/Private/Components/Organism/ContainerGrid/ContainerGrid.html');
        foreach (array_keys(self::layouts()) as $name) {
            // The 50/50 split is the defaultCase and so has no case of its own.
            if ($name === '2col-50-50') {
                continue;
            }
            self::assertStringContainsString("value=\"{$name}\"", $component, "{$name} falls through to the default.");
        }
    }

    #[Test]
    public function everyLayoutAndColumnHasALabel(): void
    {
        $labels = (string)file_get_contents(self::ROOT . '/Resources/Private/Language/locallang_be.xlf');
        $ids = ['container.column1', 'container.column2', 'container.column3', 'container.column4'];
        foreach (array_keys(self::layouts()) as $name) {
            $ids[] = "container.{$name}.title";
            $ids[] = "container.{$name}.description";
        }
        foreach ($ids as $id) {
            self::assertStringContainsString("<trans-unit id=\"{$id}\">", $labels, "Missing label {$id}.");
        }
    }

    #[Test]
    public function theColumnPositionsStayClearOfThePageColumns(): void
    {
        $registration = (string)file_get_contents(self::ROOT . '/Configuration/TCA/Overrides/tt_content_container.php');
        self::assertStringContainsString("'colPos' => 100 + ", $registration);
    }
}
