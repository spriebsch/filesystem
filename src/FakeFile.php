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

use Exception;

final class FakeFile implements File
{
    public function __construct(
        private string $filename,
        private string $content,
        private mixed $require = null,
        private readonly ?Directory $directory = null
    ) {}

    public function isFile(): bool
    {
        $this->ensureExists();

        return true;
    }

    public function isDirectory(): bool
    {
        $this->ensureExists();

        return false;
    }

    public function directory(): Directory
    {
        $this->ensureExists();

        return $this->directory ?? new FakeDirectory(dirname($this->filename));
    }

    public function require(): mixed
    {
        $this->ensureExists();

        if ($this->require !== null) {
            return $this->require;
        }

        if ($this->content !== null) {
            return eval(
            substr(
                $this->content,
                strlen(
                    '<?php declare(strict_types=1);'
                )
            )
            );
        }

        // @todo exception?

        return null;
    }

    public function load(): string
    {
        $this->ensureExists();

        return $this->content;
    }

    public function overwrite(string $content): void
    {
        $this->ensureExists();

        $this->content = $content;
    }

    private function ensureExists(): void
    {
        if ($this->directory !== null && !$this->directory->contains(basename($this->filename))) {
            throw FilesystemException::fileDoesNotExistAnyMore($this->filename);
        }
    }

    public function asString(): string
    {
        return $this->filename;
    }
}
