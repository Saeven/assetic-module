<?php

declare(strict_types=1);

namespace Fabiang\AsseticBundle;

use Laminas\EventManager\EventInterface;
use Laminas\ModuleManager\Feature\BootstrapListenerInterface;
use Laminas\ModuleManager\Feature\ConfigProviderInterface;
use Laminas\Mvc\MvcEvent;

class Module implements ConfigProviderInterface, BootstrapListenerInterface
{

    /**
     * Listen to the bootstrap event
     */
    public function onBootstrap(EventInterface $e): void
    {
        /** @var MvcEvent $e */
        // Only attach the Listener if the request came in through http(s)
        if (!$this->isCli()) {
            $app = $e->getApplication();

            $app->getServiceManager()->get(Listener::class)->attach($app->getEventManager());
        }
    }

    /**
     * Whether the current request runs on the command line.
     */
    protected function isCli(): bool
    {
        return PHP_SAPI === 'cli';
    }

    /**
     * Returns configuration to merge with application configuration
     */
    public function getConfig(): iterable
    {
        return require __DIR__ . '/../config/module.config.php';
    }

}
