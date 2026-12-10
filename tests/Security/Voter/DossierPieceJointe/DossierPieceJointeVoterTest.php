<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter\DossierPieceJointe;

use App\Entity\Dossier;
use App\Entity\DossierPieceJointe;
use App\Entity\PieceJointe;
use App\Entity\PieceJointeStatut;
use App\Enum\PieceJointeStatutEnum;
use App\Security\Voter\DossierPieceJointeVoter;
use App\Security\Voter\DossierVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class DossierPieceJointeVoterTest extends TestCase
{
    #[DataProvider('voteProvider')]
    public function testVote(string $attribute, ?string $nomStatut, bool $gestionPiecesJointes, bool $lectureDossier, bool $verrou, int $attendu): void
    {
        $accessDecisionManager = $this->createStub(AccessDecisionManagerInterface::class);
        $accessDecisionManager->method('decide')->willReturnCallback(
            static fn (TokenInterface $token, array $attributes): bool => match ($attributes) {
                ['modification_odj'] => $gestionPiecesJointes,
                [DossierVoter::LECTURE] => $lectureDossier,
                default => false,
            }
        );
        $voter = new DossierPieceJointeVoter($accessDecisionManager);
        $dossier = new Dossier()->setVerrou($verrou);

        $result = $voter->vote($this->createStub(TokenInterface::class), $this->createDossierPieceJointe($nomStatut, $dossier), [$attribute]);

        $this->assertSame($attendu, $result);
    }

    public static function voteProvider(): \Generator
    {
        foreach ([DossierPieceJointeVoter::MODIFICATION, DossierPieceJointeVoter::SUPPRESSION] as $attribute) {
            yield $attribute.' sans statut' => [$attribute, null, true, true, false, VoterInterface::ACCESS_GRANTED];
            yield $attribute.' statut inconnu' => [$attribute, 'statut_inconnu', true, true, false, VoterInterface::ACCESS_GRANTED];
            yield $attribute.' sans modification_odj' => [$attribute, null, false, true, false, VoterInterface::ACCESS_DENIED];
            yield $attribute.' sans lecture du dossier' => [$attribute, null, true, false, false, VoterInterface::ACCESS_DENIED];
            yield $attribute.' dossier verrouillé' => [$attribute, null, true, true, true, VoterInterface::ACCESS_DENIED];

            foreach (PieceJointeStatutEnum::cases() as $statut) {
                $attendu = $statut->bloqueModification() ? VoterInterface::ACCESS_DENIED : VoterInterface::ACCESS_GRANTED;
                yield $attribute.' '.$statut->value => [$attribute, $statut->value, true, true, false, $attendu];
            }
        }
    }

    public function testVoteAbstientPourAttributOuSujetNonSupporte(): void
    {
        $voter = new DossierPieceJointeVoter($this->createStub(AccessDecisionManagerInterface::class));
        $token = $this->createStub(TokenInterface::class);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, $this->createDossierPieceJointe(null), [DossierVoter::MODIFICATION]));
        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, new PieceJointe(), [DossierPieceJointeVoter::MODIFICATION]));
    }

    public function testDecisionSurLeDossierEstMemoriseeParJetonEtDossier(): void
    {
        $lecturesDossier = 0;
        $accessDecisionManager = $this->createStub(AccessDecisionManagerInterface::class);
        $accessDecisionManager->method('decide')->willReturnCallback(
            static function (TokenInterface $token, array $attributes) use (&$lecturesDossier): bool {
                if ([DossierVoter::LECTURE] === $attributes) {
                    ++$lecturesDossier;
                }

                return true;
            }
        );
        $voter = new DossierPieceJointeVoter($accessDecisionManager);
        $token = $this->createStub(TokenInterface::class);
        $dossier = new Dossier();

        foreach ([DossierPieceJointeVoter::MODIFICATION, DossierPieceJointeVoter::SUPPRESSION] as $attribute) {
            $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $this->createDossierPieceJointe(null, $dossier), [$attribute]));
        }

        $this->assertSame(1, $lecturesDossier);
    }

    private function createDossierPieceJointe(?string $nomStatut, ?Dossier $dossier = null): DossierPieceJointe
    {
        $pieceJointe = new PieceJointe();
        if (null !== $nomStatut) {
            $pieceJointe->setStatut(new PieceJointeStatut()->setNomStatut($nomStatut));
        }

        return new DossierPieceJointe()
            ->setPieceJointe($pieceJointe)
            ->setDossier($dossier ?? new Dossier());
    }
}
