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

use PHPUnit\Framework\TestCase;

abstract class FileTestCase extends TestCase
{
    abstract protected function directory(): Directory;

    public function test_file_knows_its_parent_and_type(): void
    {
        $directory = $this->directory();
        $file = $directory->createFile('example', '');

        $this->assertTrue($file->isFile());
        $this->assertFalse($file->isDirectory());
        $this->assertSame($directory->asString(), $file->directory()->asString());
    }

    public function test_overwrite_replaces_the_entire_content(): void
    {
        $file = $this->directory()->createFile('example', 'long content');
        $file->overwrite('short');
        $this->assertSame('short', $file->load());

        $file->overwrite('');
        $this->assertSame('', $file->load());
    }
}
