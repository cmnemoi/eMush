<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Communications\Service;

use Mush\Communications\Entity\LinkWithSol;
use Mush\Communications\Event\LinkWithSolKilledEvent;
use Mush\Communications\Service\KillLinkWithSolService;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Game\Service\Random\FakeD100RollService;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryLinkWithSolRepository;
use Mush\Tests\unit\Communications\TestDoubles\Service\FakeEventService;
use Mush\Tests\unit\TestDoubles\Autowired;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class KillLinkWithSolServiceTest extends TestCase
{
    use Autowired;

    private Daedalus $daedalus;
    private FakeEventService $eventService;
    private InMemoryLinkWithSolRepository $linkWithSolRepository;
    private KillLinkWithSolService $killLinkWithSol;

    protected function setUp(): void
    {
        $this->daedalus = DaedalusFactory::createDaedalus();
    }

    public function testShouldMakeLinkWithSolUnestablishedOnSuccess(): void
    {
        $linkWithSol = $this->givenLinkWithSolIsEstablished();

        $this->whenISuccessfullyKillLinkWithSol();

        $this->thenLinkWithSolShouldNotBeEstablished($linkWithSol);
    }

    public function testShouldNotMakeLinkWithSolUnestablishedOnFailure(): void
    {
        $linkWithSol = $this->givenLinkWithSolIsEstablished();

        $this->whenIFailToKillLinkWithSol();

        $this->thenLinkWithSolShouldBeEstablished($linkWithSol);
    }

    public function testShouldNotKillAlreadyUnestablishedLinkWithSol(): void
    {
        $this->givenLinkWithSolIsNotEstablished();

        $this->whenISuccessfullyKillLinkWithSol();

        $this->thenLinkWithSolEventShouldNotBeDispatched();
    }

    private function givenLinkWithSolIsEstablished(): LinkWithSol
    {
        $linkWithSol = new LinkWithSol($this->daedalus->getId(), isEstablished: true);
        $this->linkWithSolRepository->save($linkWithSol);

        return $linkWithSol;
    }

    private function givenLinkWithSolIsNotEstablished(): LinkWithSol
    {
        $linkWithSol = new LinkWithSol($this->daedalus->getId(), isEstablished: false);
        $this->linkWithSolRepository->save($linkWithSol);

        return $linkWithSol;
    }

    private function whenISuccessfullyKillLinkWithSol(): void
    {
        $this->killLinkWithSol->execute($this->daedalus->getId(), successRate: 100);
    }

    private function whenIFailToKillLinkWithSol(): void
    {
        $this->useFakes(new FakeD100RollService(isSuccessful: false));
        $this->killLinkWithSol->execute($this->daedalus->getId(), successRate: 0);
    }

    private function thenLinkWithSolShouldNotBeEstablished(LinkWithSol $linkWithSol): void
    {
        self::assertFalse($linkWithSol->isEstablished(), 'LinkWithSol should be unestablished');
    }

    private function thenLinkWithSolShouldBeEstablished(LinkWithSol $linkWithSol): void
    {
        self::assertTrue($linkWithSol->isEstablished(), 'LinkWithSol should be established');
    }

    private function thenLinkWithSolEventShouldNotBeDispatched(): void
    {
        self::assertSame(0, $this->eventService->numberOfCallsTo(LinkWithSolKilledEvent::class));
    }
}
