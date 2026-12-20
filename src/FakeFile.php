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

final class FakeFile implements File
{
    private readonly FakeDirectory $directory;

    public function __construct(
        private readonly string $filename,
        private string $content,
        private readonly mixed $require = null,
        ?FakeDirectory $directory = null
    ) {
        $this->directory = $directory ?? FakeDirectory::containing($this);
    }

    public function isFile(): bool
    {
        $this->currentFile();

        return true;
    }

    public function isDirectory(): bool
    {
        $this->currentFile();

        return false;
    }

    public function directory(): Directory
    {
        $this->currentFile();

        return $this->directory;
    }

    public function require(): mixed
    {
        return $this->currentFile()->require;
    }

    public function load(): string
    {
        return $this->currentFile()->content;
    }

    public function overwrite(string $content): void
    {
        $this->currentFile()->content = $content;
    }

    private function currentFile(): self
    {
        $name = basename($this->filename);

        if (!$this->directory->contains($name)) {
            throw FilesystemException::fileDoesNotExistAnyMore($this->filename);
        }

        return $this->directory->file($name);
    }

    public function asString(): string
    {
        return $this->filename;
    }
}
