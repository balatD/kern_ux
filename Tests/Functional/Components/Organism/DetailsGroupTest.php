<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Components\Organism;

use BalatD\KernUx\Tests\Functional\Components\AbstractComponentTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The details group, introduced in KERN 2.9.0 to space related disclosures.
 *
 * The wrapper carries KERN's own kern-details-group class and nothing else; each
 * nested details element remains an independent disclosure control.
 */
final class DetailsGroupTest extends AbstractComponentTestCase
{
    #[Test]
    public function wrapsDetailsInKernDetailsGroup(): void
    {
        $rendered = $this->renderSource(
            '<k:organism.detailsGroup><k:molecule.details title="Erste">Inhalt 1</k:molecule.details>'
            . '<k:molecule.details title="Zweite">Inhalt 2</k:molecule.details></k:organism.detailsGroup>',
        );

        self::assertSame(
            '<div class="kern-details-group">'
            . '<details class="kern-details"><summary class="kern-details__header">'
            . '<span class="kern-title">Erste</span></summary>'
            . '<section class="kern-details__body">Inhalt 1</section></details>'
            . '<details class="kern-details"><summary class="kern-details__header">'
            . '<span class="kern-title">Zweite</span></summary>'
            . '<section class="kern-details__body">Inhalt 2</section></details>'
            . '</div>',
            $rendered,
        );
        self::assertNoStrayWhitespace($rendered);
    }
}
