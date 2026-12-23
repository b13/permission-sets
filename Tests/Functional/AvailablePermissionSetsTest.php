<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-extension "permission-sets" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\PermissionSets\Tests\Functional;

use B13\PermissionSets\AvailablePermissionSets;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaSelectItems;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class AvailablePermissionSetsTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'permission_sets',
        'permission_sets_examples',
    ];

    #[Test]
    public function backendGroupSelectorKeepsValidAndBrokenSets(): void
    {
        $tcaSelectItms = $this->getMockBuilder(TcaSelectItems::class)->disableOriginalConstructor()->getMock();
        $availablePermissionSets = GeneralUtility::makeInstance(AvailablePermissionSets::class);
        $params = ['items' => []];
        $availablePermissionSets->backendGroupSelector($params, $tcaSelectItms);
        $labels = array_column($params['items'], 'label', 'value');
        self::assertSame('Enable all available modules in "web"', $labels['b13/permission-sets/all_web_modules']);
        self::assertStringContainsString('Cannot be loaded', $labels['b13/permission-sets-examples/missing-label']);
    }
}
