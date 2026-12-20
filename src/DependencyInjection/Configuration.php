<?php

namespace Wexample\SymfonyRemoteTrafficDs\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyHelpers\Helper\RoleHelper;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_traffic_ds');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('access_role')
                    ->defaultValue(RoleHelper::ROLE_ADMIN)
                    ->info('Role required to see what the remotes were asked: addresses, and what errors answered.')
                ->end()
            ->end();

        return $treeBuilder;
    }
}
