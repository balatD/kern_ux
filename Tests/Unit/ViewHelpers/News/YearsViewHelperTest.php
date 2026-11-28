<?php

declare(strict_types=1);

namespace BalatD\KernUx\Tests\Unit\ViewHelpers\News;

use BalatD\KernUx\ViewHelpers\News\YearsViewHelper;
use GeorgRinger\News\Domain\Model\Dto\NewsDemand;
use GeorgRinger\News\Domain\Repository\NewsRepository;
use GeorgRinger\News\Service\NewsDemandFactory;
use PHPUnit\Framework\Attributes\Test;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class YearsViewHelperTest extends UnitTestCase
{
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
            GeneralUtility::setContainer(new YearsRejectingContainer());
        }
        parent::tearDown();
    }

    #[Test]
    public function returnsEmptyArrayWhenCountByDateFindsNothing(): void
    {
        $demand = new NewsDemand();
        $factory = $this->createMock(NewsDemandFactory::class);
        $factory->expects($this->once())->method('create')->with(['startingpoint' => '10'])->willReturn($demand);
        GeneralUtility::addInstance(NewsDemandFactory::class, $factory);

        $repository = $this->createMock(NewsRepository::class);
        $repository->expects($this->once())->method('countByDate')->with($demand)->willReturn([]);

        $this->setContainer([
            EventDispatcherInterface::class => self::createStub(EventDispatcherInterface::class),
            NewsRepository::class => $repository,
        ]);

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
        GeneralUtility::addInstance(NewsDemandFactory::class, $factory);

        $repository = $this->createMock(NewsRepository::class);
        $repository->expects($this->once())->method('countByDate')->with($demand)->willReturn([
            'single' => [
                '2024' => ['01' => 2, '02' => 1],
                '2025' => ['03' => 5],
            ],
        ]);

        $this->setContainer([
            EventDispatcherInterface::class => self::createStub(EventDispatcherInterface::class),
            NewsRepository::class => $repository,
        ]);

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
}

final class YearsRejectingContainer implements ContainerInterface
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
