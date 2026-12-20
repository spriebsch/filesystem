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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass(FakeDirectory::class)]
#[CoversClass(FilesystemException::class)]
#[UsesClass(FakeFile::class)]
#[CoversClass(ChildName::class)]
final class FakeDirectoryTest extends DirectoryTestCase
{
    private const PATH = '/some/path/that/does/not/even/exist';

    protected function directory(): Directory
    {
        return new FakeDirectory(self::PATH);
    }

    public function test_can_check_file_existence(): void
    {
        $directory = new FakeDirectory(self::PATH);
        $directory->createFile('the-filename', 'the-content');

        $this->assertTrue(
            $directory->contains('the-filename')
        );

        $this->assertFalse(
            $directory->contains('does-not-exist')
        );
    }

    public function test_can_be_converted_to_string(): void
    {
        $directory = new FakeDirectory(self::PATH);

        $this->assertSame(self::PATH, $directory->asString());
    }

    public function test_subdirectory_can_be_created(): void
    {
        $subdirectory = 'the-subdirectory';
        $directory = (new FakeDirectory(self::PATH))->createDirectory($subdirectory);

        $this->assertSame(self::PATH . '/' . $subdirectory, $directory->asString());
    }

    public function test_standalone_directory_is_registered_in_its_parent(): void
    {
        $child = new FakeDirectory('/reports/daily');
        $parent = $child->parentDirectory();

        $this->assertSame('/reports', $parent->asString());
        $this->assertSame($child, $parent->subdirectory('daily'));
    }

    public function test_trailing_slashes_are_removed(): void
    {
        $this->assertSame('/reports', (new FakeDirectory('/reports/'))->asString());
    }

    public function test_root_child_path_has_a_single_leading_slash(): void
    {
        $root = new FakeDirectory('/');

        $this->assertSame('/reports', $root->createDirectory('reports')->asString());
        $this->assertSame('/index.txt', $root->createFile('index.txt', '')->asString());
    }

    public function test_recursive_deletion_invalidates_a_standalone_directory(): void
    {
        $directory = $this->directory();
        $directory->deleteRecursively();

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Directory "%s" does not exist any more', self::PATH));

        $directory->entries();
    }

    public function test_root_is_its_own_parent(): void
    {
        $root = new FakeDirectory('/');

        $this->assertSame($root, $root->parentDirectory());
    }

    public function test_parent_of_standalone_file_preserves_its_content(): void
    {
        $file = new FakeFile('/reports/daily.txt', 'report');
        $directory = $file->directory();

        $this->assertSame('/reports', $directory->asString());
        $this->assertSame('report', $directory->file('daily.txt')->load());
    }
}
