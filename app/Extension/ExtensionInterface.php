<?php
/**
 * Moothold Forum — Extension Interface
 * 
 * Every extension bootstrap class must implement this interface.
 */

namespace Moothold\Extension;

interface ExtensionInterface
{
    /**
     * Register routes, events, assets, permissions, etc.
     * @param Api $api
     * @return void
     */
    public function register(Api $api): void;

    /**
     * Called when the extension is booted (after all extensions registered).
     * @return void
     */
    public function boot(): void;

    /**
     * Called when the extension is enabled.
     * @return void
     */
    public function onEnable(): void;

    /**
     * Called when the extension is disabled (keep data intact).
     * @return void
     */
    public function onDisable(): void;

    /**
     * Called when the extension is being uninstalled (data may be removed).
     * @return void
     */
    public function onUninstall(): void;
}
