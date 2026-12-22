<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-extension "permission-sets" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\PermissionSets\Discovery;

use B13\PermissionSets\PermissionSet;
use B13\PermissionSets\PermissionSetRegistry;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\Finder\Finder;
use TYPO3\CMS\Core\Configuration\Loader\YamlFileLoader;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Package\PackageManager;

/**
 * Finds all permission set files, creates DTOs out of it and adds them to the registry.
 *
 * Files that cannot be parsed or have no label are logged and registered as
 * invalid, so a broken file only affects the groups that use it.
 */
final class PermissionSetLocator implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    private PackageManager $packageManager;
    private YamlFileLoader $yamlFileLoader;

    public function __construct(PackageManager $packageManager, YamlFileLoader $yamlFileLoader)
    {
        $this->packageManager = $packageManager;
        $this->yamlFileLoader = $yamlFileLoader;
    }

    public function locate(PermissionSetRegistry $registry)
    {
        foreach ($this->packageManager->getActivePackages() as $package) {
            $this->addFromDirectory(
                $registry,
                $package->getPackagePath() . 'Configuration/PermissionSets',
                $package->getValueFromComposerManifest('name') . '/'
            );
        }
        // check for local information in config/permission-sets/*
        $this->addFromDirectory($registry, Environment::getConfigPath() . '/permission-sets', '');
    }

    private function addFromDirectory(PermissionSetRegistry $registry, string $path, string $identifierPrefix): void
    {
        if (!file_exists($path)) {
            return;
        }
        $finder = Finder::create()->files()->sortByName()->depth(0)->name('*.yaml')->in($path);
        foreach ($finder as $file) {
            $identifier = $identifierPrefix . $file->getBasename('.yaml');
            try {
                $instruction = $this->yamlFileLoader->load((string)$file);
            } catch (\Throwable $e) {
                $this->logger?->error('Permission set file {file} could not be loaded: {message}', [
                    'file' => (string)$file,
                    'message' => $e->getMessage(),
                ]);
                $registry->addInvalid($identifier);
                continue;
            }
            if (!is_string($instruction['label'] ?? null) || trim($instruction['label']) === '') {
                $this->logger?->error('Permission set file {file} has no label and is skipped.', [
                    'file' => (string)$file,
                ]);
                $registry->addInvalid($identifier);
                continue;
            }
            $permissionSet = PermissionSet::createFromInstruction($instruction['label'], $instruction);
            $registry->add($identifier, $permissionSet);
        }
    }
}
