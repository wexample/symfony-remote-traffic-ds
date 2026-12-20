## The pages

| Route | Address | What it draws |
|---|---|---|
| `remote_traffic_index` | `/remote/traffic/` | Every remote: figures, course, a row per remote, the latest requests |
| `remote_traffic_show` | `/remote/traffic/<key>` | One remote: figures, course, a row per host, its latest requests; `-` for the requests no remote claims |

Both follow two parameters of their address: `hours` — `24`, `168` or `720`, a day by default — and `failed`, which keeps among the latest requests those that failed. The figures and the course are always of every request of the period: a period is drawn hour by hour up to two days, day by day past that, in UTC.

A remote is called by the label the application gives it (`RemoteInterface::getLabel()`); one it no longer declares, whose requests are still kept, by its key.

## In the menu

The page of every remote joins the menu group of the remotes, `RemoteController::MENU_GROUP` of `symfony-remote-ds`, after that bundle's own page. An application draws the group where it wants it:

```twig
{{ menu_items('remote') }}
```

## From code

`TrafficScreenService::getOverview($hours, $remoteKey, $failedOnly)` gives what a page draws as a `TrafficOverview`: the totals of the period, its slots — each present, a call made in it or not —, a `TrafficSummary` per remote or per host, the course of each remote, and the latest requests.

## What is shown, and to whom

An address and what an error answered may say much of what the application does. The pages are open to `access_role` only, and show what `symfony-remote-traffic` kept: no credential — see its page on keeping a secret out of it. What an error answered is shown as text, never as markup.
