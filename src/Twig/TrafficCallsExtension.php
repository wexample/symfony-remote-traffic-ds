<?php

namespace Wexample\SymfonyRemoteTrafficDs\Twig;

use Twig\Environment;
use Twig\TwigFunction;
use Wexample\SymfonyDesignSystem\Twig\AbstractTemplateExtension;
use Wexample\SymfonyRemoteTraffic\Entity\TrafficCall;
use Wexample\SymfonyRemoteTrafficDs\Controller\Pages\TrafficController;

/**
 * - `traffic_calls(calls, { remote_key, labels, empty_label })`: requests as a
 *   table, in the order given — when each started, to which remote unless they
 *   are all one remote's (`remote_key`), what was asked, how it ended and what
 *   went wrong: the transport's word, then the beginning of what an error
 *   answered. `labels` names the remotes by their key; `empty_label` says what
 *   an empty list means, when it is not the latest requests that are drawn.
 */
class TrafficCallsExtension extends AbstractTemplateExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'traffic_calls',
                /**
                 * @param list<TrafficCall> $calls
                 */
                function (
                    Environment $twig,
                    $context,
                    array $calls,
                    array $options = []
                ): string {
                    return $this->renderComponent(
                        $twig,
                        $context,
                        '@WexampleSymfonyRemoteTrafficDsBundle/components/traffic-calls',
                        [
                            'calls' => $calls,
                            'remote_key' => $options['remote_key'] ?? null,
                            'labels' => $options['labels'] ?? [],
                            'empty_label' => $options['empty_label'] ?? null,
                            'key_none' => TrafficController::KEY_NONE,
                        ]
                    );
                },
                self::TEMPLATE_FUNCTION_OPTIONS
            ),
        ];
    }
}
