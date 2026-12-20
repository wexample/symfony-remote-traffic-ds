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

## With the incidents

Two pages are shared with `symfony-monitoring-ds`, each bundle drawing a part of the other's through a zone (`page_sections`, design system). Neither requires the other: alone, each page is drawn without that part.

| Zone | Opened by | Handed | Joined by |
|---|---|---|---|
| `remote` (`TrafficController::ZONE_REMOTE`) | the page of one remote, under its figures — not for the requests no remote claims | `key` | `symfony-monitoring-ds`: the incidents of that remote |
| `monitoring_incident` (`TrafficController::ZONE_INCIDENT`) | `symfony-monitoring-ds`, in the page of an incident | `type` and `key` of what the incident is about, the dates it was seen `from` and `to` | `remote_traffic_section_incident`: when the type is `remote`, the requests of that remote that failed over those dates, with what each was answered and the way to the rest |

A request starts before it fails: those told with an incident are the ones started from five minutes before it was first seen, up to a minute after it was last. An incident no request failed over — an anomaly in what was answered — says so.

A section is drawn for whoever may open it: someone reading the incidents and not the traffic gets the page of the incident without the requests, and the other way round. Opened alone, a section is no page — a 404.

## The table of requests

The requests are drawn by a component, which brings its stylesheet wherever it is drawn — a page of the application's own as well:

```twig
{{ traffic_calls(calls, { remote_key: 'kraken', labels: labels, empty_label: 'Nothing failed.' }) }}
```

`remote_key` says the requests are all one remote's, which needs no column; `labels` names the remotes by their key; `empty_label` says what an empty list means.

## From code

`TrafficScreenService::getOverview($hours, $remoteKey, $failedOnly)` gives what a page draws as a `TrafficOverview`: the totals of the period, its slots — each present, a call made in it or not —, a `TrafficSummary` per remote or per host, the course of each remote, and the latest requests.

`TrafficScreenService::getFailuresAround($remoteKey, $from, $to)` gives the requests of a remote that failed around a span of time, the last started first — its latest failures when no span is given.

## What is shown, and to whom

An address and what an error answered may say much of what the application does. The pages are open to `access_role` only, and show what `symfony-remote-traffic` kept: no credential — see its page on keeping a secret out of it. What an error answered is shown as text, never as markup.
