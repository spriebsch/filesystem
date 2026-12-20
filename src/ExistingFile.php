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

final class ExistingFile implements File
{
    private readonly string $filename;

    public static function from(string $name): self
    {
        return new self($name);
    }

    private function __construct(string $filename)
    {
        $path = realpath($filename);

        if ($path === false) {
            throw FilesystemException::fileDoesNotExist($filename);
        }

        if (!is_file($path)) {
            throw FilesystemException::noFile($filename);
        }

        $this->filename = $path;
    }

    public function isFile(): bool
    {
        $this->ensureFileStillExists();

        return true;
    }

    public function isDirectory(): bool
    {
        $this->ensureFileStillExists();

        return false;
    }

    public function directory(): Directory
    {
        $this->ensureFileStillExists();

        return ExistingDirectory::from(dirname($this->asString()));
    }

    public function require(): mixed
    {
        $this->ensureFileStillExists();

        return require $this->asString();
    }

    public function load(): string
    {
        $this->ensureFileStillExists();

        $content = @file_get_contents($this->filename);

        if ($content === false) {
            throw FilesystemException::unableToLoad($this->filename);
        }

        return $content;
    }

    public function overwrite(string $content): void
    {
        $this->ensureFileStillExists();

        if (@file_put_contents($this->filename, $content) !== strlen($content)) {
            throw FilesystemException::unableToOverwrite($this->filename);
        }
    }

    public function asString(): string
    {
        return $this->filename;
    }

    private function ensureFileStillExists(): void
    {
        if (!is_file($this->filename)) {
            throw FilesystemException::fileDoesNotExistAnyMore($this->filename);
        }
    }
}
