<?php

namespace Wexample\SymfonyRemoteTrafficDs\Controller\Pages;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\PhpRemote\Class\RemoteRegistry;
use Wexample\PhpRemote\Interface\RemoteInterface;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;
use Wexample\SymfonyRemoteDs\Controller\Pages\RemoteController;
use Wexample\SymfonyRemoteTrafficDs\Security\TrafficAccessVoter;
use Wexample\SymfonyRemoteTrafficDs\Service\TrafficScreenService;
use Wexample\SymfonyRemoteTrafficDs\Traits\SymfonyRemoteTrafficDsBundleClassTrait;

/**
 * What the remotes were asked: every remote over a period, then one remote
 * host by host, each with its latest requests and what an error answered.
 * Access follows wexample_symfony_remote_traffic_ds.access_role.
 */
#[Route(path: '/remote/traffic/', name: 'remote_traffic_')]
#[IsGranted(TrafficAccessVoter::ATTRIBUTE)]
final class TrafficController extends AbstractPagesController
{
    use SymfonyRemoteTrafficDsBundleClassTrait;

    public const string ROUTE_INDEX = 'remote_traffic_index';

    public const string ROUTE_SHOW = 'remote_traffic_show';

    /** What stands for the key, in an address, of the requests no remote claims. */
    public const string KEY_NONE = '-';

    #[Route(path: '', name: 'index', methods: [Request::METHOD_GET])]
    #[MenuItem(RemoteController::MENU_GROUP, 10)]
    public function index(
        Request $request,
        TrafficScreenService $screen,
        RemoteRegistry $registry,
    ): Response {
        return $this->renderPage('index', $this->getParameters($request, $screen, $registry));
    }

    #[Route(path: '{key}', name: 'show', requirements: ['key' => '[a-z0-9_]+|-'], methods: [Request::METHOD_GET])]
    public function show(
        string $key,
        Request $request,
        TrafficScreenService $screen,
        RemoteRegistry $registry,
    ): Response {
        return $this->renderPage('show', $this->getParameters($request, $screen, $registry, $key));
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
            // What the app calls each remote it declares; one it no longer does keeps its key.
            'labels' => array_map(static fn (RemoteInterface $remote): string => $remote->getLabel(), $registry->all()),
        ];
    }
}
