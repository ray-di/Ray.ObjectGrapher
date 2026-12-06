<?php

declare(strict_types=1);

namespace Ray\ObjectGrapher;

use BEAR\Package\PackageModule;
use BEAR\Resource\Module\ResourceModule;
use PHPUnit\Framework\TestCase;
use Ray\Aop\Matcher;
use Ray\Aop\Pointcut;

use function array_keys;
use function dirname;
use function escapeshellarg;
use function file_put_contents;
use function shell_exec;
use function sprintf;
use function sys_get_temp_dir;
use function tempnam;
use function trim;
use function unlink;

class ObjectVisualGrapherTest extends TestCase
{
    private const SOURCE_URL = 'https://github.com/ray-di/Ray.ObjectGrapher/blob/1.x';

    /** @var ObjectGrapher */
    protected $objectGrapher;

    protected function setUp(): void
    {
        $this->objectGrapher = new ObjectGrapher();
    }

    public function testIsInstanceOfObjectGrapher(): void
    {
        $actual = $this->objectGrapher;
        $this->assertInstanceOf(ObjectGrapher::class, $actual);
    }

    public function testInvoke(): void
    {
        $dot = ($this->objectGrapher)(new FakeModule());
        $this->assertStringContainsString('dependency_Ray_ObjectGrapher_LoggerInterface_ -> class_Ray_ObjectGrapher_DatabaseLogger', $dot);
        $this->assertStringContainsString('class_Ray_ObjectGrapher_DatabaseLogger:p_Ray_ObjectGrapher_DatabaseLogger_construct:e -> dependency_Ray_ObjectGrapher_PdoInterface_', $dot);
        $this->assertStringContainsString('class_Ray_ObjectGrapher_DatabaseLogger:p_Ray_ObjectGrapher_DatabaseLogger_setFoo:e -> dependency_Ray_ObjectGrapher_FooInterface_', $dot);
        $this->assertStringContainsString('dependency_Ray_ObjectGrapher_PdoInterface_ -> class_Ray_ObjectGrapher_PdoProvider [style=dashed, arrowtail=none, arrowhead=onormalonormal]', $dot);
    }

    public function testInvokeBearResource(): void
    {
        $dot = ($this->objectGrapher)(new ResourceModule('a'));
        $this->assertStringContainsString('dependency__BEAR_Resource_Annotation_AppName [style', $dot);
        $this->assertStringContainsString('dependency_BEAR_Resource_ResourceInterface_ -> class_BEAR_Resource_Resource', $dot);
        $this->assertStringContainsString('dependency_BEAR_Resource_SchemeCollectionInterface_ -> class_BEAR_Resource_Module_SchemeCollectionProvider [style=dashed, arrowtail=none, arrowhead=onormalonormal]', $dot);
    }

    public function testInvokeBearPackage(): void
    {
        $dot = ($this->objectGrapher)(new PackageModule());
        $this->assertStringContainsString('_BEAR_Sunday_Provide_Transfer_ConditionalResponseInterface_ -> class_BEAR_Sunday_Provide_Transfer_ConditionalResponse [style=dashed, arrowtail=none, arrowhead=onormal]', $dot);
    }

    public function testNoSourceLinkByDefault(): void
    {
        $dot = ($this->objectGrapher)(new FakeModule());

        $this->assertStringNotContainsString('URL=', $dot);
        $this->assertStringNotContainsString('target=', $dot);
    }

    public function testSourceLinksForClassesAndInterfaces(): void
    {
        $dot = (new ObjectGrapher(self::SOURCE_URL, dirname(__DIR__)))(new FakeModule());

        foreach (['DatabaseLogger', 'LoggerInterface', 'PdoInterface', 'PdoProvider', 'FooInterface', 'Foo'] as $name) {
            $this->assertStringContainsString(sprintf('URL="%s/tests/Fake/%s.php", target="_blank"', self::SOURCE_URL, $name), $dot);
        }
    }

    public function testNoSourceLinksForVendorClasses(): void
    {
        $dot = (new ObjectGrapher(self::SOURCE_URL, dirname(__DIR__)))(new ResourceModule('a'));

        $this->assertStringNotContainsString('URL=', $dot);
    }

    public function testSvgHasSourceLinks(): void
    {
        $dotCommand = trim((string) shell_exec('command -v dot'));
        if ($dotCommand === '') {
            $this->markTestSkipped('Graphviz dot is not installed');
        }

        $dotFile = tempnam(sys_get_temp_dir(), 'grapher');
        file_put_contents($dotFile, (new ObjectGrapher(self::SOURCE_URL, dirname(__DIR__)))(new FakeModule()));
        try {
            $svg = (string) shell_exec(sprintf('%s -Tsvg %s', escapeshellarg($dotCommand), escapeshellarg($dotFile)));
        } finally {
            unlink($dotFile);
        }

        $this->assertStringContainsString(sprintf('<a xlink:href="%s/tests/Fake/DatabaseLogger.php" xlink:title="Ray\ObjectGrapher\DatabaseLogger" target="_blank">', self::SOURCE_URL), $svg);
        $this->assertStringContainsString(sprintf('<a xlink:href="%s/tests/Fake/LoggerInterface.php" xlink:title="Ray\ObjectGrapher\LoggerInterface" target="_blank">', self::SOURCE_URL), $svg);
    }

    public function testConcreteDependencyAnalysisDoesNotMutateModule(): void
    {
        $module = new ConcreteModule();
        $container = $module->getContainer();
        $container->addPointcut(new Pointcut((new Matcher())->any(), (new Matcher())->any(), [DatabaseLogger::class]));
        $keys = array_keys($container->getContainer());
        $pointcuts = $container->getPointcuts();

        $first = ($this->objectGrapher)($module);
        $second = ($this->objectGrapher)($module);

        $this->assertSame($first, $second);
        $this->assertStringContainsString(
            'class_Ray_ObjectGrapher_ConcreteRoot:p_Ray_ObjectGrapher_ConcreteRoot_construct:e -> class_Ray_ObjectGrapher_ConcreteDependency',
            $first
        );
        $this->assertSame($keys, array_keys($container->getContainer()));
        $this->assertSame($pointcuts, $container->getPointcuts());
    }
}
