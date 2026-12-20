# Filesystem

A lightweight object-oriented filesystem API for PHP 8.3 and later.

**Upgrading from 1.x?** Follow [UPGRADE.md](UPGRADE.md) to migrate applications
with the [bundled Rector rule](rector/filesystem-2.php). See the
[changelog](CHANGELOG.md) for breaking changes.

## Install

```sh
composer require spriebsch/filesystem
```

## Work with files and directories

```php
use spriebsch\filesystem\ExistingDirectory;
use spriebsch\filesystem\ExistingFile;
use spriebsch\filesystem\Filesystem;

$directory = ExistingDirectory::from(__DIR__);
$file = ExistingFile::from(__FILE__);
$entry = Filesystem::from(__DIR__); // File|Directory

foreach ($directory->entries() as $child) {
    echo $child->asString(), PHP_EOL;
}
```

Use the specific factories when you know what kind of entry you expect.
A missing entry or a type mismatch raises `FilesystemException`.

```php
use spriebsch\filesystem\ExistingDirectory;

$workspace = ExistingDirectory::create(sys_get_temp_dir() . '/' . bin2hex(random_bytes(12)));

try {
    $reports = $workspace->createDirectory('reports');
    $file = $reports->createFile('summary.txt', 'draft');
    $file->overwrite('ready');
    echo $workspace->subdirectory('reports')->file('summary.txt')->load();
} finally {
    $workspace->deleteRecursively();
}
```

Child operations take one name. Empty names, `.`, `..`, path separators and
NUL bytes are invalid. Use `parentDirectory()` to navigate upwards.
`contains()` includes directories and dangling symlinks. `entries()` returns
direct children as File or Directory objects and throws for an unresolvable
entry. `filesRecursively()` returns files at all depths and skips directory links.

Creating an existing file fails. Use `overwrite()` to replace content.
Failed writes and removals raise `FilesystemException`. A failed overwrite
can leave partial content. Deleting a missing file is a no-op.

## Choose the scope of deletion

| Operation | Effect |
| --- | --- |
| `deleteFile($name)` | Removes a file or link |
| `deleteDirectory($name)` | Removes an empty child directory |
| `deleteFiles()` | Removes direct files and links, keeping subdirectories |
| `clear()` | Removes all descendants, keeping the directory |
| `deleteRecursively()` | Removes all descendants and the directory itself |

Recursive removal unlinks symlinks without descending into their targets.
When the starting directory is a link, `deleteRecursively()` removes only
that link. Both `clear()` and `deleteFiles()` reject a linked starting directory.
Use trusted paths and avoid concurrent modifications during traversal.

## Test application code in memory

Accept the `File` and `Directory` interfaces in application code. Each fake
directory owns its own tree. Changes remain visible across lookups.

```php
use spriebsch\filesystem\Directory;
use spriebsch\filesystem\FakeDirectory;
use spriebsch\filesystem\FakeFile;

function writeReport(Directory $directory): void
{
    $directory->createFile('report.txt', 'ready');
}

$directory = new FakeDirectory('/reports');
writeReport($directory);
assert($directory->file('report.txt')->load() === 'ready');

$config = new FakeFile('/config.php', '', require: ['debug' => true]);
assert($config->require() === ['debug' => true]);
```

A fake file returns its configured value or null. It never evaluates PHP.
Use real files to test permissions, symlinks or PHP execution.

## Development

The bundled PHPUnit 13.5.4 requires PHP 8.4.1 or later. Run the tests and
analyse the library at PHPStan's maximum level with the PHP development box.

```sh
php-devbox tools/phpunit
php-devbox phpstan analyse
```

With Rector 2.9.7 installed, run `sh tests/migration/test.sh` to check the
migration and a second pass. Set `RECTOR` to an alternative executable path
if needed.

Copyright (c) 2024, Stefan Priebsch <stefan@priebsch.de>

See [LICENSE](LICENSE) for the full license.
