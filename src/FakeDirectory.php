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

use function dirname;

final class FakeDirectory implements Directory
{
    private readonly string $path;
    private bool $deleted = false;

    /** @var array<string|int, FakeDirectory> */
    private array $subdirectories = [];

    /** @var array<string|int, FakeFile> */
    private array $files = [];

    public function __construct(string $path, private ?self $parent = null)
    {
        $path = rtrim($path, '/');
        $this->path = $path === '' ? '/' : $path;
    }

    /** @internal */
    public static function containing(FakeFile $file): self
    {
        $path = $file->asString();
        $directory = new self(dirname($path));
        $directory->files[basename($path)] = $file;

        return $directory;
    }

    public function file(string $filename): FakeFile
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureExists();

        if (isset($this->subdirectories[$filename])) {
            throw FilesystemException::noFile($this->childPath($filename));
        }

        return $this->files[$filename] ?? throw FilesystemException::fileDoesNotExist($this->childPath($filename));
    }

    public function contains(string $filename): bool
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureExists();

        return isset($this->files[$filename]) || isset($this->subdirectories[$filename]);
    }

    public function isFile(): bool
    {
        $this->ensureExists();

        return false;
    }

    public function isDirectory(): bool
    {
        $this->ensureExists();

        return true;
    }

    public function createDirectory(string $subdirectory): Directory
    {
        ChildName::ensureValidSubdirectory($subdirectory);
        $path = $this->childPath($subdirectory);

        if ($this->contains($subdirectory)) {
            throw FilesystemException::directoryExists($path);
        }

        return $this->subdirectories[$subdirectory] = new self($path, $this);
    }

    public function createFile(string $filename, string $content): File
    {
        $path = $this->childPath($filename);

        if ($this->contains($filename)) {
            throw FilesystemException::fileExists($path);
        }

        return $this->files[$filename] = new FakeFile($path, $content, directory: $this);
    }

    public function deleteFile(string $filename): void
    {
        ChildName::ensureValidFilename($filename);
        $this->ensureExists();
        unset($this->files[$filename]);
    }

    public function deleteDirectory(string $subdirectory): void
    {
        $child = $this->subdirectory($subdirectory);

        if (!$child->isEmpty()) {
            throw FilesystemException::unableToDelete($child->asString());
        }

        $this->subdirectories[$subdirectory]->deleted = true;
        unset($this->subdirectories[$subdirectory]);
    }

    public function subdirectory(string $subdirectory): Directory
    {
        ChildName::ensureValidSubdirectory($subdirectory);
        $this->ensureExists();

        return $this->subdirectories[$subdirectory] ?? throw FilesystemException::directoryDoesNotExist($subdirectory);
    }

    public function parentDirectory(): Directory
    {
        $this->ensureExists();

        if (dirname($this->path) === $this->path) {
            return $this;
        }

        if ($this->parent === null) {
            $this->parent = new self(dirname($this->path));
            $this->parent->subdirectories[basename($this->path)] = $this;
        }

        return $this->parent;
    }

    public function isEmpty(): bool
    {
        $this->ensureExists();

        return $this->files === [] && $this->subdirectories === [];
    }

    /** @return list<File|Directory> */
    public function entries(): array
    {
        $this->ensureExists();

        return array_values($this->files + $this->subdirectories);
    }

    /** @return list<File> */
    public function filesRecursively(): array
    {
        $this->ensureExists();
        $files = array_values($this->files);

        foreach ($this->subdirectories as $directory) {
            array_push($files, ...$directory->filesRecursively());
        }

        return $files;
    }

    public function deleteFiles(): void
    {
        $this->ensureExists();
        $this->files = [];
    }

    public function clear(): void
    {
        $this->deleteFiles();

        foreach ($this->subdirectories as $directory) {
            $directory->deleteRecursively();
        }
    }

    public function deleteRecursively(): void
    {
        $this->clear();

        if ($this->parent !== null) {
            unset($this->parent->subdirectories[basename($this->path)]);
        }

        $this->deleted = true;
    }

    private function childPath(string $name): string
    {
        return rtrim($this->path, '/') . '/' . $name;
    }

    private function ensureExists(): void
    {
        if ($this->deleted) {
            throw FilesystemException::directoryDoesNotExistAnyMore($this->path);
        }
    }

    public function asString(): string
    {
        $this->ensureExists();

        return $this->path;
    }
}
