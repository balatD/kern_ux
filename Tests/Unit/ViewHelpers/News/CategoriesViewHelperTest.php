<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\ViewHelpers\News;

use BalatD\KernUx\ViewHelpers\News\CategoriesViewHelper;
use GeorgRinger\News\Domain\Model\Category;
use GeorgRinger\News\Domain\Repository\CategoryRepository;
use PHPUnit\Framework\Attributes\Test;
use Psr\Container\ContainerInterface;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class CategoriesViewHelperTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private ?ContainerInterface $originalContainer = null;

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->originalContainer = GeneralUtility::getContainer();
        } catch (\LogicException) {
            $this->originalContainer = null;
        }
    }

    protected function tearDown(): void
    {
        if ($this->originalContainer !== null) {
            GeneralUtility::setContainer($this->originalContainer);
        } else {
            GeneralUtility::setContainer(new CategoriesRejectingContainer());
        }
        parent::tearDown();
    }

    #[Test]
    public function returnsEmptyArrayWhenNoStoragePagesAreConfigured(): void
    {
        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())->method('getPageIdsRecursive')->with([], 0)->willReturn([]);
        GeneralUtility::addInstance(PageRepository::class, $pageRepository);

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->expects($this->never())->method('findParentCategoriesByPid');

        $this->setContainer([CategoryRepository::class => $categoryRepository]);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => []]);

        self::assertSame([], $subject->render());
    }

    #[Test]
    public function returnsCategoriesFromResolvedStoragePages(): void
    {
        $parent = $this->category(1, 'Bürgerservice');
        $child = $this->category(2, 'Bürgerbeteiligung');

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())->method('getPageIdsRecursive')->with([10], 1)->willReturn([10, 11]);
        GeneralUtility::addInstance(PageRepository::class, $pageRepository);

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->expects($this->exactly(2))
            ->method('findParentCategoriesByPid')
            ->willReturnCallback(static fn(int $pid): array => $pid === 10 ? [$parent] : []);
        $categoryRepository->expects($this->exactly(2))
            ->method('findChildren')
            ->willReturnCallback(static fn(int $parent): array => $parent === 1 ? [$child] : []);

        $this->setContainer([CategoryRepository::class => $categoryRepository]);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => ['startingpoint' => '10', 'recursive' => '1']]);

        self::assertSame(
            [
                ['uid' => 1, 'title' => 'Bürgerservice'],
                ['uid' => 2, 'title' => 'Bürgerbeteiligung'],
            ],
            $subject->render(),
        );
    }

    #[Test]
    public function deduplicatesCategoriesAppearingUnderMultiplePages(): void
    {
        $category = $this->category(5, 'Politik');

        $pageRepository = $this->createMock(PageRepository::class);
        $pageRepository->expects($this->once())->method('getPageIdsRecursive')->willReturn([10, 11]);
        GeneralUtility::addInstance(PageRepository::class, $pageRepository);

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->expects($this->exactly(2))
            ->method('findParentCategoriesByPid')
            ->willReturn([$category]);
        $categoryRepository->expects($this->once())->method('findChildren')->with(5)->willReturn([]);

        $this->setContainer([CategoryRepository::class => $categoryRepository]);

        $subject = new CategoriesViewHelper();
        $subject->setArguments(['settings' => ['startingpoint' => '10']]);

        self::assertSame([['uid' => 5, 'title' => 'Politik']], $subject->render());
    }

    /**
     * @param array<string, object> $services
     */
    private function setContainer(array $services): void
    {
        $container = self::createStub(ContainerInterface::class);
        $container->method('get')->willReturnCallback(
            static function (string $id) use ($services): object {
                if (!isset($services[$id])) {
                    throw new \RuntimeException('Unexpected service ' . $id);
                }

                return $services[$id];
            },
        );
        GeneralUtility::setContainer($container);
    }

    private function category(int $uid, string $title): Category
    {
        $category = new Category();
        $category->setTitle($title);
        $category->_setProperty('uid', $uid);

        return $category;
    }
}

final class CategoriesRejectingContainer implements ContainerInterface
{
    public function get(string $id): never
    {
        throw new \RuntimeException('Unexpected service ' . $id);
    }

    public function has(string $id): bool
    {
        return false;
    }
}
