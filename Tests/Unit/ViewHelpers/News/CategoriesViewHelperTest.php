<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\ViewHelpers\News;

use BalatD\KernUx\ViewHelpers\News\CategoriesViewHelper;
use GeorgRinger\News\Domain\Model\Category;
use GeorgRinger\News\Domain\Repository\CategoryRepository;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class CategoriesViewHelperTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    #[Test]
    public function returnsEmptyArrayWhenNoCategoriesAreConfigured(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects($this->never())->method('findTree');
        GeneralUtility::setSingletonInstance(CategoryRepository::class, $repository);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => []]);

        self::assertSame([], $subject->render());
    }

    #[Test]
    public function returnsEmptyArrayWhenCategoryListIsEmpty(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects($this->never())->method('findTree');
        GeneralUtility::setSingletonInstance(CategoryRepository::class, $repository);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => ['categories' => '']]);

        self::assertSame([], $subject->render());
    }

    #[Test]
    public function returnsFlatListFromCategoryTree(): void
    {
        $parent = $this->category(1, 'Politics');
        $child = $this->category(2, 'Local politics');

        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects($this->once())
            ->method('findTree')
            ->with([5], '10')
            ->willReturn([
                1 => [
                    'item' => $parent,
                    'children' => [
                        2 => ['item' => $child],
                    ],
                ],
            ]);
        GeneralUtility::setSingletonInstance(CategoryRepository::class, $repository);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => ['categories' => '5', 'startingpoint' => '10']]);

        self::assertSame(
            [
                ['uid' => 1, 'title' => 'Politics'],
                ['uid' => 2, 'title' => 'Local politics'],
            ],
            $subject->render(),
        );
    }

    private function category(int $uid, string $title): Category
    {
        $category = new Category();
        $category->setTitle($title);
        $category->_setProperty('uid', $uid);

        return $category;
    }
}
