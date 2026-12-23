# Permission Sets for TYPO3

Permission Sets attaches permissions to TYPO3 backend user groups from YAML
files. The files live in your project or in an extension, so permissions are
versioned, reviewed, and deployed like code, and the same set can be reused
in many groups and many installations.

## Compatibility

TYPO3 v12.4, v13.4, and v14.3.

## Contents

| Chapter | What It Covers |
|---|---|
| [Introduction](Introduction.md) | What a permission set is and how it is applied to backend user groups |
| [Installation](Installation.md) | Composer, where permission set files live, selecting sets in a backend user group |
| [Permission Set Options](Options.md) | Every option of a permission set file, with examples |

## Where to Start

**Setting it up for the first time?** Read [Installation](Installation.md),
then copy an example from [Permission Set Options](Options.md).

**Moving existing groups to files?** Start with the options you change most
often, usually [Tables and Fields](Options.md#tables-and-fields) and
[Module Access](Options.md#module-access). Everything a set doesn't cover stays
in the backend user group as before.
