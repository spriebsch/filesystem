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
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass(ExistingDirectory::class)]
#[CoversClass(FilesystemException::class)]
#[UsesClass(Filesystem::class)]
#[UsesClass(ExistingFile::class)]
#[CoversClass(ChildName::class)]
final class ExistingDirectoryTest extends DirectoryTestCase
{
    use TemporaryDirectory;

    public static ?string $failOperation = null;
    public static mixed $interruptedStream = null;

    public function test_trailing_dot_resolves_to_the_directory_itself(): void
    {
        $path = $this->directory()->asString();

        $this->assertSame($path, ExistingDirectory::from($path . '/.')->asString());
    }

    public function test_trailing_dot_on_missing_directory_reports_the_normalized_path(): void
    {
        $path = $this->directory()->asString() . '/missing';

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Directory "%s" does not exist', $path));

        ExistingDirectory::from($path . '/.');
    }

    public function test_trailing_dot_cannot_turn_a_file_into_a_directory(): void
    {
        $path = $this->directory()->createFile('file', 'content')->asString();

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('"%s" is not a directory', $path));

        ExistingDirectory::from($path . '/.');
    }

    #[TestWith([''])]
    #[TestWith(['/.'])]
    public function test_directory_factory_rejects_a_broken_link(string $suffix): void
    {
        $path = $this->directory()->asString();
        $link = $path . '/link';
        $this->assertTrue(symlink($path . '/missing', $link));

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('"%s" is not a directory', $link));

        ExistingDirectory::from($link . $suffix);
    }

    #[TestWith([''])]
    #[TestWith(['/.'])]
    public function test_link_is_rejected_when_its_parent_cannot_be_resolved(string $suffix): void
    {
        $root = $this->directory();
        $link = $root->asString() . '/link';
        $this->assertTrue(symlink($root->createDirectory('target')->asString(), $link));

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Directory "%s" does not exist', $link));

        self::$failOperation = 'realpath';

        try {
            ExistingDirectory::from($link . $suffix);
        } finally {
            self::$failOperation = null;
        }
    }

    public function test_creation_succeeds_when_another_process_creates_the_directory_first(): void
    {
        $path = $this->directory()->asString() . '/concurrent';
        self::$failOperation = 'mkdir';

        try {
            $directory = ExistingDirectory::create($path);
        } finally {
            self::$failOperation = null;
        }

        $this->assertSame($path, $directory->asString());
        $this->assertDirectoryExists($path);
    }

    public function test_creation_writes_content_to_disk(): void
    {
        $file = $this->directory()->createFile('example', 'content');

        $this->assertStringEqualsFile($file->asString(), 'content');
    }

    public function test_exception_when_directory_cannot_be_created(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('Failed to create');

        $file = $this->directory()->createFile('file', '');
        ExistingDirectory::create($file->asString() . '/child');
    }

    public function test_create_directory(): void
    {
        $directory = $this->directory();
        $name = $directory->asString() . '/' . uniqid('test-directory-', true);

        ExistingDirectory::create($name);

        $this->assertDirectoryExists($name);
    }

    public function test_subdirectory_can_be_created(): void
    {
        $directory = $this->directory();
        $subdirectory = uniqid('test-directory-', true);

        $directory->createDirectory($subdirectory);

        $this->assertDirectoryExists($directory->asString() . '/' . $subdirectory);
    }

    public function test_directory_contents_can_be_deleted_recursively(): void
    {
        $directory = $this->directory();
        $name = $directory->asString();
        $directory->createFile('the-filename', 'the-content');
        $subdirectory = $directory->createDirectory('the-subdirectory');
        $subdirectory->createFile('the-filename', 'the-content');

        $directory->deleteRecursively();

        $this->assertDirectoryDoesNotExist($name);
    }

    public function test_recursive_deletion_preserves_link_targets(): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $target->createFile('keep', 'safe');
        $tree = $root->createDirectory('tree');
        $nested = $tree->createDirectory('one')->createDirectory('two');
        symlink($target->asString(), $nested->asString() . '/link');
        symlink($root->asString() . '/missing', $nested->asString() . '/broken');

        $tree->deleteRecursively();

        $this->assertFalse($root->contains('tree'));
        $this->assertSame('safe', $target->file('keep')->load());
    }

    public function test_recursive_deletion_of_a_link_removes_only_the_link(): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $target->createFile('keep', 'safe');
        $link = $root->asString() . '/link';
        symlink($target->asString(), $link);

        Filesystem::from($link)->deleteRecursively();

        $this->assertFalse(is_link($link));
        $this->assertSame('safe', $target->file('keep')->load());
    }

    public function test_link_with_trailing_dot_is_not_resolved_for_deletion(): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $target->createFile('keep', 'safe');
        $link = $root->asString() . '/link';
        symlink($target->asString(), $link);

        ExistingDirectory::from($link . '/.')->deleteRecursively();

        $this->assertFalse(is_link($link));
        $this->assertSame('safe', $target->file('keep')->load());
    }

    public function test_delete_file_removes_a_directory_link_and_preserves_its_target(): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $target->createFile('keep', 'safe');
        $link = $root->asString() . '/link';
        $this->assertTrue(symlink($target->asString(), $link));

        $root->deleteFile('link');

        $this->assertFalse(is_link($link));
        $this->assertSame('safe', $target->file('keep')->load());
    }

    public function test_delete_files_unlinks_only_direct_links(): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $file = $target->createFile('keep', 'safe');
        symlink($file->asString(), $root->asString() . '/alias');
        symlink($root->asString(), $root->asString() . '/back');

        $root->deleteFiles();

        $this->assertFalse($root->contains('alias'));
        $this->assertFalse($root->contains('back'));
        $this->assertSame('safe', $file->load());
    }

    public function test_creation_does_not_follow_a_dangling_link(): void
    {
        $root = $this->directory();
        symlink($root->asString() . '/missing', $root->asString() . '/link');

        try {
            $this->expectException(FilesystemException::class);
            $root->createFile('link', 'content');
        } finally {
            $this->assertFalse($root->contains('missing'));
        }
    }

    public function test_file_rejects_a_directory(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('is not a file');

        ExistingDirectory::from(__DIR__)->file('testdata');
    }

    public function test_directory_factory_rejects_a_file(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('is not a directory');

        ExistingDirectory::from(__FILE__);
    }

    public function test_a_broken_link_makes_the_directory_nonempty(): void
    {
        $root = $this->directory();
        symlink($root->asString() . '/missing', $root->asString() . '/link');

        $this->assertFalse($root->isEmpty());
        $this->assertTrue($root->contains('link'));
    }

    public function test_can_access_subdirectory(): void
    {
        $parentDirectory = Filesystem::from(__DIR__ . '/..');
        $subdirectory = array_slice(explode('/', __DIR__), -1)[0];

        $this->assertEquals(__DIR__, $parentDirectory->subdirectory($subdirectory)->asString());
    }

    public function test_can_access_file(): void
    {
        $this->assertEquals(
            __FILE__,
            Filesystem::from(__DIR__)->file(basename(__FILE__))->asString()
        );
    }

    public function test_can_check_file_existence(): void
    {
        $this->assertTrue(
            Filesystem::from(__DIR__)->contains(basename(__FILE__))
        );

        $this->assertFalse(
            Filesystem::from(__DIR__)->contains('does-not-exist')
        );
    }

    public function test_iterates_over_directory(): void
    {
        $files = Filesystem::from(__DIR__ . '/testdata/directory')->entries();

        $files = array_map(
            fn(File|Directory $file) => $file->asString(),
            $files
        );

        $this->assertCount(3, $files);

        $this->assertContains(__DIR__ . '/testdata/directory/1', $files);
        $this->assertContains(__DIR__ . '/testdata/directory/2', $files);
        $this->assertContains(__DIR__ . '/testdata/directory/subdirectory', $files);
    }

    public function test_iterates_over_directory_recursively(): void
    {
        $files = Filesystem::from(__DIR__ . '/testdata/directory')->filesRecursively();

        $files = array_map(
            fn(File|Directory $file) => $file->asString(),
            $files
        );

        $this->assertCount(3, $files);

        $this->assertContains(__DIR__ . '/testdata/directory/1', $files);
        $this->assertContains(__DIR__ . '/testdata/directory/2', $files);
        $this->assertContains(__DIR__ . '/testdata/directory/subdirectory/3', $files);
    }

    public function test_exception_is_file_when_directory_was_externally_deleted(): void
    {
        $this->whenDirectoryWasDeletedExpectExceptionOnMethodCall('isFile');
    }

    public function test_exception_is_directory_when_directory_was_externally_deleted(): void
    {
        $this->whenDirectoryWasDeletedExpectExceptionOnMethodCall('isDirectory');
    }

    private function whenDirectoryWasDeletedExpectExceptionOnMethodCall(string $method): void
    {
        $name = 'the-subdirectory';
        $testDirectory = $this->directory();
        $directory = $testDirectory->createDirectory($name);
        $testDirectory->deleteDirectory($name);

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('does not exist any more');

        $directory->$method();
    }

    #[TestWith(['clear'])]
    #[TestWith(['deleteFiles'])]
    public function test_deletion_through_a_directory_link_is_rejected(string $method): void
    {
        $root = $this->directory();
        $target = $root->createDirectory('target');
        $file = $target->createFile('keep', 'safe');
        $link = $root->asString() . '/link';
        symlink($target->asString(), $link);

        try {
            $this->expectException(FilesystemException::class);
            $this->expectExceptionMessage(sprintf('Unable to delete "%s"', $link));

            $root->subdirectory('link')->$method();
        } finally {
            $this->assertTrue(is_link($link));
            $this->assertSame('safe', $file->load());
        }
    }

    #[TestWith(['fopen'])]
    #[TestWith(['fwrite'])]
    #[TestWith(['fclose'])]
    public function test_failed_creation_leaves_no_partial_file(string $operation): void
    {
        $directory = $this->directory();
        $path = $directory->asString() . '/report';

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Failed to create file "%s"', $path));

        self::$failOperation = $operation;

        try {
            $directory->createFile('report', 'content');
        } finally {
            self::$failOperation = null;
            $this->assertFileDoesNotExist($path);
        }
    }

    public function test_creation_closes_the_stream_when_writing_throws(): void
    {
        $directory = $this->directory();
        self::$failOperation = 'throwOnWrite';

        try {
            $directory->createFile('report', 'content');
            $this->fail('Expected the write exception to propagate');
        } catch (\ErrorException $exception) {
            $this->assertSame('Write interrupted', $exception->getMessage());
            $this->assertIsClosedResource(self::$interruptedStream);
        } finally {
            self::$failOperation = null;
            self::$interruptedStream = null;
        }
    }

    public function test_failed_unlink_reports_the_path_and_preserves_the_file(): void
    {
        $directory = $this->directory();
        $file = $directory->createFile('report', 'content');

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('Unable to delete "%s"', $file->asString()));

        self::$failOperation = 'unlink';

        try {
            $directory->deleteFile('report');
        } finally {
            self::$failOperation = null;
            $this->assertSame('content', $file->load());
        }
    }
}

