<?php

namespace Wexample\SymfonyRemoteTrafficDs\Traits;

use Wexample\SymfonyHelpers\Traits\BundleClassTrait;
use Wexample\SymfonyRemoteTrafficDs\WexampleSymfonyRemoteTrafficDsBundle;

trait SymfonyRemoteTrafficDsBundleClassTrait
{
    use BundleClassTrait;

    public static function getBundleClassName(): string
    {
        return WexampleSymfonyRemoteTrafficDsBundle::class;
    }
}
