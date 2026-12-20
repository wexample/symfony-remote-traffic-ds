## Installation

```php
// config/bundles.php — beside symfony-remote-traffic, which keeps what these screens draw
Wexample\SymfonyRemoteTrafficDs\WexampleSymfonyRemoteTrafficDsBundle::class => ['all' => true],
```

```yaml
# config/packages/wexample_symfony_remote_traffic_ds.yaml — optional
wexample_symfony_remote_traffic_ds:
  access_role: ROLE_ADMIN     # who reads the addresses asked and what errors answered
```

The controllers are routed by the application's `routing.controllers` import, like every package of the suite. The pages extend the application's private layout (`@front/layouts/private/layout.html.twig`), as every screen of the suite does, and their assets are built with the application's.
