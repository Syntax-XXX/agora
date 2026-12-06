<?php
namespace Moothold\test\reactions;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

class Extension implements ExtensionInterface {
    public function register(Api $api): void {
        $api->addPermission('use_reactions', 'Use use_reactions'); $api->addPermission('manage_reactions', 'Use manage_reactions');
    }
    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
