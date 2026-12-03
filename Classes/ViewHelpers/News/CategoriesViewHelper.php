<?php

declare(strict_types=1);

namespace BalatD\KernUx\ViewHelpers\News;

use GeorgRinger\News\Domain\Model\Category;
use GeorgRinger\News\Domain\Repository\CategoryRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Builds the category list for the news filter bar.
 *
 * The list controller does not assign categories, so this fetches the category
 * tree from the news storage pages using news's own CategoryRepository. The
 * result is flattened to a list the template can render horizontally.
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

        $container = GeneralUtility::getContainer();
        // PageRepository is often inlined in the compiled container, so it is
        // instantiated directly with its constructor argument instead of get().
        $pageRepository = GeneralUtility::makeInstance(
            PageRepository::class,
            GeneralUtility::makeInstance(Context::class),
        );
        /** @var CategoryRepository $categoryRepository */
        $categoryRepository = $container->get(CategoryRepository::class);

        $startingPoint = is_string($settings['startingpoint'] ?? null) ? $settings['startingpoint'] : '';
        $recursiveValue = $settings['recursive'] ?? 0;
        $recursive = (int)(is_scalar($recursiveValue) ? $recursiveValue : 0);
        $pids = $pageRepository->getPageIdsRecursive(
            GeneralUtility::intExplode(',', $startingPoint, true),
            $recursive,
        );

        if ($pids === []) {
            return [];
        }

        $categories = [];
        $seen = [];
        foreach ($pids as $pid) {
            foreach ($categoryRepository->findParentCategoriesByPid($pid) as $category) {
                $this->appendCategory($category, $categories, $seen, $categoryRepository);
            }
        }

        return $categories;
    }

    /**
     * @param list<array{uid: int, title: string}> $categories
     * @param array<int, true> $seen
     */
    private function appendCategory(
        Category $category,
        array &$categories,
        array &$seen,
        CategoryRepository $repository,
    ): void {
        $uid = (int)$category->getUid();
        if (isset($seen[$uid])) {
            return;
        }
        $seen[$uid] = true;
        $categories[] = [
            'uid' => $uid,
            'title' => (string)$category->getTitle(),
        ];

        foreach ($repository->findChildren($uid) as $child) {
            $this->appendCategory($child, $categories, $seen, $repository);
        }
    }
}
