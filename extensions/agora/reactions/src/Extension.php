<?php

namespace Agora\agora\reactions;

use Agora\Extension\Api;
use Agora\Extension\ExtensionInterface;

class Extension implements ExtensionInterface
{
    public function register(Api $api): void
    {
        $api->addPermission('use_reactions', 'Use reactions');
        $api->addPermission('manage_reactions', 'Manage reactions');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
