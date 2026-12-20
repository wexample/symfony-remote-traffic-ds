<?php

namespace Wexample\SymfonyRemoteTrafficDs\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;

class WexampleSymfonyRemoteTrafficDsExtension extends AbstractWexampleSymfonyExtension
{
    public const string PARAMETER_ACCESS_ROLE = 'wexample_symfony_remote_traffic_ds.access_role';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $this->loadConfig(
            __DIR__,
            $container
        );

        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter(self::PARAMETER_ACCESS_ROLE, $config['access_role']);
    }
}
