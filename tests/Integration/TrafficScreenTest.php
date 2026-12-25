<?php

namespace Wexample\SymfonyRemoteTrafficDs\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Wexample\PhpRemote\Class\RemoteCall;
use Wexample\SymfonyRemoteTraffic\Service\TrafficRecorder;
use Wexample\SymfonyRemoteTrafficDs\Class\TrafficOverview;
use Wexample\SymfonyRemoteTrafficDs\Service\TrafficScreenService;

/**
 * A known traffic, kept as the remotes would report it, then read by the
 * service the screens draw from and by the pages themselves.
 */
class TrafficScreenTest extends WebTestCase
{
    private KernelBrowser $client;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The traffic is kept in memory: a kernel started again between two requests would start without it.
        $this->client->disableReboot();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        /** @var TrafficRecorder $recorder */
        $recorder = self::getContainer()->get('test.traffic_recorder');

        foreach ([
            // remote, address, status, ms, received, when, error, excerpt
            ['kraken', 'https://api.kraken.test/0/public/Ticker?pair=XBTEUR', 200, 120.0, 900, '-3 hours', null, null],
            ['kraken', 'https://api.kraken.test/0/public/Ticker?pair=ETHEUR', 200, 80.0, 700, '-2 hours', null, null],
            ['kraken', 'https://api.kraken.test/0/private/Balance', 503, 400.0, 30, '-2 hours', null, '<h1>Service unavailable</h1>'],
            ['kraken', 'https://futures.kraken.test/derivatives/api/v3/tickers', 200, 60.0, 5000, '-1 hour', null, null],
            ['ecb', 'https://data.ecb.test/rates.xml', 0, 10000.0, 0, '-1 hour', 'Idle timeout reached.', null],
            [null, 'http://localhost:3000/render', 200, 15.0, 100, '-30 minutes', null, null],
            ['kraken', 'https://api.kraken.test/0/public/Time', 200, 50.0, 10, '-3 days', null, null],
        ] as [$remote, $url, $status, $duration, $received, $when, $error, $excerpt]) {
            $recorder->record(new RemoteCall($remote, 'GET', $url, $status, $duration, $error, $excerpt, 0, $received, $this->now->modify($when)));
        }

