<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\ViewHelpers\News;

use BalatD\KernUx\ViewHelpers\News\YearsViewHelper;
use GeorgRinger\News\Domain\Model\Dto\NewsDemand;
use GeorgRinger\News\Domain\Repository\NewsRepository;
use GeorgRinger\News\Service\NewsDemandFactory;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class YearsViewHelperTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    #[Test]
    public function returnsEmptyArrayWhenCountByDateFindsNothing(): void
    {
        $demand = new NewsDemand();
        $factory = $this->createMock(NewsDemandFactory::class);
        $factory->expects($this->once())->method('create')->with(['startingpoint' => '10'])->willReturn($demand);

        $repository = $this->createMock(NewsRepository::class);
        $repository->expects($this->once())->method('countByDate')->with($demand)->willReturn([]);

        GeneralUtility::addInstance(NewsDemandFactory::class, $factory);
        GeneralUtility::setSingletonInstance(NewsRepository::class, $repository);

        $subject = new YearsViewHelper();
        $subject->setArguments(['settings' => ['startingpoint' => '10']]);

        self::assertSame([], $subject->render());
    }

    #[Test]
    public function returnsYearsSortedDescendingWithCountsAndMonths(): void
    {
        $demand = new NewsDemand();
        $factory = $this->createMock(NewsDemandFactory::class);
        $factory->expects($this->once())->method('create')->with([])->willReturn($demand);

        $repository = $this->createMock(NewsRepository::class);
        $repository->expects($this->once())->method('countByDate')->with($demand)->willReturn([
            'single' => [
                '2024' => ['01' => 2, '02' => 1],
                '2025' => ['03' => 5],
            ],
        ]);

        GeneralUtility::addInstance(NewsDemandFactory::class, $factory);
        GeneralUtility::setSingletonInstance(NewsRepository::class, $repository);

        $subject = new YearsViewHelper();
        $subject->setArguments(['settings' => []]);

        self::assertSame(
            [
                [
                    'year' => 2025,
                    'count' => 5,
                    'months' => ['03' => 5],
                ],
                [
                    'year' => 2024,
                    'count' => 3,
                    'months' => ['01' => 2, '02' => 1],
                ],
            ],
            $subject->render(),
        );
    }
}
