<?php
/**
 * Unit tests for ExtensionManager
 */
require_once __DIR__ . '/../../app/Extension/ExtensionInterface.php';
require_once __DIR__ . '/../../app/Extension/Api.php';
require_once __DIR__ . '/../../app/Extension/ExtensionManager.php';
require_once __DIR__ . '/../../app/Extension/MigrationRunner.php';

use Moothold\Extension\ExtensionManager;

class ExtensionManagerTest {
    private $tmpDir;
    private $manager;

    public function setUp(): void {
        $this->tmpDir = sys_get_temp_dir() . '/moothold-ext-test-' . uniqid();
        mkdir($this->tmpDir . '/storage', 0755, true);
        mkdir($this->tmpDir . '/extensions', 0755, true);
        
        // Create a minimal extension.json
        $extData = [
            'id' => 'test/ext-one',
            'name' => ['en' => 'Test Ext One'],
            'version' => '1.0.0',
            'bootstrap' => 'src/Extension.php',
        ];
        $this->writeExtension('test/ext-one', '1.0.0', $extData);
        
        $this->manager = new ExtensionManager($this->tmpDir);
    }

    public function tearDown(): void {
        if (is_dir($this->tmpDir)) {
            self::rrmdir($this->tmpDir);
        }
    }

    private function writeExtension($name, $version, $data = []) {
        $dir = $this->tmpDir . '/extensions/' . $name;
        mkdir($dir, 0755, true);
        $config = array_merge([
            'id' => $name,
            'name' => ['en' => ucfirst(str_replace('/', '-', $name))],
            'version' => $version,
            'type' => 'extension',
        ], $data);
        file_put_contents($dir . '/extension.json', json_encode($config, JSON_PRETTY_PRINT));
    }

