<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Components\Organism;

use BalatD\KernUx\Tests\Functional\Components\AbstractComponentTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ContainerGridTest extends AbstractComponentTestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function layouts(): array
    {
        return [
            '2col-50-50' => ['2col-50-50', ['kern-col-6-lg', 'kern-col-6-lg']],
            '2col-66-33' => ['2col-66-33', ['kern-col-8-lg', 'kern-col-4-lg']],
            '2col-33-66' => ['2col-33-66', ['kern-col-4-lg', 'kern-col-8-lg']],
            '3col' => ['3col', ['kern-col-4-lg', 'kern-col-4-lg', 'kern-col-4-lg']],
            '4col' => ['4col', ['kern-col-3-lg', 'kern-col-3-lg', 'kern-col-3-lg', 'kern-col-3-lg']],
        ];
    }

    /**
     * @param list<string> $largeSpans
     */
    #[Test]
    #[DataProvider('layouts')]
    public function everyLayoutRendersItsColumnsOnTheKernGrid(string $layout, array $largeSpans): void
    {
        $rendered = $this->renderSource(self::source($layout));

        self::assertStringStartsWith('<div class="kern-grid kern-gap-lg">', $rendered);
        self::assertSame(count($largeSpans), substr_count($rendered, 'kern-col-12'), 'Column count.');
        foreach ($largeSpans as $index => $span) {
            self::assertStringContainsString("SLOT{$index}", $rendered, 'Slot content reaches its column.');
            self::assertSame(
                $span,
                self::largeSpanOf($rendered, $index),
                "Column {$index} of {$layout} spans the wrong width.",
            );
        }
        self::assertNoStrayWhitespace($rendered);
    }

    #[Test]
    public function anUnknownLayoutFallsBackToTwoEqualColumns(): void
    {
        $rendered = $this->renderSource(self::source('nonsense'));

        self::assertSame(2, substr_count($rendered, 'kern-col-12'));
        self::assertStringContainsString('kern-col-6-lg', $rendered);
    }

    #[Test]
    public function aLayoutRendersOnlyAsManyColumnsAsItHas(): void
    {
        $rendered = $this->renderSource(self::source('2col-50-50'));

        self::assertStringNotContainsString('SLOT2', $rendered, 'The third slot must not be emitted.');
        self::assertStringNotContainsString('SLOT3', $rendered, 'The fourth slot must not be emitted.');
    }

    #[Test]
    public function anEmptyColumnStillOccupiesItsPlace(): void
    {
        $rendered = $this->renderSource(
            '<k:organism.containerGrid layout="2col-66-33"><f:fragment name="col1"></f:fragment>'
            . '<f:fragment name="col2">X</f:fragment></k:organism.containerGrid>',
        );

        self::assertSame(2, substr_count($rendered, 'kern-col-12'));
    }

    #[Test]
    public function theContentElementTemplateFillsColumnsFromTheProcessedChildren(): void
    {
        $template = dirname(__DIR__, 4) . '/Resources/Private/Templates/ContentElements/Container.html';
        self::assertFileExists($template);

        $rendered = $this->renderSource((string)file_get_contents($template), [
            'layout' => '3col',
            'data' => ['uid' => 7, 'header' => '', 'header_layout' => '0', 'space_before_class' => '', 'space_after_class' => ''],
            'children_101' => [['renderedContent' => '<p>one</p>'], ['renderedContent' => '<p>two</p>']],
            'children_102' => [['renderedContent' => '<p>three</p>']],
            'children_103' => [],
        ]);

        self::assertSame(3, substr_count($rendered, 'kern-col-12'));
        self::assertStringContainsString('<p>one</p><p>two</p>', $rendered, 'Children of one column stay together, unescaped.');
        self::assertStringContainsString('<p>three</p>', $rendered);
        self::assertStringContainsString('kernt3-content', $rendered, 'Wrapped in the shared section.');
    }

    private static function source(string $layout): string
    {
        $fragments = '';
        foreach (range(0, 3) as $index) {
            $slot = $index + 1;
            $fragments .= "<f:fragment name=\"col{$slot}\">SLOT{$index}</f:fragment>";
        }

        return "<k:organism.containerGrid layout=\"{$layout}\">{$fragments}</k:organism.containerGrid>";
    }

    private static function largeSpanOf(string $rendered, int $index): string
    {
        preg_match_all('/kern-col-\d+-lg/', $rendered, $matches);

        return $matches[0][$index] ?? '';
    }
}
