<?php

declare(strict_types=1);

namespace kim\present\pluginreplacer\tests;

use kim\present\pluginreplacer\PluginReplacer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Exception\FileNotFoundException;

final class PluginReplacerTest extends TestCase{

    private string $dir;
    private string $pluginsDir;
    private string $replacementsDir;

    protected function setUp() : void{
        if(ini_get('phar.readonly')){
            self::markTestSkipped('Creating phars requires phar.readonly=0');
        }
        $this->dir = sys_get_temp_dir() . '/pluginreplacer-test-' . bin2hex(random_bytes(4));
        $this->pluginsDir = $this->dir . '/plugins';
        $this->replacementsDir = $this->dir . '/plugin_replace';
        mkdir($this->pluginsDir, 0777, true);
        mkdir($this->replacementsDir, 0777, true);
    }

    protected function tearDown() : void{
        if(!isset($this->dir) || !is_dir($this->dir)){
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach($files as $file){
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->dir);
    }

    private function createPhar(string $dir, string $fileName, string $pluginYml) : string{
        $path = "$dir/$fileName";
        $phar = new \Phar($path);
        $phar->addFromString('plugin.yml', $pluginYml);
        unset($phar);
        return $path;
    }

    private function createReplacer(bool $allowDowngrade = false) : PluginReplacer{
        return new PluginReplacer($this->replacementsDir, $this->pluginsDir, $this->createStub(\Logger::class), $allowDowngrade);
    }

    public function testReadPluginInfo() : void{
        $path = $this->createPhar($this->pluginsDir, 'a.phar', "name: Foo\nversion: 1.2.3\n");
        self::assertSame(['Foo', '1.2.3'], PluginReplacer::readPluginInfo($path));
    }

    public function testReadPluginInfoCastsNumericVersion() : void{
        $path = $this->createPhar($this->pluginsDir, 'a.phar', "name: Foo\nversion: 2.0\n");
        self::assertSame(['Foo', '2'], PluginReplacer::readPluginInfo($path));
    }

    public function testReadPluginInfoFailures() : void{
        try{
            PluginReplacer::readPluginInfo($this->pluginsDir . '/missing.phar');
            self::fail('Expected FileNotFoundException');
        }catch(FileNotFoundException){
        }

        $path = $this->createPhar($this->pluginsDir, 'a.phar', "name: Foo\n");
        $this->expectException(\InvalidArgumentException::class);
        PluginReplacer::readPluginInfo($path);
    }

    public function testPluginFileName() : void{
        self::assertSame('Foo_v1.0.0.phar', PluginReplacer::getPluginFileName('Foo', '1.0.0'));
        self::assertSame('Foo_Bar_v1.0.0_.._x.phar', PluginReplacer::getPluginFileName('Foo Bar', '1.0.0/../x'));
    }

    public function testReplacesTheOldPluginWithTheSameName() : void{
        $old = $this->createPhar($this->pluginsDir, 'foo-old.phar', "name: Foo\nversion: 1.0.0\n");
        $other = $this->createPhar($this->pluginsDir, 'bar.phar', "name: Bar\nversion: 1.0.0\n");
        $new = $this->createPhar($this->replacementsDir, 'whatever.phar', "name: foo\nversion: 1.1.0\n");

        $this->createReplacer()->replaceAll();

        self::assertFileDoesNotExist($old);
        self::assertFileDoesNotExist($new);
        self::assertFileExists($other);
        self::assertFileExists($this->pluginsDir . '/foo_v1.1.0.phar');
        self::assertFileExists($this->replacementsDir . '/backup/foo-old.phar');
        self::assertSame([], glob($this->pluginsDir . '/.*.tmp'));
    }

    public function testSkipsLowerVersionUnlessAllowed() : void{
        $old = $this->createPhar($this->pluginsDir, 'foo.phar', "name: Foo\nversion: 1.10.0\n");
        $new = $this->createPhar($this->replacementsDir, 'foo.phar', "name: Foo\nversion: 1.9.0\n");

        $this->createReplacer()->replaceAll();
        self::assertFileExists($old);
        self::assertFileExists($new);

        $this->createReplacer(allowDowngrade: true)->replaceAll();
        self::assertFileDoesNotExist($old);
        self::assertFileExists($this->pluginsDir . '/Foo_v1.9.0.phar');
    }

    public function testInstallsNewPluginAndIgnoresInvalidFiles() : void{
        $this->createPhar($this->replacementsDir, 'broken.phar', "version: 1.0.0\n");
        file_put_contents($this->replacementsDir . '/notes.txt', 'ignored');
        $this->createPhar($this->replacementsDir, 'new.phar', "name: New\nversion: 1.0.0\n");

        $this->createReplacer()->replaceAll();

        self::assertFileExists($this->pluginsDir . '/New_v1.0.0.phar');
        self::assertFileExists($this->replacementsDir . '/broken.phar');
        self::assertFileExists($this->replacementsDir . '/notes.txt');
    }

    public function testMissingReplacementDirectoryIsIgnored() : void{
        rmdir($this->replacementsDir);
        $this->createReplacer()->replaceAll();
        self::assertSame([], glob($this->pluginsDir . '/*'));
    }
}
