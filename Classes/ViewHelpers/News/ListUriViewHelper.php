<?php

declare(strict_types=1);

namespace BalatD\KernUx\ViewHelpers\News;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;
use TYPO3\CMS\Extbase\Service\ExtensionService;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

#[Autoconfigure(public: true, shared: false)]
final class ListUriViewHelper extends AbstractViewHelper
{
    public function __construct(private readonly ExtensionService $extensionService) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('arguments', 'array', 'Replacement news list arguments. Omit for a reset.', false, []);
        $this->registerArgument('action', 'string', 'The news action the arguments are for.', false, 'list');
    }

    public function render(): string
    {
        $context = $this->renderingContext;
        $request = $context?->hasAttribute(ServerRequestInterface::class)
            ? $context->getAttribute(ServerRequestInterface::class)
            : null;
        if (!$request instanceof RequestInterface) {
            return '';
        }

        $plugin = $request->getPluginName();
        $namespace = $this->extensionService->getPluginNamespace($request->getControllerExtensionName(), $plugin);
        // Keep only route-mapped state, not the raw GET query. Exclude the whole news
        // namespace before Extbase adds the new arguments so omitted filters stay omitted.
        $builder = GeneralUtility::makeInstance(UriBuilder::class)
            ->reset()
            ->setRequest($request)
            ->setAddQueryString(true)
            ->setArgumentsToBeExcludedFromQueryString([$namespace, 'cHash']);
        $routing = $request->getAttribute('routing');
        if ($routing instanceof PageArguments) {
            $builder->setTargetPageUid($routing->getPageId());
        }
        $arguments = $this->arguments['arguments'] ?? null;
        $action = $this->arguments['action'] ?? null;

        return is_array($arguments) && $arguments !== []
            ? $builder->uriFor(is_string($action) ? $action : 'list', $arguments, pluginName: $plugin)
            : $builder->build();
    }
}
