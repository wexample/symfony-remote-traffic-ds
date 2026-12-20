<?php

namespace Wexample\SymfonyRemoteTrafficDs\Tests\Fixtures\App;

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Wexample\SymfonyCharts\WexampleSymfonyChartsBundle;
use Wexample\SymfonyChartsDs\WexampleSymfonyChartsDsBundle;
use Wexample\SymfonyDesignSystem\WexampleSymfonyDesignSystemBundle;
use Wexample\SymfonyLoader\WexampleSymfonyLoaderBundle;
use Wexample\SymfonyPreference\WexampleSymfonyPreferenceBundle;
use Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle;
use Wexample\SymfonyRemoteTraffic\WexampleSymfonyRemoteTrafficBundle;
use Wexample\SymfonyRemoteTrafficDs\WexampleSymfonyRemoteTrafficDsBundle;
use Wexample\SymfonyRetention\WexampleSymfonyRetentionBundle;
use Wexample\SymfonyRouting\WexampleSymfonyRoutingBundle;
use Wexample\SymfonySecurity\WexampleSymfonySecurityBundle;
use Wexample\SymfonyTemplate\WexampleSymfonyTemplateBundle;
use Wexample\SymfonyTesting\Tests\Fixtures\AbstractFixtureKernel;
use Wexample\SymfonyTranslations\WexampleSymfonyTranslationsBundle;

/**
 * An application showing the traffic screens: the bundles that draw a page,
 * those that keep the traffic, and this one.
 */
class AppKernel extends AbstractFixtureKernel
{
    protected function getFixtureDir(): string
    {
        return __DIR__;
    }

    protected function getExtraBundles(): iterable
    {
        return [
            new WexampleSymfonyLoaderBundle(),
            new WexampleSymfonyTranslationsBundle(),
            new WexampleSymfonyRoutingBundle(),
            new WexampleSymfonyTemplateBundle(),
            new WexampleSymfonyPreferenceBundle(),
            new WexampleSymfonyDesignSystemBundle(),
            new WexampleSymfonyChartsBundle(),
            new WexampleSymfonyChartsDsBundle(),
            new WexampleSymfonySecurityBundle(),
            new WexampleSymfonyRemoteBundle(),
            new WexampleSymfonyRetentionBundle(),
            new WexampleSymfonyRemoteTrafficBundle(),
            new WexampleSymfonyRemoteTrafficDsBundle(),
        ];
    }

    protected function configuresItsOwnSecurity(): bool
    {
        return true;
    }

    protected function getConfigFiles(): array
    {
        return [__DIR__.'/config/config.yaml'];
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(__DIR__.'/../../../src/Controller/', 'attribute');
        $routes->import(__DIR__.'/Controller/', 'attribute');
    }
}
