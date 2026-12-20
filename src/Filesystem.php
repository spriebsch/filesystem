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

final class Filesystem
{
    public static function from(string $name): File|Directory
    {
        if (is_file($name)) {
            return ExistingFile::from($name);
        }

        if (is_dir($name)) {
            return ExistingDirectory::from($name);
        }

        throw FilesystemException::doesNotExist($name);
    }

    private function __construct() {}
}
