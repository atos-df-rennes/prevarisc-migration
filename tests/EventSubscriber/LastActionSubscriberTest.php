<?php

declare(strict_types=1);

namespace App\Tests\EventSubscriber;

use App\Entity\Utilisateur;
use App\EventSubscriber\LastActionSubscriber;
use App\Service\LastActionUpdater;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class LastActionSubscriberTest extends TestCase
{
    /** @var MockObject&Security */
    private MockObject $security;

    /** @var MockObject&LastActionUpdater */
    private MockObject $lastActionUpdater;

    private LastActionSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->security = $this->createMock(Security::class);
        $this->lastActionUpdater = $this->createMock(LastActionUpdater::class);
        $this->subscriber = new LastActionSubscriber($this->security, $this->lastActionUpdater);
    }

    private function buildResponseEvent(bool $isMainRequest = true): ResponseEvent
    {
        $requestType = $isMainRequest
            ? HttpKernelInterface::MAIN_REQUEST
            : HttpKernelInterface::SUB_REQUEST;

        return new ResponseEvent($this->createStub(HttpKernelInterface::class), new Request(), $requestType, new Response());
    }

    private function buildTerminateEvent(bool $isMainRequest = true): TerminateEvent
    {
        $requestType = $isMainRequest
            ? HttpKernelInterface::MAIN_REQUEST
            : HttpKernelInterface::SUB_REQUEST;

        return new TerminateEvent($this->createStub(HttpKernelInterface::class), new Request(), new Response(), $requestType);
    }

    public function testSkipsSubRequests(): void
    {
        $this->security->expects($this->never())->method('getUser');
        $this->lastActionUpdater->expects($this->never())->method('update');

        $this->subscriber->onKernelResponse($this->buildResponseEvent(false));
        $this->subscriber->onKernelTerminate($this->buildTerminateEvent(false));
    }

    public function testSkipsWhenUserIsNull(): void
    {
        $this->security->expects($this->once())->method('getUser')->willReturn(null);
        $this->lastActionUpdater->expects($this->never())->method('update');

        $this->subscriber->onKernelResponse($this->buildResponseEvent());
        $this->subscriber->onKernelTerminate($this->buildTerminateEvent());
    }

    public function testSkipsWhenUserIsNotUtilisateur(): void
    {
        $this->security->expects($this->once())->method('getUser')->willReturn($this->createStub(UserInterface::class));
        $this->lastActionUpdater->expects($this->never())->method('update');

        $this->subscriber->onKernelResponse($this->buildResponseEvent());
        $this->subscriber->onKernelTerminate($this->buildTerminateEvent());
    }

    public function testCallsUpdateForUtilisateur(): void
    {
        $utilisateur = new Utilisateur();
        $this->security->expects($this->once())->method('getUser')->willReturn($utilisateur);

        $this->lastActionUpdater->expects($this->once())->method('update')->with($utilisateur);

        $this->subscriber->onKernelResponse($this->buildResponseEvent());
        $this->subscriber->onKernelTerminate($this->buildTerminateEvent());
        $this->subscriber->onKernelTerminate($this->buildTerminateEvent());
    }

    public function testTerminateDoesNotAccessSecurityWithoutResponse(): void
    {
        $this->security->expects($this->never())->method('getUser');
        $this->lastActionUpdater->expects($this->never())->method('update');

        $this->subscriber->onKernelTerminate($this->buildTerminateEvent());
    }
}
