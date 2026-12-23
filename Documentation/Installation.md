# Installation

## Requirements

TYPO3 v12.4, v13.4, or v14.3.

## Installation

You can install this extension by using composer:

```bash
composer req b13/permission-sets
```

## Location of Permission Set Resources

* `config/permission-sets/*.yaml`
* `EXT:my-extension/Configuration/PermissionSets/*.yaml`

Every file is one permission set and needs a `label`, which editors see when
they select the set:

```yaml
label: Allow editing of text/media content elements
```

A set in an extension gets the identifier `<composer package name>/<file name>`,
for example `b13/permission-sets/all_web_modules`. A set in
`config/permission-sets/` gets the file name as identifier, for example
`editors`.

The extension ships two examples in `Configuration/PermissionSets/`:
`all_web_modules.yaml` and `tt_content.media.yaml`. They are always shown in the
_Permission Sets_ field.

## Files That Cannot Be Loaded

If a file has no `label`, contains invalid YAML, imports a file that cannot be
loaded, or has an option with a wrong type (for example `settings` as a string),
TYPO3 writes an error to the log, and the _Permission Sets_ field shows the set as "Cannot be loaded". Users
of groups with this set get no group permissions at all until the file is fixed:
the set could also contain limits, such as languages or User TSconfig, and
without them users would have more access than intended. Administrators and
users of other groups are not affected.

## Permission Sets in Backend Usergroups

Available permission sets are selectable in the _Permission Sets_ field when editing backend usergroups.

All configuration from the selected permission sets is loaded and appended to the related backend usergroup fields.

All options are described in [Permission Set Options](Options.md).