function realpath(string $path): string|false
{
    if (ExistingDirectoryTest::$failOperation === 'realpath') {
        return false;
    }

    return \realpath($path);
}

function mkdir(string $path, int $permissions, bool $recursive): bool
{
    $created = \mkdir($path, $permissions, $recursive);

    return $created && ExistingDirectoryTest::$failOperation !== 'mkdir';
}

/** @param resource $stream */
function fclose($stream): bool
{
    $closed = \fclose($stream);

    return $closed && ExistingDirectoryTest::$failOperation !== 'fclose';
}

/** @return resource|false */
function fopen(string $filename, string $mode)
{
    if (ExistingDirectoryTest::$failOperation === 'fopen') {
        return false;
    }

    return \fopen($filename, $mode);
}

/** @param resource $stream */
function fwrite($stream, string $content): int|false
{
    if (ExistingDirectoryTest::$failOperation === 'throwOnWrite') {
        ExistingDirectoryTest::$interruptedStream = $stream;

        throw new \ErrorException('Write interrupted');
    }

    if (ExistingDirectoryTest::$failOperation === 'fwrite') {
        return \fwrite($stream, $content, 1);
    }

    return \fwrite($stream, $content);
}

function unlink(string $filename): bool
{
    if (ExistingDirectoryTest::$failOperation === 'unlink') {
        return false;
    }

    return \unlink($filename);
}
