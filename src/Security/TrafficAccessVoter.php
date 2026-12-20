<?php

namespace Wexample\SymfonyRemoteTrafficDs\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Wexample\SymfonyRemoteTrafficDs\DependencyInjection\WexampleSymfonyRemoteTrafficDsExtension;

/**
 * Grants the traffic screens to whoever holds the configured role, so each app
 * decides who reads what its remotes were asked while the controller names a
 * single attribute.
 */
final class TrafficAccessVoter extends Voter
{
    public const string ATTRIBUTE = 'REMOTE_TRAFFIC_ACCESS';

    public function __construct(
        private readonly Security $security,
        #[Autowire('%'.WexampleSymfonyRemoteTrafficDsExtension::PARAMETER_ACCESS_ROLE.'%')]
        private readonly string $accessRole,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ATTRIBUTE === $attribute;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return $this->security->isGranted($this->accessRole);
    }
}
