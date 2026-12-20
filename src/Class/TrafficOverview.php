<?php

namespace Wexample\SymfonyRemoteTrafficDs\Class;

use Wexample\SymfonyRemoteTraffic\Class\TrafficSummary;
use Wexample\SymfonyRemoteTraffic\Entity\TrafficCall;

/**
 * What a traffic screen draws for one period: of every remote, or of one.
 */
final readonly class TrafficOverview
{
    /**
     * @param int                                                       $hours     the period, ending now
     * @param bool                                                      $daily     whether the slots are days rather than hours
     * @param list<TrafficSummary>                                      $summaries a row per remote, or per host of the one remote
     * @param list<array{label: string, calls: int, failures: int}>     $slots     the period cut in hours or days (UTC), every one of them present
     * @param array<string, list<int>>                                  $trends    the calls of each remote per slot, by its key — `` for none
     * @param list<TrafficCall>                                         $latest    the last started first
     */
    public function __construct(
        public int $hours,
        public bool $daily,
        public int $calls,
        public int $failures,
        public int $averageDurationMs,
        public int $maxDurationMs,
        public int $receivedBytes,
        public array $summaries,
        public array $slots,
        public array $trends,
        public array $latest,
    ) {
    }

    /**
     * The share of the calls that failed, from 0 to 1; 0 when none was made.
     */
    public function getFailureRate(): float
    {
        return 0 === $this->calls ? 0.0 : $this->failures / $this->calls;
    }
}
