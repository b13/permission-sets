# Permission Set Options

Every set needs a `label`. Options that take a list expect a YAML list, also
for a single value. Wildcards: `modules`, `fields`, and `types` accept `"*"` or
`['*']`, `widgets` and `mfa_providers` accept `['*']`. `files`, `languages`, and
`sites` have no wildcard.

## Module Access

Give access to a module, or to all modules of a main module.

```yaml
modules:
  # enable access to a specific module
  web_info: true
  # enable access to all submodules of a module
  web: "*"
```

TYPO3 v14 renamed some modules (for example `web` to `content`, `web_list` to
`records`). The old identifiers still work as aliases.

A list of submodule identifiers works as well:

```yaml
modules:
  web: ['web_layout', 'web_list']
```

## Tables and Fields

Enable access to TCA tables. `permissions` decides whether the table can be
listed (`read`) and edited (`write`). Without `permissions`, the table is not
added to the group.

```yaml
resources:
  pages:
    permissions: ['read', 'write']
    fields: "*"
    types: "*"
  tt_content:
    permissions: ['read', 'write']
    fields:
      - assets
      - bodytext
    types: ['text', 'textpic', 'textmedia']
```

| Key | Values | Sets in the group |
|---|---|---|
| `permissions` | `['read']`, `['read', 'write']` or `"*"` | Tables (listing), Tables (modify) |
| `fields` | `"*"` for all exclude fields of the table, or a list of field names | Allowed excludefields |
| `types` (only `pages`) | `"*"` or a list of page types (doktypes) | Page types |
| `types` (only `tt_content`) | `"*"` or a list of `CType` values | Explicitly allow field values |

`"*"` is resolved from the current TCA each time TYPO3 loads the groups of a
user. A new content type or field is allowed without changing the group or the
set. This fits sites where backend layouts decide which content types go where.

## Languages

```yaml
# Allow any locale (used from site configuration)
languages: ["de-DE", "en-GB"]
```

The locales are matched against the languages of all sites, so one entry
covers the language in every site that uses this locale. Write them exactly as
in the site configuration, with a hyphen (`de-DE`).

## Dashboard Widgets

```yaml
widgets: ['*']
```

```yaml
widgets:
    - 'sysLogErrors'
    - 't3news'
```

Widgets are only added if EXT:dashboard is installed.

## MFA Providers

```yaml
mfa_providers: ['*']
```

```yaml
mfa_providers:
    - 'totp'
    - 'recovery-codes'
```

## File Permissions

```yaml
files:
  # file-related permissions
  - readFile
  - writeFile
  - addFile
  - renameFile
  - replaceFile
  - moveFile
  - copyFile
  - deleteFile
  # folder-related permissions
  - readFolder
  - writeFolder
  - addFolder
  - renameFolder
  - moveFolder
  - copyFolder
  - deleteFolder
  - recursiveDeleteFolder
```

## Sites

```yaml
sites:
  # Grant Permissions to the DB mounts of a specific site
  - main
  - landingpage1
  # Grant permission to a specific page within the installation
  - 13
```

A site identifier adds the root page of the site as DB mount. A site that
doesn't exist is skipped.

## User TSconfig

User TSconfig is appended line by line to the TSconfig of the user group.
Conditions and imports are not supported.

```yaml
settings:
    options:
        createFoldersInEB: true
    TCEMAIN:
        clearCache: all
```

## Custom Options

```yaml
custom_options:
    deepltranslate:
        - translateAllowed
```
