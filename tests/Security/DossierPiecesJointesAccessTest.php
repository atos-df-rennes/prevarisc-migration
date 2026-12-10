<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Controller\Dossier\DossierPiecesJointesController;
use App\Entity\Dossier;
use App\Entity\DossierPieceJointe;
use App\Entity\PieceJointe;
use App\Entity\PieceJointeStatut;
use App\Repository\DossierPieceJointeRepository;
use App\Repository\PieceJointeStatutRepository;
use App\Security\Voter\DossierPieceJointeVoter;
use App\Service\DataStore\DataStore;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\EventListener\IsGrantedAttributeListener;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class DossierPiecesJointesAccessTest extends TestCase
{
    #[DataProvider('accessScenarios')]
    public function testActionsRespectPrivileges(string $action, bool $canView, bool $canModifyAgenda): void
    {
        $dossier = new Dossier();
        $requiresAgenda = 'index' !== $action;
        $checker = $this->createMock(AuthorizationCheckerInterface::class);
        $checker->expects($this->exactly($canView && $requiresAgenda ? 2 : 1))->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute, mixed $subject): bool => match ($attribute) {
                'view_doss' => $canView && $subject === $dossier,
                'modification_odj' => $canModifyAgenda && null === $subject,
                default => false,
            }
        );

        $event = new ControllerArgumentsEvent(
            $this->createStub(HttpKernelInterface::class),
            [$this->controller(), $action],
            [$dossier],
            new Request(),
            HttpKernelInterface::MAIN_REQUEST,
        );

        if (!$canView || ($requiresAgenda && !$canModifyAgenda)) {
            $this->expectException(AccessDeniedException::class);
        }

        new IsGrantedAttributeListener($checker)->onKernelControllerArguments($event);
    }

    public static function accessScenarios(): iterable
    {
        foreach (['index', 'form', 'add', 'edit', 'delete', 'check'] as $action) {
            yield "$action : les deux droits" => [$action, true, true];
            yield "$action : lecture seule" => [$action, true, false];
            yield "$action : ordre du jour seul" => [$action, false, true];
            yield "$action : aucun droit" => [$action, false, false];
        }
    }

    #[DataProvider('displayScenarios')]
    public function testListOnlyDisplaysAuthorizedActions(bool $canModifyAgenda, bool $canEdit, bool $locked): void
    {
        $dossier = new Dossier()->setVerrou($locked);
        $pj = new PieceJointe()
            ->setNom('Compte rendu')
            ->setExtension('.pdf')
            ->setStatut(new PieceJointeStatut()->setNomStatut('on_error'));
        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['layouts/dossier.html.twig' => '{% block body %}{% endblock %}']),
            new FilesystemLoader(dirname(__DIR__, 2).'/templates'),
        ]), ['strict_variables' => true]);
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/'.$route));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/'.$path));
        $twig->addFunction(new TwigFunction('csrf_token', static fn (): string => 'token'));
        $twig->addFunction(new TwigFunction('is_granted', static fn (string $attribute, mixed $subject = null): bool => match ($attribute) {
            'modification_odj' => $canModifyAgenda,
            'edit_doss' => $canEdit && $subject === $dossier,
            // Le voter des pièces jointes exige modification_odj sur un dossier non verrouillé.
            DossierPieceJointeVoter::MODIFICATION, DossierPieceJointeVoter::SUPPRESSION => $canModifyAgenda && !$locked,
            default => false,
        }));

        $html = $twig->render('dossier/pieces_jointes/index.html.twig', [
            'dossier' => $dossier,
            'listePj' => [['dpj' => new DossierPieceJointe()->setPieceJointe($pj), 'isNew' => false]],
            'isPlatau' => true,
            'verrou' => $locked,
            'displayDownloadButton' => true,
        ]);

        $this->assertStringContainsString('Compte rendu.pdf', $html);
        $this->assertStringContainsString('href="/dossier_pieces_jointes_get"', $html);
        $this->assertStringContainsString('href="/dossier_pieces_jointes_zip"', $html);
        $this->assertSame($canModifyAgenda && !$locked, str_contains($html, 'id="btn-add-pj"'));
        $this->assertSame($canModifyAgenda && !$locked, str_contains($html, 'id="btn-toggle-dropzone"'));
        $this->assertSame($canModifyAgenda && !$locked, str_contains($html, 'btn-delete-pj'));
        $this->assertSame($canModifyAgenda && !$locked, str_contains($html, 'href="/dossier_pieces_jointes_edit"'));
        $this->assertSame($canEdit && !$locked, str_contains($html, 'btn-retry-platau'));
    }

    public static function displayScenarios(): iterable
    {
        yield 'lecture seule' => [false, false, false];
        yield 'gestion sans édition du dossier' => [true, false, false];
        yield 'édition sans gestion des pièces jointes' => [false, true, false];
        yield 'tous les droits' => [true, true, false];
        yield 'lecture seule sur dossier verrouillé' => [false, false, true];
        yield 'tous les droits sur dossier verrouillé' => [true, true, true];
    }

    #[DataProvider('lockedActions')]
    public function testLockedDossierRejectsModification(string $action): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects('add' === $action ? $this->once() : $this->never())
            ->method('warning')
            ->with("Ajout d'une pièce jointe refusé : le dossier est verrouillé.", ['dossierId' => null]);
        $controller = $this->controller(logger: $logger);
        $dossier = new Dossier()->setVerrou(true);
        $request = new Request();
        $pieceJointe = new PieceJointe();

        $this->expectException(AccessDeniedException::class);

        match ($action) {
            'form' => $controller->form($dossier),
            'add' => $controller->add($dossier, $request),
            'delete' => $controller->delete($dossier, $pieceJointe, $request),
            'check' => $controller->check($dossier, $pieceJointe, $request),
        };
    }

    public static function lockedActions(): iterable
    {
        foreach (['form', 'add', 'delete', 'check'] as $action) {
            yield $action => [$action];
        }
    }

    public function testUnlockedDossierAllowsOpeningForm(): void
    {
        $controller = $this->controller();
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('formulaire');
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturn($twig);
        $controller->setContainer($container);

        $response = $controller->form(new Dossier()->setVerrou(false));

        $this->assertSame('formulaire', $response->getContent());
    }

    private function controller(?DataStore $dataStore = null, ?EntityManagerInterface $entityManager = null, ?ValidatorInterface $validator = null, ?LoggerInterface $logger = null): DossierPiecesJointesController
    {
        $entityManager ??= $this->createStub(EntityManagerInterface::class);

        return new DossierPiecesJointesController(
            $dataStore ?? $this->createStub(DataStore::class),
            $this->createStub(DossierPieceJointeRepository::class),
            $this->createStub(PieceJointeStatutRepository::class),
            $entityManager,
            new NotificationService($entityManager),
            $validator ?? $this->createStub(ValidatorInterface::class),
            $this->createStub(Filesystem::class),
            '',
            $logger ?? $this->createStub(LoggerInterface::class),
        );
    }
}