    private static function rrmdir($dir) {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::rrmdir($path) : unlink($path);
        }
        rmdir($dir);
    }

    // ─── Tests ──────────────────────────────────────────────────

    public function testListExtensions(): void {
        $this->writeExtension('test/ext-two', '2.0.0');
        $result = $this->manager->listExtensions();
        assert(count($result) >= 2, "Should find at least 2 extensions, got " . count($result));
        assert($result[0]['id'] === 'test/ext-one', "First extension ID: " . ($result[0]['id'] ?? 'null'));
        assert($result[0]['enabled'] === true, "Extension should be enabled by default");
        echo "  PASS testListExtensions\n";
    }

    public function testEnableDisable(): void {
        // Create extension then disable and re-enable
        $this->writeExtension('test/ext-two', '1.0.0');
        assert($this->manager->enableExtension('test/ext-two')['ok'] === true);
        
        $ext = $this->manager->getInstalledExtension('test/ext-two');
        assert($ext['enabled'] === true, "Should be enabled");
        
        assert($this->manager->disableExtension('test/ext-two')['ok'] === true);
        $ext = $this->manager->getInstalledExtension('test/ext-two');
        assert($ext['enabled'] === false, "Should be disabled");
        
        echo "  PASS testEnableDisable\n";
    }

    public function testEnableNonExistent(): void {
        $result = $this->manager->enableExtension('nonexistent/ext');
        assert($result['ok'] === false, "Should fail for nonexistent");
        echo "  PASS testEnableNonExistent\n";
    }

    public function testDisableNonExistent(): void {
        $result = $this->manager->disableExtension('nonexistent/ext');
        assert($result['ok'] === false, "Should fail for nonexistent");
        echo "  PASS testDisableNonExistent\n";
    }

    public function testUpdate(): void {
        // Update version 1.0.0 -> 2.0.0
        $this->writeExtension('test/ext-one', '1.0.0');
        $result = $this->manager->updateExtension('test/ext-one', '2.0.0');
        assert($result['ok'] === true, "Update should succeed: " . ($result['message'] ?? ''));
        
        $ext = $this->manager->getInstalledExtension('test/ext-one');
        assert($ext['version'] === '2.0.0', "Version should be 2.0.0, got " . $ext['version']);
        
        echo "  PASS testUpdate\n";
    }

    public function testUninstall(): void {
        $this->writeExtension('test/ext-two', '1.0.0');
        assert($this->manager->uninstallExtension('test/ext-two')['ok'] === true);
        assert(!is_dir($this->tmpDir . '/extensions/test/ext-two'), "Extension dir should be removed");
        
        echo "  PASS testUninstall\n";
    }

    public function testUninstallNonExistent(): void {
        $result = $this->manager->uninstallExtension('nonexistent/ext');
        assert($result['ok'] === false, "Should fail for nonexistent");
        echo "  PASS testUninstallNonExistent\n";
    }

    public function testSafeMode(): void {
        // Safe mode should disable all extensions
        $this->writeExtension('test/ext-two', '1.0.0');
        
        // Normal: both enabled
        $before = $this->manager->listExtensions();
        foreach ($before as $ext) {
            assert($ext['enabled'] === true, "All should be enabled before safe mode");
        }
        
        // Enable safe mode
        $result = $this->manager->enableSafeMode();
        assert($result['ok'] === true);
        
        // All should now be disabled
        $after = $this->manager->listExtensions();
        foreach ($after as $ext) {
            assert($ext['enabled'] === false, "Extension should be disabled in safe mode: " . $ext['id']);
        }
        
        // Disable safe mode
        $result = $this->manager->disableSafeMode();
        assert($result['ok'] === true);
        
        echo "  PASS testSafeMode\n";
    }

    public function testIsSafeMode(): void {
        assert($this->manager->isSafeMode() === false, "Should not be safe mode initially");
        
        $this->manager->enableSafeMode();
        assert($this->manager->isSafeMode() === true, "Should be safe mode");
        
        $this->manager->disableSafeMode();
        assert($this->manager->isSafeMode() === false, "Should not be safe mode after disable");
        
        echo "  PASS testIsSafeMode\n";
    }

    public function testSemverCompare(): void {
        // ExtensionManager should have a semver compare helper
        // 1.0.0 < 2.0.0
        assert($this->manager->semverCompare('1.0.0', '2.0.0') < 0, "1.0.0 should be < 2.0.0");
        // 2.0.0 == 2.0.0
        assert($this->manager->semverCompare('2.0.0', '2.0.0') === 0, "2.0.0 should be == 2.0.0");
        // 3.0.0 > 2.0.0
        assert($this->manager->semverCompare('3.0.0', '2.0.0') > 0, "3.0.0 should be > 2.0.0");
        // 1.0.1 > 1.0.0
        assert($this->manager->semverCompare('1.0.1', '1.0.0') > 0, "1.0.1 should be > 1.0.0");
        // 1.1.0 > 1.0.0
        assert($this->manager->semverCompare('1.1.0', '1.0.0') > 0, "1.1.0 should be > 1.0.0");
        
        echo "  PASS testSemverCompare\n";
    }

    public function testHasVersionUpgrade(): void {
        assert($this->manager->hasVersionUpgrade('1.0.0', '2.0.0') === true, "1.0.0 -> 2.0.0 is upgrade");
        assert($this->manager->hasVersionUpgrade('2.0.0', '1.0.0') === false, "2.0.0 -> 1.0.0 is not upgrade");
        assert($this->manager->hasVersionUpgrade('1.0.0', '1.0.0') === false, "1.0.0 -> 1.0.0 is no change");
        
        echo "  PASS testHasVersionUpgrade\n";
    }

    public function testGetInstalledExtension(): void {
        $ext = $this->manager->getInstalledExtension('test/ext-one');
        assert($ext['id'] === 'test/ext-one', "Should find extension");
        assert($ext['version'] === '1.0.0', "Version should be 1.0.0");
        
        $result = $this->manager->getInstalledExtension('nonexistent/ext');
        assert($result === null, "Should return null for nonexistent");
        
        echo "  PASS testGetInstalledExtension\n";
    }

    public function runAll(): int {
        $tests = [
            'testListExtensions',
            'testEnableDisable',
            'testEnableNonExistent',
            'testDisableNonExistent',
            'testUpdate',
            'testUninstall',
            'testUninstallNonExistent',
            'testSafeMode',
            'testIsSafeMode',
            'testSemverCompare',
            'testHasVersionUpgrade',
            'testGetInstalledExtension',
        ];
        
        $passed = 0;
        $failed = 0;
        
        foreach ($tests as $test) {
            $this->setUp();
            try {
                $this->$test();
                $passed++;
            } catch (AssertionError $e) {
                echo "  FAIL $test: " . $e->getMessage() . "\n";
                $failed++;
            }
            $this->tearDown();
        }
        
        echo "\nExtensionManager: $passed/$tests passed, $failed failed\n";
        return $failed;
    }
}

$test = new ExtensionManagerTest();
exit($test->runAll());
