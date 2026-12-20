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

use function str_contains;

/** @internal */
final class ChildName
{
    public static function ensureValidFilename(string $name): void
    {
        if (!self::isValid($name)) {
            throw FilesystemException::invalidFilename($name);
        }
    }

    public static function ensureValidSubdirectory(string $name): void
    {
        if (!self::isValid($name)) {
            throw FilesystemException::invalidSubdirectory($name);
        }
    }

    private static function isValid(string $name): bool
    {
        return $name !== ''
            && $name !== '.'
            && $name !== '..'
            && !str_contains($name, '/')
            && !str_contains($name, '\\')
            && !str_contains($name, "\0");
    }
}
