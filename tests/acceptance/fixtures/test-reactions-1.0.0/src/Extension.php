<?php
namespace Agora\test\reactions;

use Agora\Extension\Api;
use Agora\Extension\ExtensionInterface;

class Extension implements ExtensionInterface {
    public function register(Api $api): void {
        $api->addPermission('use_reactions', 'Use use_reactions');
    }
    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
