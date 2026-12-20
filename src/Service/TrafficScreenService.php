<?php

namespace Wexample\SymfonyRemoteTrafficDs\Service;

use DateTimeImmutable;
use DateTimeZone;
use Wexample\SymfonyRemoteTraffic\Class\TrafficSummary;
use Wexample\SymfonyRemoteTraffic\Entity\TrafficCall;
use Wexample\SymfonyRemoteTraffic\Repository\TrafficCallRepository;
use Wexample\SymfonyRemoteTrafficDs\Class\TrafficOverview;

/**
 * What the traffic screens draw, read once per page: the figures of a period,
 * its course hour by hour or day by day, a row per remote or per host, and the
 * latest requests — or the failures of one remote around a moment.
 */
class TrafficScreenService
{
    /** The periods the screens offer, in hours: a day, a week, a month. */
    public const array PERIODS = [24, 168, 720];

    /** A period longer than this is drawn day by day. */
    public const int HOURLY_UP_TO = 48;

    public const int LATEST = 50;

    /** A request starts before it fails: one that began this long before a failure was seen is told with it. */
    public const string AROUND_BEFORE = '-5 minutes';

    public const string AROUND_AFTER = '+1 minute';

    public const int AROUND_LIMIT = 20;

    public function __construct(
        private readonly TrafficCallRepository $calls,
    ) {
    }

    /**
     * @param string|null $remoteKey one remote, `` for the requests no remote claims; null for them all
     */
    public function getOverview(
        int $hours,
        ?string $remoteKey = null,
        bool $failedOnly = false,
        ?DateTimeImmutable $now = null,
    ): TrafficOverview {
        $to = ($now ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('UTC'));
        $from = $to->modify(sprintf('-%d hours', $hours));
        $daily = $hours > self::HOURLY_UP_TO;
        // Past the last slot: a call made this very second is in.
        $until = $to->modify('+1 second');

        $summaries = null === $remoteKey
            ? $this->calls->summarizePerRemote($from, $until)
            : $this->calls->summarize($from, $until, $remoteKey);
        $calls = array_sum(array_map(static fn (TrafficSummary $summary): int => $summary->calls, $summaries));

        return new TrafficOverview(
            $hours,
            $daily,
            $calls,
            array_sum(array_map(static fn (TrafficSummary $summary): int => $summary->failures, $summaries)),
            // The average of every call, each row weighing what it counts.
            0 === $calls ? 0 : (int) round(array_sum(array_map(static fn (TrafficSummary $summary): int => $summary->averageDurationMs * $summary->calls, $summaries)) / $calls),
            [] === $summaries ? 0 : max(array_map(static fn (TrafficSummary $summary): int => $summary->maxDurationMs, $summaries)),
            array_sum(array_map(static fn (TrafficSummary $summary): int => $summary->receivedBytes, $summaries)),
            $summaries,
            $this->cut($this->calls->countPerHour($from, $until, $remoteKey), $from, $to, $daily),
            null === $remoteKey
                ? array_map(
                    fn (array $hours): array => array_column($this->cut(array_map(static fn (int $count): array => ['calls' => $count, 'failures' => 0], $hours), $from, $to, $daily), 'calls'),
                    $this->calls->countPerHourPerRemote($from, $until)
                )
                : [],
            $this->calls->findRecent(self::LATEST, $remoteKey, $failedOnly),
        );
    }

    /**
     * The requests of a remote that failed around a span of time — the one an
     * incident about it was seen over —, the last started first: what it was
     * answered while it went wrong. Without a span, its latest failures.
     *
     * @return list<TrafficCall>
     */
    public function getFailuresAround(
        string $remoteKey,
        ?DateTimeImmutable $from = null,
        ?DateTimeImmutable $to = null,
    ): array {
        return $this->calls->findRecent(
            self::AROUND_LIMIT,
            $remoteKey,
            true,
            $from?->modify(self::AROUND_BEFORE),
            $to?->modify(self::AROUND_AFTER),
        );
    }

    /**
     * The period as slots following one another, each present whether or not
     * a call was made in it: hours, or days summed up from them.
     *
     * @param array<string, array{calls: int, failures: int}> $hours by `Y-m-d H`, UTC
     *
     * @return list<array{label: string, calls: int, failures: int}>
     */
    private function cut(
        array $hours,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        bool $daily
    ): array {
        $slots = [];

        for ($hour = $from->setTime((int) $from->format('H'), 0); $hour <= $to; $hour = $hour->modify('+1 hour')) {
            $key = $daily ? $hour->format('Y-m-d') : $hour->format('Y-m-d H');
            $slots[$key] ??= ['label' => $daily ? $hour->format('d/m') : $hour->format('H:00'), 'calls' => 0, 'failures' => 0];
            $slots[$key]['calls'] += $hours[$hour->format('Y-m-d H')]['calls'] ?? 0;
            $slots[$key]['failures'] += $hours[$hour->format('Y-m-d H')]['failures'] ?? 0;
        }

        return array_values($slots);
    }
}