        $recorder->flush();
    }

    /**
     * As the user the fixture's firewall knows under that name.
     */
    private function signIn(string $identifier): void
    {
        $this->client->loginUser(
            self::getContainer()->get('security.user.provider.concrete.fixture')->loadUserByIdentifier($identifier),
            'main'
        );
    }

    private function overview(int $hours, ?string $remoteKey = null, bool $failedOnly = false): TrafficOverview
    {
        /** @var TrafficScreenService $screen */
        $screen = self::getContainer()->get('test.traffic_screen');

        return $screen->getOverview($hours, $remoteKey, $failedOnly, $this->now);
    }

    public function testADayIsSummedUpHourByHourARowPerRemote(): void
    {
        $overview = $this->overview(24);

        $this->assertSame([6, 2, 6730], [$overview->calls, $overview->failures, $overview->receivedBytes]);
        // (120 + 80 + 400 + 60 + 10000 + 15) / 6, each row weighing what it counts.
        $this->assertEqualsWithDelta(1779, $overview->averageDurationMs, 1);
        $this->assertSame(10000, $overview->maxDurationMs);
        $this->assertEqualsWithDelta(1 / 3, $overview->getFailureRate(), 0.001);
        $this->assertFalse($overview->daily);

        // Twenty-five hours: the one the period begins in, and each up to the present one.
        $this->assertCount(25, $overview->slots);
        $this->assertSame(6, array_sum(array_column($overview->slots, 'calls')));
        $this->assertSame(2, array_sum(array_column($overview->slots, 'failures')));
        $this->assertSame($this->now->format('H:00'), $overview->slots[24]['label']);

        $this->assertSame(['kraken', 'ecb', null], array_map(static fn ($summary) => $summary->remoteKey, $overview->summaries));
        $this->assertSame(2, $overview->summaries[0]->hosts);
        $this->assertSame(4, array_sum($overview->trends['kraken']));
        $this->assertCount(25, $overview->trends['kraken']);
        $this->assertSame(1, array_sum($overview->trends['']));
        // The latest requests are the latest, whatever the period: the one of three days ago is among them.
        $this->assertCount(7, $overview->latest);
    }

    public function testAWeekIsSummedUpDayByDay(): void
    {
        $overview = $this->overview(168);

        $this->assertTrue($overview->daily);
        $this->assertSame(7, $overview->calls);
        $this->assertContains(count($overview->slots), [8, 7]);
        $this->assertSame(7, array_sum(array_column($overview->slots, 'calls')));
        $this->assertSame($this->now->format('d/m'), $overview->slots[array_key_last($overview->slots)]['label']);
    }

    public function testOneRemoteIsSummedUpHostByHostWithItsFailuresAlone(): void
    {
        $overview = $this->overview(24, 'kraken', true);

        $this->assertSame([4, 1], [$overview->calls, $overview->failures]);
        $this->assertSame(['api.kraken.test', 'futures.kraken.test'], array_map(static fn ($summary) => $summary->host, $overview->summaries));
        $this->assertSame([], $overview->trends);
        $this->assertCount(1, $overview->latest);
        $this->assertSame('<h1>Service unavailable</h1>', $overview->latest[0]->getExcerpt());

        $unclaimed = $this->overview(24, '');
        $this->assertSame(1, $unclaimed->calls);
        $this->assertSame(1, array_sum(array_column($unclaimed->slots, 'calls')));
    }

    public function testAPeriodWithoutARequestIsDrawnEmpty(): void
    {
        $overview = $this->overview(24, 'unknown');

        $this->assertSame([0, 0, 0, 0], [$overview->calls, $overview->failures, $overview->averageDurationMs, $overview->maxDurationMs]);
        $this->assertSame(0.0, $overview->getFailureRate());
        $this->assertCount(25, $overview->slots);
    }

    public function testThePageOfEveryRemoteIsDrawn(): void
    {
        $this->signIn('admin');

        $this->client->request('GET', '/remote/traffic/');
        $html = (string) $this->client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Kraken exchange', $html);
        $this->assertStringContainsString('2 hosts', $html);
        $this->assertStringContainsString('data.ecb.test', $html);
        $this->assertStringContainsString('Idle timeout reached.', $html);
        // What an error answered is shown as it came, never as markup.
        $this->assertStringContainsString('&lt;h1&gt;Service unavailable&lt;/h1&gt;', $html);
        $this->assertStringContainsString('/remote/traffic/kraken', $html);
        $this->assertStringContainsString('/remote/traffic/-', $html);
    }

    public function testTheCourseOfThePeriodIsHandedToItsChart(): void
    {
        $this->signIn('admin');

        $this->client->request('GET', '/remote/traffic/kraken');
        $html = (string) $this->client->getResponse()->getContent();

        // What the page hands its components, read as the front-end reads it.
        $this->assertSame(1, preg_match('/layoutRenderData = (\{.*\});/', $html, $match));
        $chart = array_values(array_filter(
            json_decode($match[1], true, 512, JSON_THROW_ON_ERROR)['page']['components'],
            static fn (array $component): bool => str_ends_with($component['view'], '/components/chart/chart')
        ))[0]['options'];

        $this->assertSame('bar', $chart['type']);
        $this->assertTrue($chart['stacked']);
        $this->assertCount(25, $chart['data']['categories']);
        $this->assertSame(['Answered', 'Failed'], array_column($chart['data']['series'], 'name'));
        $this->assertSame([3, 1], array_map(array_sum(...), array_column($chart['data']['series'], 'values')));
    }

    public function testThePageOfOneRemoteIsDrawn(): void
    {
        $this->signIn('admin');

        $this->client->request('GET', '/remote/traffic/kraken?failed=1');
        $html = (string) $this->client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Kraken exchange', $html);
        $this->assertStringContainsString('futures.kraken.test', $html);
        $this->assertStringContainsString('/0/private/Balance', $html);
        $this->assertStringNotContainsString('pair=XBTEUR', $html);
        $this->assertStringNotContainsString('data.ecb.test', $html);

        $this->client->request('GET', '/remote/traffic/-');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('localhost:3000', (string) $this->client->getResponse()->getContent());
    }

    public function testWhatIsNoRequestSaysHowItEndedInPlaceOfAStatus(): void
    {
        /** @var TrafficRecorder $recorder */
        $recorder = self::getContainer()->get('test.traffic_recorder');
        // Two sessions with a mail server: no status is answered in either.
        $recorder->record(new RemoteCall('imap', 'IMAP', 'imaps://mail.example.org:993', null, 840.0, null, null, 120, 4096, $this->now->modify('-2 minutes')));
        $recorder->record(new RemoteCall('imap', 'IMAP', 'imaps://mail.example.org:993', null, 15.0, 'Connection refused.', null, 0, 0, $this->now->modify('-1 minute')));
        $recorder->flush();

        $this->signIn('admin');
        $this->client->request('GET', '/remote/traffic/imap');
        $html = (string) $this->client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('imaps://mail.example.org:993', $html);
        $this->assertMatchesRegularExpression('#marker--success[^>]*>.*?<span class="marker--label">Done</span>#s', $html);
        $this->assertMatchesRegularExpression('#marker--error[^>]*>.*?<span class="marker--label">Stopped</span>#s', $html);
        $this->assertStringContainsString('Connection refused.', $html);
        // Not read as a request nothing answered.
        $this->assertStringNotContainsString('No answer', $html);

        $overview = $this->overview(24, 'imap');
        $this->assertSame([2, 1], [$overview->calls, $overview->failures]);
    }

    public function testARemoteHasItsPageWhateverItsKeyIsMadeOf(): void
    {
        /** @var TrafficRecorder $recorder */
        $recorder = self::getContainer()->get('test.traffic_recorder');
        // Nothing says what the key of a remote is made of: a client named with capitals, another with a dash.
        $recorder->record(new RemoteCall('GitLab', 'GET', 'https://gitlab.test/api/v4/projects', 200, 90.0, null, null, 0, 300, $this->now->modify('-10 minutes')));
        $recorder->record(new RemoteCall('eu-west_api', 'GET', 'https://eu-west.api.test/items', 500, 40.0, null, 'Out of order.', 0, 20, $this->now->modify('-5 minutes')));
        $recorder->flush();

        $this->signIn('admin');

        // The page of every remote leads to each of them.
        $this->client->request('GET', '/remote/traffic/');
        $html = (string) $this->client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/remote/traffic/GitLab', $html);
        $this->assertStringContainsString('/remote/traffic/eu-west_api', $html);

        // Each has its page.
        $this->client->request('GET', '/remote/traffic/GitLab');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('gitlab.test', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/remote/traffic/eu-west_api');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('eu-west.api.test', (string) $this->client->getResponse()->getContent());

        // And the page of an incident about one of them leads to it too.
        $this->assertStringContainsString('/remote/traffic/eu-west_api?failed=1', $this->incidentPage('remote', 'eu-west_api', '-6 minutes', '-4 minutes'));
    }

    public function testThePagesAreClosedToWhoeverLacksTheRole(): void
    {
        $this->client->request('GET', '/remote/traffic/');
        $this->assertResponseStatusCodeSame(401);

        $this->signIn('reader');
        $this->client->request('GET', '/remote/traffic/');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testThePageOfARemoteOpensAZoneToWhatOtherBundlesKnowOfIt(): void
    {
        $this->signIn('admin');

        $this->client->request('GET', '/remote/traffic/kraken');
        $html = (string) $this->client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('<p>Incidents of kraken</p>', $html);
        // A section the reader may not open is left out, and the page drawn without it.
        $this->assertStringNotContainsString('Kept from this reader', $html);

        // The requests no remote claims are nobody's: nothing else is known of them.
        $this->client->request('GET', '/remote/traffic/-');
        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('Incidents of', (string) $this->client->getResponse()->getContent());
    }

    /**
     * The page of an incident seen over these dates, about this source.
     */
    private function incidentPage(string $type, string $key, string $from, string $to): string
    {
        $this->client->request('GET', '/fixture/incident?'.http_build_query([
            'type' => $type,
            'key' => $key,
            'from' => $this->now->modify($from)->format(DATE_ATOM),
            'to' => $this->now->modify($to)->format(DATE_ATOM),
        ]));
        $this->assertResponseIsSuccessful();

        return (string) $this->client->getResponse()->getContent();
    }

    public function testAnIncidentAboutARemoteIsToldWhatThatRemoteWasAnswered(): void
    {
        $this->signIn('admin');

        // Seen a moment after the request of two hours ago failed, and for a minute.
        $html = $this->incidentPage('remote', 'kraken', '-2 hours +2 seconds', '-2 hours +1 minute');

        $this->assertStringContainsString('What the remote was answered', $html);
        $this->assertStringContainsString('/0/private/Balance', $html);
        $this->assertStringContainsString('&lt;h1&gt;Service unavailable&lt;/h1&gt;', $html);
        $this->assertStringContainsString('/remote/traffic/kraken?failed=1', $html);
        // Neither what it was answered well at the same hour, nor the failure of another remote.
        $this->assertStringNotContainsString('pair=ETHEUR', $html);
        $this->assertStringNotContainsString('data.ecb.test', $html);
        // The table is a component: its stylesheet comes with it into the page of the incident.
        $this->assertMatchesRegularExpression('#<link[^>]+css/components/traffic-calls/traffic-calls[^>]*>#', $html);

        // An incident no request failed over — an anomaly in what was answered — says so, and still leads to the traffic.
        $html = $this->incidentPage('remote', 'kraken', '-10 hours', '-9 hours');
        $this->assertStringContainsString('No failed request of this remote was kept over the time of this incident.', $html);
        $this->assertStringNotContainsString('/0/private/Balance', $html);
        $this->assertStringContainsString('/remote/traffic/kraken?failed=1', $html);
    }

    public function testAnIncidentIsToldNothingWhenItIsNotARemotesOrTheReaderMayNotSeeTheTraffic(): void
    {
        $this->signIn('admin');
        $html = $this->incidentPage('heartbeat', 'kraken', '-2 hours', '-1 hour');
        $this->assertStringContainsString('<h1>Incident</h1>', $html);
        $this->assertStringNotContainsString('What the remote was answered', $html);

        // The page of the incident is still drawn for who may not read the traffic, without it.
        $this->signIn('reader');
        $html = $this->incidentPage('remote', 'kraken', '-2 hours', '-1 hour');
        $this->assertStringContainsString('<h1>Incident</h1>', $html);
        $this->assertStringNotContainsString('What the remote was answered', $html);
        $this->assertStringNotContainsString('/0/private/Balance', $html);
    }

    public function testASectionIsNoPageOfItsOwn(): void
    {
        $this->signIn('admin');

        $this->client->request('GET', '/remote/traffic/_sections/incident?type=remote&key=kraken');
        $this->assertResponseStatusCodeSame(404);
    }
}
