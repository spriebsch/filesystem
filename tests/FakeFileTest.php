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
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass(FakeFile::class)]
#[UsesClass(FakeDirectory::class)]
#[UsesClass(ChildName::class)]
final class FakeFileTest extends FileTestCase
{
    protected function directory(): Directory
    {
        return new FakeDirectory('/test');
    }

    public function test_require_returns_the_configured_value(): void
    {
        $file = new FakeFile('config.php', '', require: ['key' => 'value']);

        $this->assertSame(['key' => 'value'], $file->require());
    }

    public function test_require_never_evaluates_content(): void
    {
        $file = new FakeFile('config.php', '<?php declare(strict_types=1); return 42;');

        $this->assertNull($file->require());
    }
}
