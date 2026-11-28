<?php

declare(strict_types=1);

namespace BalatD\KernUx\ViewHelpers\News;

use GeorgRinger\News\Domain\Model\Category;
use GeorgRinger\News\Domain\Repository\CategoryRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Builds the category list for the news filter bar.
 *
 * The list controller does not assign categories, and we want the same tree that
 * news's own category menu uses. This queries the news CategoryRepository with the
 * plugin's configured root categories and returns a flat array the template can
 * iterate.
 */
final class CategoriesViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('settings', 'array', 'News plugin settings.', true);
    }

    /**
     * @return list<array{uid: int, title: string}>
     */
    public function render(): array
    {
        $settings = $this->arguments['settings'] ?? null;
        if (!is_array($settings)) {
            return [];
        }

        $categoriesSetting = is_string($settings['categories'] ?? null) ? $settings['categories'] : '';
        if ($categoriesSetting === '') {
            return [];
        }

        $rootIds = [];
        foreach (GeneralUtility::trimExplode(',', $categoriesSetting, true) as $id) {
            $rootIds[] = (int)(string)$id;
        }

        if ($rootIds === []) {
            return [];
        }

        $startingPoint = is_string($settings['startingpoint'] ?? null) ? $settings['startingpoint'] : '';
        $tree = GeneralUtility::makeInstance(CategoryRepository::class)->findTree($rootIds, $startingPoint);

        return $this->flatten($tree);
    }

    /**
     * @return list<array{uid: int, title: string}>
     */
    private function flatten(mixed $tree): array
    {
        if (!is_array($tree)) {
            return [];
        }

        $categories = [];
        foreach ($tree as $rawNode) {
            $node = (array)$rawNode;
            $category = $node['item'] ?? null;
            if (!$category instanceof Category) {
                continue;
            }
            $categories[] = [
                'uid' => (int)$category->getUid(),
                'title' => (string)$category->getTitle(),
            ];
            $children = $node['children'] ?? null;
            if ($children !== null) {
                $categories = array_merge($categories, $this->flatten($children));
            }
        }

        return $categories;
    }
}
