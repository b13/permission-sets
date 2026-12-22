<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "permission-sets" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\PermissionSets;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Core\Authentication\Event\AfterGroupsResolvedEvent;
use TYPO3\CMS\Core\Authentication\Mfa\MfaProviderRegistry;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Dashboard\WidgetRegistry;

/**
 * Event listener to enrich a be_group with permissions
 */
final class AttachPermissionsToGroups
{
    public function __construct(
        private PermissionSetRegistry $registry,
        private SiteFinder $siteFinder,
        private ModuleProvider $moduleProvider,
        private TypoScriptService $typoScriptService,
        private MfaProviderRegistry $mfaProviderRegistry,
        private PackageManager $packageManager,
        private LoggerInterface $logger
    ) {}

    public function __invoke(AfterGroupsResolvedEvent $event)
    {
        $existingGroups = $event->getGroups();
        $finalGroups = [];
        foreach ($existingGroups as $group) {
            if (!empty($group['permission_sets'])) {
                $permissionSetIdentifiers = explode(',', $group['permission_sets']);
                foreach ($permissionSetIdentifiers as $permissionSetIdentifier) {
                    if ($this->registry->isInvalid($permissionSetIdentifier)) {
                        // The set may contain limits (languages, TSconfig), so the
                        // remaining permissions must not be used without it.
                        $event->setGroups([]);
                        return;
                    }
                    if ($this->registry->has($permissionSetIdentifier)) {
                        $group = $this->expandGroupPermissionsWithPermissionSet($group, $this->registry->get($permissionSetIdentifier));
                    }
                }
            }
            $finalGroups[] = $group;
        }
        $event->setGroups($finalGroups);
    }

    /**
     * This method enriches the be_groups record with additional information from a permission set.
     */
    private function expandGroupPermissionsWithPermissionSet(array $group, PermissionSet $permissionSet): array
    {
        // Attach modules
        if ($permissionSet->getAllowedModules()) {
            $additionalModules = $permissionSet->getAllowedModules();
            $group['groupMods'] .= ',' . implode(',', $this->expandModuleInstruction($additionalModules));
        }

        // Attach widgets
        if ($permissionSet->getAllowedWidgets()) {
            $additionalWidgets = $this->expandWidgetInstruction($permissionSet->getAllowedWidgets());
            if ($additionalWidgets !== []) {
                $group['availableWidgets'] = ($group['availableWidgets'] ?? '') . ',' . implode(',', $additionalWidgets);
            }
        }

        // Attach MFA providers
        $mfaProviders = $permissionSet->getAllowedMfaProviders();
        if ($mfaProviders) {
            $additionalMfaProviders = $mfaProviders;
            $group['mfa_providers'] .= ',' . implode(',', $this->expandMfaProviderInstruction($additionalMfaProviders));
        }

        // Attach custom options
        $customOptions = $permissionSet->getCustomOptions();
        if ($customOptions) {
            $group['custom_options'] .= ',' . implode(',', $this->expandCustomOptionsInstruction($customOptions));
        }

        // Attach sites / pages
        if ($permissionSet->getAllowedSitesAndPages()) {
            $sitesAndPages = $permissionSet->getAllowedSitesAndPages();
            $finalSitesAndPages = [];
            foreach ($sitesAndPages as $siteOrPage) {
                if (MathUtility::canBeInterpretedAsInteger($siteOrPage)) {
                    $finalSitesAndPages[] = $siteOrPage;
                } else {
                    try {
                        $site =  $this->siteFinder->getSiteByIdentifier($siteOrPage);
                        $finalSitesAndPages[] = $site->getRootPageId();
                    } catch (SiteNotFoundException $e) {
                    }
                }
            }
            $group['db_mountpoints'] .= ',' . implode(',', $finalSitesAndPages);
        }

        if ($permissionSet->getAllowedFilePermissions()) {
            $group['file_permissions'] .= ',' . implode(',', $permissionSet->getAllowedFilePermissions());
        }

        if ($readableResources = $permissionSet->getAllowedResources('read')) {
            $group['tables_select'] .= ',' . implode(',', $readableResources);
        }

        if ($writeableResources = $permissionSet->getAllowedResources('write')) {
            $group['tables_modify'] .= ',' . implode(',', $writeableResources);
        }

        $pageTypeLimitation = $permissionSet->getConfigurationForResource('pages');
        if (isset($pageTypeLimitation['types'])) {
            $allowedPageTypes = PermissionSet::normalizeList($pageTypeLimitation['types']);
            if ($allowedPageTypes === ['*']) {
                $allowedPageTypes = array_keys($GLOBALS['TCA']['pages']['types']);
            }
            $group['pagetypes_select'] .= ',' . implode(',', $allowedPageTypes);
        }

        $fieldNames = [];
        foreach ($permissionSet->getResourcesConfiguration() ?? [] as $tableName => $configurationForResource) {
            if (!is_array($configurationForResource) || !isset($configurationForResource['fields'])) {
                continue;
            }
            $fields = PermissionSet::normalizeList($configurationForResource['fields']);
            if ($fields === ['*']) {
                foreach ($GLOBALS['TCA'][$tableName]['columns'] ?? [] as $fieldName => $fieldConfiguration) {
                    if ($fieldConfiguration['exclude'] ?? false) {
                        $fieldNames[] = $tableName . ':' . $fieldName;
                    }
                }
            } else {
                foreach ($fields as $fieldName) {
                    $fieldNames[] = $tableName . ':' . $fieldName;
                }
            }
        }
        if (!empty($fieldNames)) {
            $group['non_exclude_fields'] .= ',' . implode(',', $fieldNames);
        }
        $contentTypeLimitation = $permissionSet->getConfigurationForResource('tt_content');
        if (isset($contentTypeLimitation['types'])) {
            $finishedData = [];
            $allowedContentTypes = PermissionSet::normalizeList($contentTypeLimitation['types']);
            if ($allowedContentTypes === ['*']) {
                $allowedContentTypes = array_keys($GLOBALS['TCA']['tt_content']['types']);
            }
            foreach ($allowedContentTypes as $allowedContentType) {
                // needs to be like tt_content:CType:db_content_keyvisual
                // @todo: add support for list_type
                $finishedData[] = 'tt_content:CType:' . $allowedContentType;
            }
            $group['explicit_allowdeny'] .= ',' . implode(',', $finishedData);
        }
        $languages = $permissionSet->getAllowedLanguages();
        if ($languages && $languages !== ['*']) {
            $languageIds = $this->expandLanguageInstruction($languages);
            if ($languageIds === []) {
                // An empty list means "all languages" in TYPO3. -1 (records for all
                // languages) is always allowed, so it keeps the limit without adding one.
                $languageIds = [-1];
                $this->logger->warning('No site language matches the locales {locales} of permission set "{label}".', [
                    'locales' => implode(', ', $languages),
                    'label' => $permissionSet->label,
                ]);
            }
            $group['allowed_languages'] .= ',' . implode(',', $languageIds);
        }
        // @todo: add userTsConfig
        $settings = $permissionSet->getSettings();
        if ($settings !== null) {
            $settings = $this->typoScriptService->convertPlainArrayToTypoScriptArray($settings);
            $settings = ArrayUtility::flatten($settings, '', true);
            foreach ($settings as $key => $value) {
                $group['TSconfig'] .= "\n" . $key . ' = ' . $value;
            }
        }
        return $group;
    }

