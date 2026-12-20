<?php

namespace Wexample\SymfonyRemoteTrafficDs\Tests\Fixtures\App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\SymfonyDesignSystem\Attribute\PageSection;
use Wexample\SymfonyLoader\Service\AdaptiveRendererService;
use Wexample\SymfonyRemoteTrafficDs\Controller\Pages\TrafficController;

/**
 * What stands for symfony-monitoring-ds, which the traffic screens meet at two
 * zones and never require: a page opening the zone of an incident as its own
 * does, and what it would add to the page of a remote — once for every reader,
 * once for those of a role the fixture gives nobody.
 */
final readonly class ZoneController
{
    public function __construct(
        private AdaptiveRendererService $renderer,
    ) {
    }

    #[Route('/fixture/incident', name: 'fixture_incident')]
    public function incident(Request $request): Response
    {
        return $this->renderer->adaptiveRender('@front/pages/incident.html.twig', [
            'zone' => TrafficController::ZONE_INCIDENT,
            'zone_parameters' => $request->query->all(),
        ]);
    }

    #[Route('/fixture/_sections/remote', name: 'fixture_section_remote')]
    #[PageSection(TrafficController::ZONE_REMOTE, 0)]
    public function remote(Request $request): Response
    {
        return new Response('<p>Incidents of '.htmlspecialchars($request->query->getString('key')).'</p>');
    }

    #[Route('/fixture/_sections/secret', name: 'fixture_section_secret')]
    #[PageSection(TrafficController::ZONE_REMOTE, 10)]
    #[IsGranted('ROLE_SECRET')]
    public function secret(): Response
    {
        return new Response('<p>Kept from this reader</p>');
    }
}
