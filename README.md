# Permission Sets for TYPO3—Deployable Permissions for Backend User Groups

> 📖 **Full documentation:** [b13.com/typo3-extensions/permission-sets/documentation](https://b13.com/typo3-extensions/permission-sets/documentation?utm_source=readme&utm_medium=referral&utm_campaign=permission-sets)

This extension allows to attach a set of permissions to TYPO3 Backend UserGroups
based on files.

These sets of permissions are put in files and can be stored on a per-project
basis or in extensions. They are versioned and deployed like code, and the same
set can be reused in many groups.

## Compatibility

TYPO3 v12.4, v13.4, and v14.3.

## Installation

```bash
composer req b13/permission-sets
```

Put permission sets in `config/permission-sets/*.yaml` or
`EXT:my-extension/Configuration/PermissionSets/*.yaml`, then select them in the
_Permission Sets_ field of a backend user group:

```yaml
label: Allow editing of text/media content elements
resources:
  tt_content:
    permissions: ['read', 'write']
    fields:
      - assets
      - bodytext
    types: ['text', 'textpic', 'textmedia']
```

## Documentation

The [documentation on b13.com](https://b13.com/typo3-extensions/permission-sets/documentation?utm_source=readme&utm_medium=referral&utm_campaign=permission-sets)
lists every option: modules, tables and fields, page and content types, languages,
sites, file permissions, dashboard widgets, MFA providers, User TSconfig, and
custom options. The same chapters are in the [Documentation](Documentation/Index.md) folder.

## License

The extension is licensed under GPL v2+, same as the TYPO3 Core. For details see the LICENSE file in this repository.

## Credits

Permission Sets was created by Benni Mack and is maintained by
[b13 GmbH](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=permission-sets), Stuttgart, Germany.

[Read the Permission Sets documentation on b13.com](https://b13.com/typo3-extensions/permission-sets/documentation?utm_source=readme&utm_medium=referral&utm_campaign=permission-sets) or
[find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=permission-sets)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.
