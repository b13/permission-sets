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

use B13\PermissionSets\PermissionSet;
use B13\PermissionSets\PermissionSetRegistry;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class PermissionSetRegistryTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'permission_sets',
        'permission_sets_examples',
    ];

    #[Test]
    public function loadsPermissionSetsFromExampleExtension(): void
    {
        $parmissionSetRegistry = GeneralUtility::makeInstance(PermissionSetRegistry::class);
        self::assertTrue($parmissionSetRegistry->has('b13/permission-sets-examples/read-page-title'));
    }

    #[Test]
    public function skipsPermissionSetsWithoutLabel(): void
    {
        $permissionSetRegistry = GeneralUtility::makeInstance(PermissionSetRegistry::class);
        self::assertFalse($permissionSetRegistry->has('b13/permission-sets-examples/missing-label'));
        self::assertTrue($permissionSetRegistry->isInvalid('b13/permission-sets-examples/missing-label'));
    }

    #[Test]
    public function skipsPermissionSetsWithInvalidYaml(): void
    {
        $permissionSetRegistry = GeneralUtility::makeInstance(PermissionSetRegistry::class);
        self::assertFalse($permissionSetRegistry->has('b13/permission-sets-examples/invalid-yaml'));
        self::assertTrue($permissionSetRegistry->isInvalid('b13/permission-sets-examples/invalid-yaml'));
    }

    #[Test]
    public function skipsPermissionSetsWithBrokenImport(): void
    {
        $permissionSetRegistry = GeneralUtility::makeInstance(PermissionSetRegistry::class);
        self::assertFalse($permissionSetRegistry->has('b13/permission-sets-examples/broken-import'));
        self::assertTrue($permissionSetRegistry->isInvalid('b13/permission-sets-examples/broken-import'));
    }

    #[Test]
    public function skipsPermissionSetsWithWrongTypes(): void
    {
        $permissionSetRegistry = GeneralUtility::makeInstance(PermissionSetRegistry::class);
        self::assertFalse($permissionSetRegistry->has('b13/permission-sets-examples/wrong-types'));
        self::assertTrue($permissionSetRegistry->isInvalid('b13/permission-sets-examples/wrong-types'));
    }

    #[Test]
    public function findsOptionsWithWrongTypes(): void
    {
        self::assertSame([], PermissionSet::findInvalidOptions([
            'settings' => null,
            'languages' => [],
            'files' => 'readFile, writeFile',
            'sites' => ['main', 13],
            'modules' => ['web_layout' => true, 'web' => '*', 'user' => ['user_setup'], 'site' => null],
            'resources' => ['pages' => null, 'tt_content' => ['types' => ['text'], 'fields' => '*']],
        ]));
        self::assertSame(
            ['settings', 'languages', 'modules.web', 'custom_options.a', 'resources.pages', 'resources.tt_content.fields'],
            PermissionSet::findInvalidOptions([
                'settings' => 'options.saveDocNew = 0',
                'languages' => '',
                'modules' => ['web' => ['web_list' => true]],
                'custom_options' => ['a' => 1.5],
                'resources' => ['pages' => '*', 'tt_content' => ['fields' => ['title' => true]]],
            ])
        );
    }
}