    private function expandLanguageInstruction(array $languages): array
    {
        $languageIds = [];
        $sites = $this->siteFinder->getAllSites();
        foreach ($sites as $site) {
            $siteLanguages = $site->getLanguages();
            foreach ($siteLanguages as $siteLanguage) {
                if (in_array((string)$siteLanguage->getLocale(), $languages, true)) {
                    $languageIds[] = $siteLanguage->getLanguageId();
                }
            }
        }
        return $languageIds;
    }

    private function expandModuleInstruction(array $allowedModules): array
    {
        $finalModules = [];
        foreach ($allowedModules as $moduleName => $allowedModule) {
            if (is_string($allowedModule)) {
                // YAML reads yes, no, on, and off as strings
                $allowedModule = filter_var($allowedModule, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $allowedModule;
            }
            if (is_string($allowedModule) || is_array($allowedModule)) {
                $allowedModule = PermissionSet::normalizeList($allowedModule);
            }
            if ($allowedModule === ['*']) {
                if (!$this->moduleProvider->isModuleRegistered((string)$moduleName)) {
                    continue;
                }
                // Fetch all submodules of a module
                $subModuleList = $this->moduleProvider->getModule((string)$moduleName)->getSubmodules();
                foreach ($subModuleList as $subModuleName) {
                    $finalModules[] = $subModuleName->getIdentifier();
                }
            } elseif (is_array($allowedModule)) {
                foreach ($allowedModule as $subModuleName) {
                    if ($this->moduleProvider->isModuleRegistered($subModuleName)) {
                        $finalModules[] = $subModuleName;
                    }
                }
            } elseif ((bool)$allowedModule === true) {
                if ($this->moduleProvider->isModuleRegistered((string)$moduleName)) {
                    $finalModules[] = $moduleName;
                }
            }
        }
        return $finalModules;
    }

    private function expandWidgetInstruction(array $allowedDashboardWidgets): array
    {
        if ($this->packageManager->isPackageActive('dashboard') === false) {
            return [];
        }
        if ($allowedDashboardWidgets === ['*']) {
            $finalDashboardWidgets = [];
            $dashboardWidgets = GeneralUtility::makeInstance(WidgetRegistry::class)->getAllWidgets();
            foreach ($dashboardWidgets as $dashboardWidget) {
                $finalDashboardWidgets[] = $dashboardWidget->getIdentifier();
            }
            return $finalDashboardWidgets;
        }

        return $allowedDashboardWidgets;
    }

    private function expandMfaProviderInstruction(array $allowedMfaProviders): array
    {
        if ($allowedMfaProviders === ['*']) {
            $finalMfaProviders = [];
            $mfaProviders = $this->mfaProviderRegistry->getProviders();
            foreach ($mfaProviders as $mfaProvider) {
                $finalMfaProviders[] = $mfaProvider->getIdentifier();
            }
            return $finalMfaProviders;
        }

        return $allowedMfaProviders;
    }

    private function expandCustomOptionsInstruction(array $customOptions): array
    {
        $expandedCustomOptions = [];
        foreach ($customOptions as $group => $options) {
            foreach ($options as $option) {
                $expandedCustomOptions[] = $group . ':' . $option;

            }
        }
        return $expandedCustomOptions;
    }
}
