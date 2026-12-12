<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Document\Reservation;
use App\Document\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * A reservation can only be seen or cancelled by the user who made it.
 *
 * @extends Voter<self::VIEW|self::CANCEL, Reservation>
 */
final class ReservationVoter extends Voter
{
    public const string VIEW = 'RESERVATION_VIEW';
    public const string CANCEL = 'RESERVATION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::CANCEL], true) && $subject instanceof Reservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->isOwnedBy($user);
    }
}
