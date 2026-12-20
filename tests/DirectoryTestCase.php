<?php declare(strict_types=1);

/*
 * This file is part of Filesystem.
 *
 * (c) Stefan Priebsch <stefan@priebsch.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace spriebsch\filesystem;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

abstract class DirectoryTestCase extends TestCase
{
    public function test_a_directory_is_no_file(): void
    {
        $directory = $this->directory();

        $this->assertTrue($directory->isDirectory());
        $this->assertFalse($directory->isFile());
    }

    public function test_file_can_be_created(): void
    {
        $directory = $this->directory();
        $this->assertTrue($directory->isEmpty());
        $directory->createFile('example', 'content');

        $this->assertFalse($directory->isEmpty());
        $this->assertTrue($directory->contains('example'));
        $this->assertCount(1, $directory->entries());
        $this->assertSame($directory->asString() . '/example', $directory->entries()[0]->asString());
        $this->assertSame('content', $directory->file('example')->load());

        $directory->deleteFiles();

        $this->assertTrue($directory->isEmpty());
    }

    public function test_existing_file_cannot_be_created(): void
    {
        $directory = $this->directory();
        $filename = uniqid('the-filename-', true);
        $file = $directory->createFile($filename, 'the-content');

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('File "%s" exists', $file->asString()));

        $directory->createFile($filename, 'the-content');
    }

    public function test_changes_survive_navigation(): void
    {
        $root = $this->directory();
        $child = $root->createDirectory('child');
        $child->createFile('a', 'old');
        $child->file('a')->overwrite('new');

        $this->assertSame('new', $root->subdirectory('child')->file('a')->load());
        $this->assertTrue($child->file('a')->directory()->parentDirectory()->contains('child'));
        $this->assertCount(1, $root->entries());
        $this->assertSame('new', $root->filesRecursively()[0]->load());
        $root->deleteFiles();
        $this->assertTrue($root->contains('child'));
        $child->deleteFile('a');
        $root->deleteDirectory('child');
        $this->assertTrue($root->isEmpty());
    }

    public function test_missing_subdirectory_is_rejected(): void
    {
        $this->expectException(FilesystemException::class);

        $this->directory()->subdirectory('missing');
    }

    public function test_duplicate_subdirectory_is_rejected(): void
    {
        $root = $this->directory();
        $root->createDirectory('child');
        $this->expectException(FilesystemException::class);

        $root->createDirectory('child');
    }

    public function test_a_deleted_file_cannot_be_loaded(): void
    {
        $root = $this->directory();
        $file = $root->createFile('a', 'content');
        $root->deleteFile('a');

        $this->expectException(FilesystemException::class);

        $file->load();
    }

    public function test_file_handles_follow_the_path_after_recreation(): void
    {
        $root = $this->directory();
        $old = $root->createFile('a', 'old');
        $root->deleteFile('a');
        $replacement = $root->createFile('a', 'new');

        $this->assertSame('new', $old->load());
        $old->overwrite('updated');
        $this->assertSame('updated', $replacement->load());
    }

    public function test_nonempty_directory_cannot_be_removed(): void
    {
        $root = $this->directory();
        $root->createDirectory('child')->createFile('keep', 'content');

        $this->expectException(FilesystemException::class);

        $root->deleteDirectory('child');
    }

    public function test_clear_keeps_the_directory_and_recursive_delete_removes_it(): void
    {
        $root = $this->directory();
        $child = $root->createDirectory('child');
        $child->createFile('direct', 'content');
        $child->createDirectory('nested')->createFile('a', 'content');

        $child->clear();

        $this->assertTrue($root->contains('child'));
        $this->assertTrue($child->isEmpty());

        $child->deleteRecursively();

        $this->assertFalse($root->contains('child'));
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_child_names_are_rejected(string $name, string $method): void
    {
        $directory = $this->directory();
        $this->expectException(FilesystemException::class);
        $directoryMethod = in_array($method, ['createDirectory', 'subdirectory', 'deleteDirectory'], true);
        $this->expectExceptionMessage($directoryMethod ? 'Invalid subdirectory' : 'Invalid filename');

        if ($method === 'createFile') {
            $directory->createFile($name, '');
        } else {
            $directory->$method($name);
        }
    }

    public static function invalidNames(): iterable
    {
        foreach (['', '.', '..', 'a/b', 'a\\b', "bad\0name"] as $name) {
            foreach (['file', 'contains', 'createFile', 'deleteFile', 'createDirectory', 'subdirectory', 'deleteDirectory'] as $method) {
                yield [$name, $method];
            }
        }
    }

    public function test_a_directory_cannot_be_opened_as_a_file(): void
    {
        $directory = $this->directory();
        $directory->createDirectory('child');

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('is not a file');

        $directory->file('child');
    }

    public function test_opening_a_missing_file_reports_its_path(): void
    {
        $directory = $this->directory();

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('File "%s/missing" does not exist', $directory->asString()));

        $directory->file('missing');
    }

    public function test_empty_directory_has_no_entries_or_recursive_files(): void
    {
        $directory = $this->directory();

        $this->assertSame([], $directory->entries());
        $this->assertSame([], $directory->filesRecursively());
    }

    public function test_recursive_listing_includes_a_single_direct_file(): void
    {
        $directory = $this->directory();
        $file = $directory->createFile('only', 'content');

        $files = $directory->filesRecursively();

        $this->assertCount(1, $files);
        $this->assertSame($file->asString(), $files[0]->asString());
    }

    public function test_recursive_listing_omits_empty_subdirectories(): void
    {
        $directory = $this->directory();
        $directory->createDirectory('empty');

        $this->assertSame([], $directory->filesRecursively());
    }

    public function test_deleting_a_missing_file_leaves_existing_files_intact(): void
    {
        $directory = $this->directory();
        $directory->createFile('keep', 'content');

        $directory->deleteFile('missing');

        $this->assertFalse($directory->contains('missing'));
        $this->assertSame('content', $directory->file('keep')->load());
    }

    public function test_recursive_listing_includes_direct_and_nested_files_with_the_same_name(): void
    {
        $root = $this->directory();
        $direct = $root->createFile('report', 'first');
        $nested = $root->createDirectory('child')->createFile('report', 'second');

        $this->assertEqualsCanonicalizing(
            [$direct->asString(), $nested->asString()],
            array_map(static fn(File $file) => $file->asString(), $root->filesRecursively())
        );
    }

    public function test_recursive_deletion_invalidates_the_directory(): void
    {
        $child = $this->directory()->createDirectory('child');
        $child->deleteRecursively();

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('does not exist any more');

        $child->isEmpty();
    }

    public function test_recursive_deletion_invalidates_nested_directories(): void
    {
        $child = $this->directory()->createDirectory('child');
        $nested = $child->createDirectory('nested');
        $child->deleteRecursively();

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('does not exist any more');

        $nested->entries();
    }

    #[DataProvider('directoryOperations')]
    public function test_deleted_directory_rejects_access(string $method, string ...$arguments): void
    {
        $directory = $this->directory();
        $child = $directory->createDirectory('child');
        $path = $child->asString();
        $directory->deleteDirectory('child');

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Directory "%s" does not exist any more', $path));

        $child->$method(...$arguments);
    }

    public static function directoryOperations(): iterable
    {
        foreach (['isFile', 'isDirectory', 'parentDirectory', 'isEmpty', 'entries', 'filesRecursively',
                  'deleteFiles', 'clear', 'deleteRecursively', 'asString'] as $method) {
            yield $method => [$method];
        }

        foreach (['file', 'contains', 'deleteFile', 'createDirectory', 'subdirectory', 'deleteDirectory'] as $method) {
            yield $method => [$method, 'example'];
        }

        yield 'createFile' => ['createFile', 'example', 'content'];
    }

    abstract protected function directory(): Directory;
}
