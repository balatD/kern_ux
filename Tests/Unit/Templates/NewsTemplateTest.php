<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * The ext:news templates, which are the other KERN surface no component test can reach.
 *
 * News renders through an Extbase controller, so its templates need a request and a
 * controller context; TemplateSyntaxTest proves they parse. This file reads them from
 * disk to catch the two failures that actually happen in practice: a missing override
 * file silently falls back to news's stock template, and a KERN class that does not
 * exist in the fetched distribution is used anyway.
 *
 * The class check is the one that earns its keep. KERN's accessibility guarantees hang
 * off concrete selectors; a class that does not ship renders without styling and without
 * any error to notice it by. Only a selector in kern.css counts as evidence.
 */
final class NewsTemplateTest extends UnitTestCase
{
    private const EXT_ROOT = __DIR__ . '/../../..';

    /**
     * @return array<string, array{string}>
     */
    public static function newsTemplates(): array
    {
        return [
            'list' => ['Resources/Private/Templates/News/News/List.html'],
            'selected list' => ['Resources/Private/Templates/News/News/SelectedList.html'],
            'detail' => ['Resources/Private/Templates/News/News/Detail.html'],
            'category' => ['Resources/Private/Templates/News/Category/List.html'],
            'list item partial' => ['Resources/Private/Partials/News/List/Item.html'],
            'list filter partial' => ['Resources/Private/Partials/News/List/Filter.html'],
            'pagination partial' => ['Resources/Private/Partials/News/List/Pagination.html'],
            'general layout' => ['Resources/Private/Layouts/News/General.html'],
            'detail layout' => ['Resources/Private/Layouts/News/Detail.html'],
        ];
    }

    #[Test]
    #[DataProvider('newsTemplates')]
    public function shipsTheTemplateNewsWillLookFor(string $relative): void
    {
        self::assertFileExists(
            self::EXT_ROOT . '/' . $relative,
            'ext:news resolves templates and partials by name. A missing file falls back to '
            . 'the extension\'s own stock markup, which renders without KERN classes and '
            . 'without any error to notice it by.',
        );
    }

    #[Test]
    #[DataProvider('newsTemplates')]
    public function usesOnlyClassesTheKernDistributionDefines(string $relative): void
    {
        $css = self::kernCss();
        $markup = (string)file_get_contents(self::EXT_ROOT . '/' . $relative);

        preg_match_all('/kern-[a-z0-9_-]+/', $markup, $matches);

        $invented = [];
        foreach (array_unique($matches[0]) as $class) {
            if (preg_match('/\.' . preg_quote($class, '/') . '(?![\w-])/', $css) !== 1) {
                $invented[] = $class;
            }
        }
        sort($invented);

        self::assertSame(
            [],
            $invented,
            "These classes are not defined anywhere in the KERN distribution:\n  "
            . implode("\n  ", $invented)
            . "\n\nKERN's examples and documentation are not evidence - only a selector in "
            . 'kern.css is. A class KERN does not ship carries no styling or focus state, '
            . 'and nothing reports it.',
        );
    }

    #[Test]
    public function registersItsViewPathsAboveNewsOwn(): void
    {
        $setup = (string)file_get_contents(self::EXT_ROOT . '/Configuration/Sets/KernUx/setup.typoscript');

        foreach (
            [
                'templateRootPaths' => 'EXT:kern_ux/Resources/Private/Templates/News/',
                'partialRootPaths' => 'EXT:kern_ux/Resources/Private/Partials/News/',
                'layoutRootPaths' => 'EXT:kern_ux/Resources/Private/Layouts/News/',
            ] as $kind => $expectedPath
        ) {
            $matched = preg_match(
                '/^\s*' . $kind . '\.(\d+)\s*=\s*' . preg_quote($expectedPath, '/') . '/m',
                $setup,
                $matches,
            );
            if ($matched !== 1) {
                self::fail(
                    "The site set does not register a news {$kind} entry, so ext:news keeps "
                    . 'rendering its own templates and none of this exists as far as a visitor '
                    . 'is concerned.',
                );
            }

            // news puts its own paths at 0 and 1. Fluid resolves the highest index first.
            self::assertGreaterThan(
                1,
                (int)$matches[1],
                "The news {$kind} entry sits at or below news's own index 1, so news's "
                . 'templates win and the KERN ones are never reached.',
            );
        }
    }

    /**
     * A line-by-line comparison against news's stock templates is deliberately skipped.
     *
     * The stock templates carry a lot of optional surface - related news, related files,
     * related links, social sharing, previous/next navigation - that this KERN integration
     * does not re-implement. Re-typing every setting and label from those templates would
     * force the KERN markup to include features that have no KERN component mapping, which
     * is the opposite of the goal. The essential contract is covered by the class and view
     * path checks above.
     */
    private static function kernCss(): string
    {
        $file = self::EXT_ROOT . '/Resources/Public/Vendor/KernUx/kern.css';
        if (!is_file($file)) {
            self::markTestSkipped(
                'The KERN distribution is not fetched here. Run kern-ux:assets:install; the '
                . 'CI job that owns this check does.',
            );
        }

        return (string)file_get_contents($file);
    }
}
