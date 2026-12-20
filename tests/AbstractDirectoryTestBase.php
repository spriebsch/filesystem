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

use PHPUnit\Framework\TestCase;

abstract class AbstractDirectoryTestBase extends TestCase
{
    private function cleanUpTestDirectory(Directory $testDirectory): void
    {
        if ($testDirectory instanceof FakeDirectory) {
            return;
        }

        $testDirectory->deleteRecursively();
    }

    public function test_a_directory_is_no_file(): void
    {
        $file = $this->directory();

        $this->assertTrue($file->isDirectory());
        $this->assertFalse($file->isFile());
    }

    public function test_file_can_be_created(): void
    {
        $directory = $this->directory();
        $filename = uniqid('the-filename-', true);
        $content = 'the-content';

        $directory->createFile($filename, $content);

        if ($directory instanceof ExistingDirectory) {
            $path = $directory->asString() . '/' . $filename;

            $this->assertStringEqualsFile($path, $content);

            unlink($path);
        } else {
            $files = $directory->entries();

            $this->assertCount(1, $files);

            $file = $files[0];

            $this->assertSame($directory->asString() . '/' . $filename, $file->asString());
            $this->assertSame($content, $file->load());
        }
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
        $child->createDirectory('nested')->createFile('a', 'content');

        $child->clear();

        $this->assertTrue($root->contains('child'));
        $this->assertTrue($child->isEmpty());

        $child->deleteRecursively();

        $this->assertFalse($root->contains('child'));
    }

    abstract protected function directory(): Directory;
}