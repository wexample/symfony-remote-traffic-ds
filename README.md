# symfony-remote-traffic-ds

Version: 2.0.1

The screens of symfony-remote-traffic: what the remotes were asked, how it ended, what an error answered

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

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

`symfony-remote-traffic-ds` holds the screens of `symfony-remote-traffic`: what the application's remotes were asked, drawn with the design system.

- **Every remote** (`/remote/traffic/`): over a day, a week or a month, the requests made, those that failed, the average and the longest time, what was received; their course hour by hour or day by day; a row per remote with its own course; then the latest requests, with what went wrong — the transport's word, and the beginning of what an error answered.
- **One remote** (`/remote/traffic/<key>`): the same for it alone, a row per host it asked. The requests no remote claims — sent by the application through its HttpClient directly — have a page too.

- **In the page of an incident** (`symfony-monitoring-ds`, when the application has it): the requests of the remote the incident is about that failed while it was seen, each with what it was answered. And in the page of a remote, the incidents of that remote, drawn by that bundle. Neither requires the other.

The pages read what is kept and ask nothing of the remotes. They join the menu group of the remotes, beside `symfony-remote-ds`'s own page.
