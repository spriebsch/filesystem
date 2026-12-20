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

trait TemporaryDirectory
{
    private ?string $temporaryPath = null;

    protected function directory(): ExistingDirectory
    {
        if ($this->temporaryPath === null) {
            $path = sys_get_temp_dir() . '/filesystem-' . bin2hex(random_bytes(12));
            $directory = ExistingDirectory::create($path);
            $this->temporaryPath = $directory->asString();

            return $directory;
        }

        return ExistingDirectory::from($this->temporaryPath);
    }

    protected function tearDown(): void
    {
        if ($this->temporaryPath !== null && is_dir($this->temporaryPath)) {
            ExistingDirectory::from($this->temporaryPath)->deleteRecursively();
        }

        parent::tearDown();
    }
}
