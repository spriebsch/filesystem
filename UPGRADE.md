# Upgrading spriebsch/filesystem from 1.x to 2.x

## Automated migration for developers and coding agents

Start with a clean application checkout and install the new filesystem version first.
Keep the application lockfile changes. Run these commands from the application root.
Adjust the source and test paths to match the application. Exclude vendor and generated code.

```sh
# Skip this command if a compatible Rector is already installed.
composer require --dev rector/rector:^2.9.7
vendor/bin/rector process src tests --config vendor/spriebsch/filesystem/rector/filesystem-2.php --dry-run
vendor/bin/rector process src tests --config vendor/spriebsch/filesystem/rector/filesystem-2.php
git diff
vendor/bin/rector process src tests --config vendor/spriebsch/filesystem/rector/filesystem-2.php --dry-run
```

A preview with pending changes exits with status 2. Run the apply step separately.
The final preview should have no changes. The configuration is standalone and leaves
your application Rector configuration in place. If Rector was added only for this
upgrade, remove it afterwards with `composer remove --dev rector/rector`.

| 1.x call | 2.x call | Behaviour |
| --- | --- | --- |
| `exists($name)` | `contains($name)` | Checks a direct child |
| `allFiles()` | `entries()` | Lists immediate files and directories |
| `allFilesRecursively()` | `filesRecursively()` | Lists files at all depths |
| `deleteAllFiles()` | `deleteFiles()` | Removes immediate files and links |
| `deleteAllFilesAndDirectoriesRecursively()` | `deleteRecursively()` | Removes the tree including its root |

Use the new `clear()` when the root must survive. Review every recursive deletion.
A directory symlink passed to `deleteRecursively()` is unlinked. Its target survives.
Calling `clear()` or `deleteFiles()` on such a link throws.

## Manual checks before merging

* Rector renames statically identifiable calls, including nullsafe calls. Search for
  old method names in dynamic calls, strings, mocks and untyped receivers. Update
  custom Directory implementations and add `clear(): void`.
* Filesystem is now a final factory. Rector rewrites simple and nullable Filesystem
  parameter, property and return types to File|Directory (retaining nullability).
  Review PHPDoc, composite types, subclasses and instanceof checks separately.
  Keep `Filesystem::from($path)` for unknown types. The two concrete factories
  now reject paths of the wrong kind with FilesystemException.
* Pass a single child name. Replace nested paths with chained calls and use
  `parentDirectory()` for upward navigation. Check handlers for FilesystemException
  on failed writes and removals.
* Fake directories now share state and return full paths. Configure the result of
  `new FakeFile('config.php', '', require: $value)` explicitly. Fake files no longer
  evaluate PHP source. Use an integration test for actual PHP execution.
* Run the application's test suite and static analysis. Inspect the diff for
  unintended edits and remaining legacy calls before committing.
