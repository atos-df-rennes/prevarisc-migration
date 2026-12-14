<?php

declare(strict_types=1);

namespace App\Tests\Service\Commission;

use App\Entity\PieceJointe;
use App\Repository\DateCommissionRepository;
use App\Service\Commission\CommissionDataProvider;
use App\Service\Commission\CommissionDocumentGenerationService;
use App\Service\Commission\CommissionMembreEligibilityChecker;
use App\Service\DataStore\DataStore;
use App\Service\Descriptif;
use App\Service\DossierPrescriptionService;
use App\Service\Odt\LocalSommeilBalise;
use App\Service\Odt\OdtWriter;
use Doctrine\ORM\EntityManagerInterface;
use Odtphp\Segment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class CommissionDocumentGenerationServiceTest extends TestCase
{
    #[DataProvider('descriptionsProvider')]
    public function testDescriptionPieceJointe(string $nom, string $prefixe): void
    {
        $service = new CommissionDocumentGenerationService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(DataStore::class),
            $this->createStub(LoggerInterface::class),
            $this->createStub(CommissionMembreEligibilityChecker::class),
            $this->createStub(Descriptif::class),
            $this->createStub(DateCommissionRepository::class),
            $this->createStub(OdtWriter::class),
            $this->createStub(DossierPrescriptionService::class),
            $this->createStub(CommissionDataProvider::class),
            '',
            '',
            new LocalSommeilBalise('7;11')
        );

        /** @var PieceJointe $pieceJointe */
        $pieceJointe = new \ReflectionMethod($service, 'savePieceJointe')->invoke($service, 1, $nom, $prefixe);
        $date = $pieceJointe->getDate();
        $this->assertInstanceOf(\DateTimeInterface::class, $date);
        $this->assertSame($prefixe.' '.$date->format('d/m/Y à H:i'), $pieceJointe->getDescription());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function descriptionsProvider(): iterable
    {
        yield 'convocation' => ['Convocation', 'Convocation du membre Maire générée le'];
        yield 'ordre du jour' => ['Ordre du jour', 'Ordre du jour du membre Maire généré le'];
        yield 'procès-verbal' => ['P.V.', 'PV généré le'];
        yield 'compte rendu' => ['Compte rendu', 'Compte rendu généré le'];
    }

    #[DataProvider('documentsProvider')]
    public function testBaliseLocalSommeilParDossier(string $methode): void
    {
        $dossierSegment = $this->createStub(Segment::class);
        $dossierSegment->method('__get')->willThrowException(new \RuntimeException('Segment absent'));
        $segment = $this->createStub(Segment::class);
        $segment->method('__get')->willReturnCallback(
            static fn (string $nom): Segment => 'infosDoss' === $nom ? $dossierSegment : throw new \RuntimeException('Segment absent')
        );
        $cible = 'fillOdjDossierInfos' === $methode ? $dossierSegment : $segment;
        $valeurs = [];
        $writer = $this->createStub(OdtWriter::class);
        $writer->method('setVariable')->willReturnCallback(
            static function ($target, string $nom, ?string $valeur) use ($cible, &$valeurs): void {
                if ($target === $cible && 'localSommeil' === $nom) {
                    $valeurs[] = $valeur;
                }
            }
        );
        $service = new CommissionDocumentGenerationService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(DataStore::class),
            $this->createStub(LoggerInterface::class),
            $this->createStub(CommissionMembreEligibilityChecker::class),
            $this->createStub(Descriptif::class),
            $this->createStub(DateCommissionRepository::class),
            $writer,
            $this->createStub(DossierPrescriptionService::class),
            $this->createStub(CommissionDataProvider::class),
            '',
            '',
            new LocalSommeilBalise('7;11')
        );

        foreach (['17', '7'] as $type) {
            new \ReflectionMethod($service, $methode)->invoke($service, $segment, [
                'infosEtab' => ['informations' => [
                    'ID_GENRE' => '2',
                    'ID_TYPE' => $type,
                    'LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS' => '1',
                ]],
            ]);
        }

        $this->assertSame(['h', ''], $valeurs);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function documentsProvider(): iterable
    {
        yield 'convocation' => ['fillConvocationDossierInfos'];
        yield 'ordre du jour' => ['fillOdjDossierInfos'];
    }
}
