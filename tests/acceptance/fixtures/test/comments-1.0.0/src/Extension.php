<?php
namespace Moothold\test\comments;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

class Extension implements ExtensionInterface {
    public function register(Api $api): void {
        $api->addPermission('use_comments', 'Use use_comments');
    }
    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
