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
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\Finder\Finder;
use TYPO3\CMS\Core\Configuration\Loader\YamlFileLoader;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Finds all permission set files, creates DTOs out of it and adds them to the registry.
 *
 * Files that cannot be parsed (including their imports), have no label, or
 * have options with a wrong type are logged and registered as invalid, so a
 * broken file only affects the groups that use it.
 */
final class PermissionSetLocator implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    private PackageManager $packageManager;

    public function __construct(PackageManager $packageManager)
    {
        $this->packageManager = $packageManager;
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
                $instruction = $this->loadFile((string)$file);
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
            $invalidOptions = PermissionSet::findInvalidOptions($instruction);
            if ($invalidOptions !== []) {
                $this->logger?->error('Permission set file {file} is skipped, these options have a wrong type: {options}', [
                    'file' => (string)$file,
                    'options' => implode(', ', $invalidOptions),
                ]);
                $registry->addInvalid($identifier);
                continue;
            }
            $permissionSet = PermissionSet::createFromInstruction($instruction['label'], $instruction);
            $registry->add($identifier, $permissionSet);
        }
    }

    /**
     * YamlFileLoader only logs imports that fail, so the logger collects these
     * errors. RETHROW_IMPORT_EXCEPTIONS does the same, but only in TYPO3 v14.
     */
    private function loadFile(string $fileName): array
    {
        $collector = new class () extends AbstractLogger {
            public array $errors = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->errors[] = (string)$message;
            }
        };
        $loader = GeneralUtility::makeInstance(YamlFileLoader::class, $collector);
        if ($loader instanceof LoggerAwareInterface) {
            // TYPO3 v12
            $loader->setLogger($collector);
        }
        $instruction = $loader->load($fileName);
        if ($collector->errors !== []) {
            throw new \RuntimeException(implode(' ', $collector->errors), 1798008127);
        }
        return $instruction;
    }
}
