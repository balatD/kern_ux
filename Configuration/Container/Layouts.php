<?php

declare(strict_types=1);

/**
 * The container layouts this extension offers, keyed by layout name.
 *
 * The name is what Organism/ContainerGrid takes as its `layout` argument, and the CType
 * is derived from it (kernux_container_ + name with dashes as underscores). One list,
 * read by the TCA registration and the tests, so a
 * layout cannot be registered without a component spelling for it: the functional test
 * renders each entry and compares the column count.
 *
 * colPos starts at 101 so it can never collide with the four fixed page columns
 * (0 main, 1 hero, 2 aside, 3 teaser) that backend layouts use.
 *
 * @return array<string, array{columns: int, icon: string}>
 */
return [
    '2col-50-50' => ['columns' => 2, 'icon' => 'container-2col'],
    '2col-66-33' => ['columns' => 2, 'icon' => 'container-2col-right'],
    '2col-33-66' => ['columns' => 2, 'icon' => 'container-2col-left'],
    '3col' => ['columns' => 3, 'icon' => 'container-3col'],
    '4col' => ['columns' => 4, 'icon' => 'container-4col'],
];
