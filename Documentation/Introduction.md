# Introduction

This extension allows to attach a set of permissions to TYPO3 Backend UserGroups
based on files.

These sets of permissions are put in files and can be stored on a per-project
basis or in extensions.

Currently, the only supported configuration file for permission sets
is YAML.

## How It Works

A backend user group gets the new field _Permission Sets_. When TYPO3 resolves
the groups of a backend user, the extension adds the permissions of every
selected set to the group: module access, tables and fields, page and content
types, languages, sites, file permissions, dashboard widgets, MFA providers,
custom options, and User TSconfig.

The permissions are added at runtime. The group record in the database is not
changed, so a set can be changed, deployed, and rolled back without touching
any record. Permissions set directly in the group still apply, the set only
adds to them.

## Open Issues

* Permission sets can be selected for backend user groups only, not for
  single backend users.
* Content types are only limited by `CType`. Plugins with a `list_type` (TYPO3
  v12 and v13) can't be limited yet.
* File mounts, category mounts, workspace permissions, and TSconfig includes
  (TYPO3 v14) can't be set by a permission set.

If you find an issue, feel free to create an issue on GitHub or a pull request.
