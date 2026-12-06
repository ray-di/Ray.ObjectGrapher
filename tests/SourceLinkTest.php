<?php

declare(strict_types=1);

namespace Ray\ObjectGrapher;

use ArrayObject;
use PHPUnit\Framework\TestCase;
use Ray\Di\Injector;
use Ray\ObjectGrapher\Exception\InvalidSourceLink;

use function dirname;
use function file_put_contents;
use function mkdir;
use function rmdir;
use function symlink;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const DIRECTORY_SEPARATOR;

class SourceLinkTest extends TestCase
{
    private const URL = 'https://github.com/ray-di/Ray.ObjectGrapher/blob/1.x';

    public function testDisabledByDefault(): void
    {
        $this->assertSame('', (new SourceLink('', ''))(Foo::class));
    }

    public function testLinkToClassInRootDir(): void
    {
        $link = (new SourceLink(self::URL . '/', dirname(__DIR__) . '/'))(Foo::class);

        $this->assertSame(', URL="' . self::URL . '/tests/Fake/Foo.php", target="_blank", tooltip="Ray\\\\\\\\ObjectGrapher\\\\\\\\Foo"', $link);
    }

    public function testLinkToInterfaceInRootDir(): void
    {
        $link = (new SourceLink(self::URL, dirname(__DIR__)))(FooInterface::class);

        $this->assertStringContainsString('URL="' . self::URL . '/tests/Fake/FooInterface.php"', $link);
    }

    public function testNoLinkOutsideRootDir(): void
    {
        $this->assertSame('', (new SourceLink(self::URL, __DIR__ . '/Fake/Module'))(Foo::class));
    }

    public function testNoLinkInVendor(): void
    {
        $this->assertSame('', (new SourceLink(self::URL, dirname(__DIR__)))(Injector::class));
    }

    public function testNoLinkForInternalOrUnknownClass(): void
    {
        $sourceLink = new SourceLink(self::URL, dirname(__DIR__));

        $this->assertSame('', $sourceLink(ArrayObject::class));
        $this->assertSame('', $sourceLink('Ray\ObjectGrapher\NoSuchClass'));
        $this->assertSame('', $sourceLink(''));
    }

    public function testSymlinkedRootDirIsResolved(): void
    {
        $link = sys_get_temp_dir() . '/' . uniqid('source-link-');
        symlink(__DIR__ . '/Fake', $link);
        try {
            $actual = (new SourceLink(self::URL, $link . '/'))(Foo::class);
        } finally {
            unlink($link);
        }

        $this->assertStringContainsString('URL="' . self::URL . '/Foo.php"', $actual);
    }

    public function testPathSegmentsAreEncoded(): void
    {
        $root = sys_get_temp_dir() . '/' . uniqid('source-link-');
        $class = 'SourceLinkEncoded' . uniqid();
        mkdir($root . '/My Dir#1', 0777, true);
        $file = $root . '/My Dir#1/' . $class . '.php';
        file_put_contents($file, "<?php\nclass {$class} {}\n");
        try {
            require $file;
            $actual = (new SourceLink(self::URL, $root))($class);
        } finally {
            unlink($file);
            rmdir(dirname($file));
            rmdir($root);
        }

        $this->assertStringContainsString('URL="' . self::URL . '/My%20Dir%231/' . $class . '.php"', $actual);
    }

    public function testBackslashInPosixDirectoryNameIsNotASeparator(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('Backslash is a directory separator on Windows');
        }

        $base = sys_get_temp_dir() . '/' . uniqid('source-link-');
        $class = 'SourceLinkBackslash' . uniqid();
        $outside = $base . '/repo\\extra';
        mkdir($base . '/repo', 0777, true);
        mkdir($outside);
        $file = $outside . '/' . $class . '.php';
        file_put_contents($file, "<?php\nclass {$class} {}\n");
        try {
            require $file;
            $sourceLink = new SourceLink(self::URL, $base . '/repo');
            $actual = $sourceLink($class);
            $inBase = (new SourceLink(self::URL, $base))($class);
        } finally {
            unlink($file);
            rmdir($outside);
            rmdir($base . '/repo');
            rmdir($base);
        }

        $this->assertSame('', $actual);
        $this->assertStringContainsString('URL="' . self::URL . '/repo%5Cextra/' . $class . '.php"', $inBase);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidConfigProvider(): array
    {
        return [
            'url only' => [self::URL, ''],
            'root dir only' => ['', __DIR__],
            'missing root dir' => [self::URL, __DIR__ . '/no-such-dir'],
        ];
    }

    /** @dataProvider invalidConfigProvider */
    public function testInvalidConfig(string $sourceUrl, string $rootDir): void
    {
        $this->expectException(InvalidSourceLink::class);

        new SourceLink($sourceUrl, $rootDir);
    }
}
