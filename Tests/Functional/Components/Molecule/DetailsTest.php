<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Functional\Components\Molecule;

use BalatD\KernUx\Tests\Functional\Components\AbstractComponentTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The details molecule, KERN's 2.9.0 disclosure component.
 *
 * details/summary brings the expanded state, the keyboard operation and the screen
 * reader announcement with it. Browser find-in-page behaviour inside a closed details
 * element is browser-dependent and cannot be relied on. A hand-built div with
 * aria-expanded gets none of that, and is the shape this component exists to avoid - so
 * the element names are the contract here, not an implementation detail.
 */
final class DetailsTest extends AbstractComponentTestCase
{
    #[Test]
    public function rendersANativeDisclosure(): void
    {
        $rendered = $this->renderSource('<k:molecule.details title="Frage">Antwort</k:molecule.details>');

        self::assertSame(
            '<details class="kern-details"><summary class="kern-details__header">'
            . '<span class="kern-title">Frage</span></summary>'
            . '<section class="kern-details__body">Antwort</section></details>',
            $rendered,
        );
        self::assertNoStrayWhitespace($rendered);
    }

    #[Test]
    public function writesNoAriaExpandedOfItsOwn(): void
    {
        $rendered = $this->renderSource('<k:molecule.details title="Frage">Antwort</k:molecule.details>');

        // summary carries the state natively. A hand-written aria-expanded goes stale
        // the moment the user toggles it, because nothing here updates it.
        self::assertStringNotContainsString('aria-expanded', $rendered);
    }

    #[Test]
    public function opensWhenAsked(): void
    {
        $rendered = $this->renderSource(
            '<k:molecule.details title="Frage" open="{true}">Antwort</k:molecule.details>',
        );

        // The full markup is asserted in rendersANativeDisclosure(); here the optional
        // `open` attribute changes the opening tag, so an exact match would be a branch test.
        self::assertStringContainsString('<details class="kern-details" open>', $rendered);
        self::assertNoStrayWhitespace($rendered);
    }

    #[Test]
    public function carriesAnIdWhenOneIsGiven(): void
    {
        $rendered = $this->renderSource(
            '<k:molecule.details title="Frage" id="d1">Antwort</k:molecule.details>',
        );

        // The full markup is asserted in rendersANativeDisclosure(); here the optional
        // `id` attribute changes the opening tag, so an exact match would be a branch test.
        self::assertStringContainsString('<details class="kern-details" id="d1">', $rendered);
        self::assertNoStrayWhitespace($rendered);
    }

    #[Test]
    public function keepsTheTitleInAKernTitleSpan(): void
    {
        $rendered = $this->renderSource('<k:molecule.details title="Frage">Antwort</k:molecule.details>');

        // KERN styles the summary text through `.kern-details__header .kern-title`, so
        // text placed straight into the summary inherits the surrounding context instead.
        self::assertStringContainsString('<span class="kern-title">Frage</span>', $rendered);
    }
}
