<?php

declare(strict_types=1);

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') or die();

// b13/container is a suggestion, not a requirement: without it the extension behaves
// exactly as before and registers no container CTypes. Not class_exists(): Registry
// autoloads from vendor/ even when the extension is not loaded, and then cannot be built.
if (!ExtensionManagementUtility::isLoaded('container')) {
    return;
}

$kernUxLanguageFile = 'LLL:EXT:kern_ux/Resources/Private/Language/locallang_be.xlf:';

/** @var array<string, array{columns: int, icon: string}> $kernUxLayouts */
$kernUxLayouts = require __DIR__ . '/../../Container/Layouts.php';

$kernUxRegistry = GeneralUtility::makeInstance(Registry::class);
foreach ($kernUxLayouts as $kernUxLayout => $kernUxDefinition) {
    $kernUxColumns = [];
    for ($kernUxIndex = 1; $kernUxIndex <= $kernUxDefinition['columns']; $kernUxIndex++) {
        $kernUxColumns[] = [
            'name' => $kernUxLanguageFile . 'container.column' . $kernUxIndex,
            'colPos' => 100 + $kernUxIndex,
        ];
    }

    $kernUxRegistry->configureContainer(
        (new ContainerConfiguration(
            'kernux_container_' . str_replace('-', '_', $kernUxLayout),
            $kernUxLanguageFile . 'container.' . $kernUxLayout . '.title',
            $kernUxLanguageFile . 'container.' . $kernUxLayout . '.description',
            [$kernUxColumns],
        ))
            ->setIcon($kernUxDefinition['icon'])
            ->setGroup('kern'),
    );
}
