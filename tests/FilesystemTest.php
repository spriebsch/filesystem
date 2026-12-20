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
use PHPUnit\Framework\TestCase;

#[CoversClass(Filesystem::class)]
#[CoversClass(ExistingDirectory::class)]
#[CoversClass(ExistingFile::class)]
#[CoversClass(FilesystemException::class)]
class FilesystemTest extends TestCase
{
    public function test_factory_has_a_private_stateless_constructor(): void
    {
        $factory = new \ReflectionClass(Filesystem::class);
        $constructor = $factory->getConstructor();

        $this->assertNotNull($constructor);
        $this->assertTrue($constructor->isPrivate());

        $instance = $factory->newInstanceWithoutConstructor();
        $constructor->invoke($instance);

        $this->assertSame([], (array) $instance);
    }

    public function test_can_be_created_from_file(): void
    {
        $this->assertInstanceOf(ExistingFile::class, Filesystem::from(__FILE__));
    }

    public function test_can_be_created_from_directory(): void
    {
        $this->assertInstanceOf(ExistingDirectory::class, Filesystem::from(__DIR__));
    }

    public function test_directory_can_have_trailing_slash(): void
    {
        $this->assertInstanceOf(ExistingDirectory::class, Filesystem::from(__DIR__ . '/'));
    }

    public function test_exception_when_file_or_directory_does_not_exist(): void
    {
        $this->expectException(FilesystemException::class);
        $this->expectExceptionMessage('File or directory "/does-not-exist" does not exist');

        Filesystem::from('/does-not-exist');
    }
}
