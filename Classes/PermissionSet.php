<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-extension "permission-sets" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\PermissionSets;

/**
 * DTO containing the information from one external file.
 */
class PermissionSet
{
    public string $label;
    public array $instructions;
    public static function createFromInstruction(string $label, array $instructions): self
    {
        $obj = new self();
        $obj->label = $label;
        $obj->instructions = $instructions;
        return $obj;
    }

    /**
     * Options can be written as a list or as a single (comma-separated) string,
     * e.g. ['read', 'write'], "read,write" or "*". This always returns a list.
     */
    public static function normalizeList(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        } elseif (is_int($value)) {
            $value = [$value];
        } elseif (!is_array($value)) {
            return [];
        }
        $list = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $item = trim($item);
            }
            if ((is_string($item) && $item !== '') || is_int($item)) {
                $list[] = (string)$item;
            }
        }
        return $list;
    }

    /**
     * Returns the names of all options with a value that cannot be used. Ignoring
     * them is not safe, as options can also limit a group.
     *
     * @return string[]
     */
    public static function findInvalidOptions(array $instructions): array
    {
        $invalid = [];
        foreach (['modules', 'resources', 'settings', 'custom_options'] as $option) {
            if (!is_array($instructions[$option] ?? [])) {
                $invalid[] = $option;
                $instructions[$option] = [];
            }
        }
        foreach (['widgets', 'mfa_providers', 'files', 'sites', 'languages'] as $option) {
            if (!self::isList($instructions[$option] ?? [])) {
                $invalid[] = $option;
            }
        }
        foreach ($instructions['modules'] ?? [] as $module => $value) {
            if (is_array($value) && !self::isList($value)) {
                $invalid[] = 'modules.' . $module;
            }
        }
        foreach ($instructions['custom_options'] ?? [] as $group => $value) {
            if (!self::isList($value ?? [])) {
                $invalid[] = 'custom_options.' . $group;
            }
        }
        foreach ($instructions['resources'] ?? [] as $table => $configuration) {
            if (!is_array($configuration ?? [])) {
                $invalid[] = 'resources.' . $table;
                continue;
            }
            foreach (['permissions', 'fields', 'types'] as $option) {
                if (!self::isList($configuration[$option] ?? [])) {
                    $invalid[] = 'resources.' . $table . '.' . $option;
                }
            }
        }
        return $invalid;
    }

    /**
     * An empty list is fine, but no item may get lost in normalizeList().
     */
    private static function isList(mixed $value): bool
    {
        if ($value === []) {
            return true;
        }
        $list = self::normalizeList($value);
        return $list !== [] && (!is_array($value) || count($list) === count($value));
    }

    public function getAllowedModules(): ?array
    {
        if (isset($this->instructions['modules']) && is_array($this->instructions['modules'])) {
            return $this->instructions['modules'];
        }
        return null;
    }

    public function getAllowedSitesAndPages(): ?array
    {
        return $this->getList('sites');
    }

    public function getAllowedFilePermissions(): ?array
    {
        return $this->getList('files');
    }

    public function getAllowedResources(string $permission): ?array
    {
        $resources = $this->getResourcesConfiguration();
        if ($resources === null) {
            return null;
        }
        $tables = [];
        foreach ($resources as $tableName => $details) {
            if (!is_array($details) || !isset($details['permissions'])) {
                continue;
            }
            $permissions = self::normalizeList($details['permissions']);
            if (in_array('*', $permissions, true) || in_array($permission, $permissions, true)) {
                $tables[] = $tableName;
            }
        }
        return $tables;
    }

    public function getResourcesConfiguration(): ?array
    {
        if (!isset($this->instructions['resources']) || !is_array($this->instructions['resources'])) {
            return null;
        }
        return $this->instructions['resources'];
    }

    public function getConfigurationForResource(string $tableName): ?array
    {
        $configuration = $this->getResourcesConfiguration()[$tableName] ?? null;
        return is_array($configuration) ? $configuration : null;
    }

    public function getSettings(): ?array
    {
        $settings = $this->instructions['settings'] ?? null;
        return is_array($settings) ? $settings : null;
    }

    public function getAllowedWidgets(): ?array
    {
        return $this->getList('widgets');
    }

    public function getAllowedMfaProviders(): ?array
    {
        return $this->getList('mfa_providers');
    }

    public function getAllowedLanguages(): ?array
    {
        return $this->getList('languages');
    }

    public function getCustomOptions(): ?array
    {
        $customOptions = $this->instructions['custom_options'] ?? null;
        if (!is_array($customOptions)) {
            return null;
        }
        $normalized = [];
        foreach ($customOptions as $group => $options) {
            $normalized[$group] = self::normalizeList($options);
        }
        return $normalized;
    }

    private function getList(string $key): ?array
    {
        if (!isset($this->instructions[$key])) {
            return null;
        }
        return self::normalizeList($this->instructions[$key]);
    }
}
