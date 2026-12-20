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

use DirectoryIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use function dirname;

final class ExistingDirectory implements Directory
{
    private readonly string $directory;

    public static function create(string $directory): self
    {
        if (is_dir($directory)) {
            throw FilesystemException::directoryExists($directory);
        }

        if (!@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw FilesystemException::failedToCreateDirectory($directory);
        }

        return new self($directory);
    }

    public static function from(string $name): self
    {
        return new self($name);
    }

    private function __construct(string $directory)
    {
        while (str_ends_with(rtrim($directory, '/'), '/.')) {
            $directory = dirname($directory);
        }

        $link = is_link(rtrim($directory, '/'));
        $path = realpath($link ? dirname($directory) : $directory);

        if ($path === false) {
            throw FilesystemException::directoryDoesNotExist($directory);
        }

        if ($link) {
            $path = rtrim($path, '/') . '/' . basename($directory);
        }

        if (!is_dir($path)) {
            throw FilesystemException::noDirectory($directory);
        }

        $this->directory = $path;
    }

    public function file(string $filename): File
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureDirectoryStillExists();

        return ExistingFile::from($this->directory . '/' . $filename);
    }

    public function contains(string $filename): bool
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureDirectoryStillExists();

        $path = $this->directory . '/' . $filename;

        return file_exists($path) || is_link($path);
    }

    public function isFile(): bool
    {
        $this->ensureDirectoryStillExists();

        return false;
    }

    public function isDirectory(): bool
    {
        $this->ensureDirectoryStillExists();

        return true;
    }

    public function createDirectory(string $subdirectory): Directory
    {
        ChildName::ensureValidSubdirectory($subdirectory);
        $this->ensureDirectoryStillExists();

        return self::create($this->directory . '/' . $subdirectory);
    }

    public function createFile(string $filename, string $content): File
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureDirectoryStillExists();

        $path = $this->directory . '/' . $filename;

        if (is_link($path)) {
            throw FilesystemException::fileExists($path);
        }

        $stream = @fopen($path, 'xb');

        if ($stream === false) {
            if ($this->contains($filename)) {
                throw FilesystemException::fileExists($path);
            }

            throw FilesystemException::failedToCreateFile($path);
        }

        try {
            $written = @fwrite($stream, $content);
        } finally {
            $closed = @fclose($stream);
        }

        if ($written !== strlen($content) || !$closed) {
            $this->unlink($path);

            throw FilesystemException::failedToCreateFile($path);
        }

        return ExistingFile::from($path);
    }

    public function deleteFile(string $filename): void
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureDirectoryStillExists();

        $path = $this->directory . '/' . $filename;

        if (is_file($path) || is_link($path)) {
            $this->unlink($path);
        }
    }

    public function deleteDirectory(string $subdirectory): void
    {
        ChildName::ensureValidSubdirectory($subdirectory);
        $this->ensureDirectoryStillExists();

        $this->removeDirectory($this->directory . '/' . $subdirectory);
    }

    public function subdirectory(string $subdirectory): Directory
    {
        ChildName::ensureValidSubdirectory($subdirectory);
        $this->ensureDirectoryStillExists();

        return new self($this->directory . '/' . $subdirectory);
    }

    public function parentDirectory(): Directory
    {
        $this->ensureDirectoryStillExists();

        return new self(dirname($this->directory));
    }

    public function isEmpty(): bool
    {
        $this->ensureDirectoryStillExists();

        foreach (new DirectoryIterator($this->directory) as $entry) {
            if (!$entry->isDot()) {
                return false;
            }
        }

        return true;
    }

    /** @return list<File|Directory> */
    public function entries(): array
    {
        $this->ensureDirectoryStillExists();

        $result = [];

        foreach (new DirectoryIterator($this->directory) as $item) {
            if ($item->isDot()) {
                continue;
            }

            $result[] = Filesystem::from($item->getPathname());
        }

        return $result;
    }

    /** @return list<File> */
    public function filesRecursively(): array
    {
        $this->ensureDirectoryStillExists();

        $result = [];

        foreach ($this->descendants() as $item) {
            if ($item->isFile()) {
                $result[] = ExistingFile::from($item->getPathname());
            }
        }

        return $result;
    }

    public function deleteFiles(): void
    {
        $this->ensureDirectoryStillExists();

        if (is_link($this->directory)) {
            throw FilesystemException::unableToDelete($this->directory);
        }

        foreach (new DirectoryIterator($this->directory) as $entry) {
            if ($entry->isLink() || $entry->isFile()) {
                $this->unlink($entry->getPathname());
            }
        }
    }

    public function deleteRecursively(): void
    {
        $this->ensureDirectoryStillExists();

        if (is_link($this->directory)) {
            $this->unlink($this->directory);

            return;
        }

        $this->clear();
        $this->removeDirectory($this->directory);
    }

    public function clear(): void
    {
        $this->ensureDirectoryStillExists();

        if (is_link($this->directory)) {
            throw FilesystemException::unableToDelete($this->directory);
        }

        foreach ($this->descendants() as $entry) {
            if ($entry->isLink() || !$entry->isDir()) {
                $this->unlink($entry->getPathname());
            } else {
                $this->removeDirectory($entry->getPathname());
            }
        }
    }

    /** @return iterable<\SplFileInfo> */
    private function descendants(): iterable
    {
        return new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
    }

    public function asString(): string
    {
        $this->ensureDirectoryStillExists();

        return $this->directory;
    }

    private function unlink(string $path): void
    {
        if (!@unlink($path)) {
            throw FilesystemException::unableToDelete($path);
        }
    }

    private function removeDirectory(string $path): void
    {
        if (!@rmdir($path)) {
            throw FilesystemException::unableToDelete($path);
        }
    }

    private function ensureDirectoryStillExists(): void
    {
        if (!is_dir($this->directory)) {
            throw FilesystemException::directoryDoesNotExistAnyMore($this->directory);
        }
    }
}
