<?php

declare(strict_types=1);

namespace BalatD\KernUx\Theme;

/**
 * The result of building a theme: the stylesheet and everything that was left out of it.
 */
final readonly class ThemeStylesheet
{
    /**
     * @param list<string> $warnings One line per rejected entry or contrast problem.
     */
    public function __construct(
        public string $css,
        public array $warnings,
    ) {}

    /**
     * True when there is nothing to serve, which is the normal case for a site that does
     * not theme: no file is written and no stylesheet is linked.
     */
    public function isEmpty(): bool
    {
        return $this->css === '';
    }
}
