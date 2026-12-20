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

#[CoversClass(ExistingFile::class)]
#[CoversClass(FilesystemException::class)]
#[UsesClass(ExistingDirectory::class)]
#[UsesClass(ChildName::class)]
final class ExistingFileTest extends FileTestCase
{
    use TemporaryDirectory;

    public function test_require_executes_a_php_file(): void
    {
        $file = $this->directory()->createFile('example.php', '<?php return 42;');

        $this->assertSame(42, $file->require());
    }

    public function test_exception_on_load_when_file_was_externally_deleted(): void
    {
        $this->whenFileWasDeletedExpectExceptionOnMethodCall('load');
    }

    public function test_exception_on_directory_when_file_was_externally_deleted(): void
    {
        $this->whenFileWasDeletedExpectExceptionOnMethodCall('directory');
    }

    public function test_exception_on_is_file_when_file_was_externally_deleted(): void
    {
        $this->whenFileWasDeletedExpectExceptionOnMethodCall('isFile');
    }

    public function test_exception_on_is_directory_when_file_was_externally_deleted(): void
    {
        $this->whenFileWasDeletedExpectExceptionOnMethodCall('isDirectory');
    }

    private function whenFileWasDeletedExpectExceptionOnMethodCall(string $method): void
    {
        $directory = $this->directory();
        $file = $directory->createFile('the-filename', 'the-content');

        unlink($file->asString());

        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('does not exist any more');

        $file->$method();
    }

    public function test_file_factory_rejects_directory_paths(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage(sprintf('"%s" is not a file', __DIR__));

        ExistingFile::from(__DIR__);
    }

    public function test_when_does_not_exist(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('does not exist');

        ExistingFile::from(__DIR__ . '/../tests/testdata/does-not-exist');
    }

    public function test_short_write_is_reported(): void
    {
        $file = $this->directory()->createFile('short-write', '');
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('Unable to overwrite');

        FilePutContents::$shortWrite = true;

        try {
            $file->overwrite('content');
        } finally {
            FilePutContents::$shortWrite = false;
        }
    }

    public function test_exception_when_not_readable(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('Unable to load file');

        FileGetContents::failOnNextCall();

        ExistingFile::from(__DIR__ . '/../tests/testdata/file.txt')->load();
    }
}

class FileGetContents
{
    private static bool $failOnNextCall = false;

    public static function failOnNextCall(): void
    {
        self::$failOnNextCall = true;
    }

    public static function shouldFail(): bool
    {
        if (self::$failOnNextCall) {
            self::$failOnNextCall = false;

            return true;
        }

        return false;
    }
}

function file_get_contents(string $filename): string|false
{
    if (FileGetContents::shouldFail()) {
        return false;
    }

    return \file_get_contents($filename);
}

class FilePutContents
{
    public static bool $shortWrite = false;
}

function file_put_contents(string $filename, string $content): int|false
{
    if (FilePutContents::$shortWrite) {
        return 0;
    }

    return \file_put_contents($filename, $content);
}
