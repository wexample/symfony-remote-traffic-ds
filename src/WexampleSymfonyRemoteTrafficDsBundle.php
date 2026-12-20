<?php

namespace Wexample\SymfonyRemoteTrafficDs;

use Wexample\SymfonyHelpers\Class\AbstractBundle;
use Wexample\SymfonyHelpers\Helper\BundleHelper;
use Wexample\SymfonyHelpers\Interface\LoaderBundleInterface;

/**
 * The screens of symfony-remote-traffic: what the remotes were asked over a
 * period, remote by remote, and the latest requests with what an error
 * answered.
 */
class WexampleSymfonyRemoteTrafficDsBundle extends AbstractBundle implements LoaderBundleInterface
{
    public static function getLoaderFrontPaths(): array
    {
        return [
            BundleHelper::getBundleCssAlias(static::class) => __DIR__.'/../assets/',
        ];
    }
}
