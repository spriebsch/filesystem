# Changelog

## 2.0.0 — 2026-12-20

**Breaking changes.** Run the [bundled Rector migration](UPGRADE.md) after updating.

- Directory operations have new names and explicit clearing and removal semantics.
- Filesystem is a factory. ExistingFile and ExistingDirectory enforce their types.
- File creation is exclusive. Failed writes and removals throw FilesystemException.
- Recursive deletion preserves symlink targets. Child names are validated consistently.
- Fakes retain changes across lookups. FakeFile no longer executes PHP.
