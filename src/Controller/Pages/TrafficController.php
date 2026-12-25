<?php

namespace Wexample\SymfonyRemoteTrafficDs\Controller\Pages;

use DateTimeImmutable;
use Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\PhpRemote\Class\RemoteRegistry;
use Wexample\PhpRemote\Interface\RemoteInterface;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyDesignSystem\Attribute\PageSection;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;
use Wexample\SymfonyRemoteDs\Controller\Pages\RemoteController;
use Wexample\SymfonyRemoteTrafficDs\Security\TrafficAccessVoter;
use Wexample\SymfonyRemoteTrafficDs\Service\TrafficScreenService;
use Wexample\SymfonyRemoteTrafficDs\Traits\SymfonyRemoteTrafficDsBundleClassTrait;

/**
 * What the remotes were asked: every remote over a period, then one remote
 * host by host, each with its latest requests and what an error answered —
 * and, in the page of an incident about a remote, what that remote was
 * answered while it went wrong.
 * Access follows wexample_symfony_remote_traffic_ds.access_role.
 */
#[Route(path: '/remote/traffic/', name: 'remote_traffic_')]
#[IsGranted(TrafficAccessVoter::ATTRIBUTE)]
final class TrafficController extends AbstractPagesController
{
    use SymfonyRemoteTrafficDsBundleClassTrait;

    public const string ROUTE_INDEX = 'remote_traffic_index';

    public const string ROUTE_SHOW = 'remote_traffic_show';

    public const string ROUTE_SECTION_INCIDENT = 'remote_traffic_section_incident';

    /**
     * What the key of a remote is made of, in an address: whatever one segment
     * of it holds. Nothing says more of a key — a client is named as its
     * application likes, `GitLab`, `eu-west_api` —, and it is only ever
     * compared with the keys kept.
     */
    public const string KEY_PATTERN = '[^/]+';

    /** What stands for the key, in an address, of the requests no remote claims. */
    public const string KEY_NONE = '-';

    /**
     * The zone the page of one remote opens to what other bundles know of it —
     * its incidents: a section joining it is handed the `key` of the remote.
     */
    public const string ZONE_REMOTE = 'remote';

    /**
     * The zone the page of an incident opens (symfony-monitoring-ds): a section
     * joining it is handed the `type` and the `key` of what the incident is
     * about, and the dates it was seen `from` and `to`.
     */
    public const string ZONE_INCIDENT = 'monitoring_incident';

    /** The type of what an incident is about, when it is a remote. */
    public const string SOURCE_TYPE_REMOTE = 'remote';

    #[Route(path: '', name: 'index', methods: [Request::METHOD_GET])]
    #[MenuItem(RemoteController::MENU_GROUP, 10)]
    public function index(
        Request $request,
        TrafficScreenService $screen,
        RemoteRegistry $registry,
    ): Response {
        return $this->renderPage('index', $this->getParameters($request, $screen, $registry));
    }

    #[Route(path: '{key}', name: 'show', requirements: ['key' => self::KEY_PATTERN.'|'.self::KEY_NONE], methods: [Request::METHOD_GET])]
    public function show(
        string $key,
        Request $request,
        TrafficScreenService $screen,
        RemoteRegistry $registry,
    ): Response {
        return $this->renderPage('show', $this->getParameters($request, $screen, $registry, $key));
    }

    /**
     * In the page of an incident, when it is about a remote: the requests of
     * that remote that failed while the incident was seen, each with what it
     * was answered. A fragment, drawn where the zone is.
     */
    #[Route(path: '_sections/incident', name: 'section_incident', methods: [Request::METHOD_GET])]
    #[PageSection(self::ZONE_INCIDENT, 0)]
    public function incidentSection(
        Request $request,
        TrafficScreenService $screen,
        RequestStack $requests,
    ): Response {
        // Drawn in the page that opens the zone, with what that page loaded: alone, it is no page.
        if (null === $requests->getParentRequest()) {
            throw $this->createNotFoundException();
        }

        $key = $request->query->getString('key');

        // An incident about anything else — a heartbeat — has no traffic to tell.
        if (self::SOURCE_TYPE_REMOTE !== $request->query->getString('type') || '' === $key) {
            return new Response();
        }

        return $this->render('@WexampleSymfonyRemoteTrafficDsBundle/partials/incident.html.twig', [
            'calls' => $screen->getFailuresAround($key, self::readDate($request, 'from'), self::readDate($request, 'to')),
            'key' => $key,
            // A key no address can hold has no page to lead to.
            'traffic_url' => 1 === preg_match('#^(?:'.self::KEY_PATTERN.')$#', $key)
                ? $this->generateUrl(self::ROUTE_SHOW, ['key' => $key, 'failed' => 1])
                : null,
        ]);
    }

    /**
     * A date of the address, when one is there and reads as a date.
     */
    private static function readDate(
        Request $request,
        string $name
    ): ?DateTimeImmutable {
        $value = $request->query->getString($name);

        if ('' === $value) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getParameters(
        Request $request,
        TrafficScreenService $screen,
        RemoteRegistry $registry,
        ?string $key = null,
    ): array {
        $hours = $request->query->getInt('hours', TrafficScreenService::PERIODS[0]);
        $failed = $request->query->getBoolean('failed');

        return [
            'overview' => $screen->getOverview(
                in_array($hours, TrafficScreenService::PERIODS, true) ? $hours : TrafficScreenService::PERIODS[0],
                self::KEY_NONE === $key ? '' : $key,
                $failed
            ),
            'periods' => TrafficScreenService::PERIODS,
            'failed' => $failed,
            'key' => $key,
            'key_none' => self::KEY_NONE,
            'zone_remote' => self::ZONE_REMOTE,
            // What the app calls each remote it declares; one it no longer does keeps its key.
            'labels' => array_map(static fn (RemoteInterface $remote): string => $remote->getLabel(), $registry->all()),
        ];
    }
}
