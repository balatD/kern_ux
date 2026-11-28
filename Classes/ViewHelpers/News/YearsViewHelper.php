<?php

declare(strict_types=1);

namespace BalatD\KernUx\ViewHelpers\News;

use GeorgRinger\News\Domain\Repository\NewsRepository;
use GeorgRinger\News\Service\NewsDemandFactory;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Builds the year/month list for the news filter bar.
 *
 * The list controller does not assign years, so this queries news's own
 * NewsRepository.countByDate() through a demand object built from the plugin
 * settings. News services are private, so they are fetched from the DI container.
 */
final class YearsViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('settings', 'array', 'News plugin settings.', true);
    }

    /**
     * @return array<array<string, mixed>>
     */
    public function render(): array
    {
        $settings = $this->arguments['settings'] ?? null;
        if (!is_array($settings)) {
            return [];
        }

        $container = GeneralUtility::getContainer();
        // NewsDemandFactory is a private service that gets inlined in the compiled
        // container, so it is instantiated directly with its constructor argument.
        $demand = GeneralUtility::makeInstance(
            NewsDemandFactory::class,
            GeneralUtility::getContainer()->get(EventDispatcherInterface::class),
        )->create($settings);
        /** @var NewsRepository $newsRepository */
        $newsRepository = $container->get(NewsRepository::class);
        $counts = (array)$newsRepository->countByDate($demand);
        $single = $this->toArray($counts['single'] ?? []);

        $years = [];
        foreach ($single as $year => $months) {
            // @phpstan-ignore function.alreadyNarrowedType
            if (!is_scalar($year) || !is_array($months)) {
                continue;
            }
            $monthCounts = [];
            foreach ($months as $month => $count) {
                // @phpstan-ignore function.alreadyNarrowedType
                if (is_scalar($month) && is_scalar($count)) {
                    $monthCounts[(string)$month] = (int)$count;
                }
            }
            $years[] = [
                'year' => (int)$year,
                'count' => array_sum($monthCounts),
                'months' => $monthCounts,
            ];
        }

        usort($years, static fn(array $a, array $b): int => $b['year'] <=> $a['year']);

        return $years;
    }

    /**
     * @return array<mixed>
     */
    private function toArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
