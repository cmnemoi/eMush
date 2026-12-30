<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Communications\Repository\TradeOptionRepositoryInterface;
use Mush\Communications\Service\AreTradeOptionConditionsAreMetService;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Equipment\Service\GameEquipmentService;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryTradeOptionRepository;
use Mush\Tests\unit\Project\TestDoubles\FakePlayerHealthVariableEventService;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class AutowiredTest extends TestCase
{
    use Autowired;

    private AreTradeOptionConditionsAreMetService $service;
    private Daedalus $daedalus;
    private EntityManagerInterface $entityManager;
    private EventServiceInterface $eventService;
    private FakePlayerHealthVariableEventService $chosenEventService;
    private GameEquipmentServiceInterface $gameEquipmentService;
    private GetRandomIntegerServiceInterface $getRandomInteger;
    private InMemoryTradeOptionRepository $tradeOptionRepository;
    private TradeOptionRepositoryInterface $tradeOptionRepositoryInterface;

    public function testShouldFindTheFakeOfAnInterface(): void
    {
        self::assertSame($this->tradeOptionRepository, $this->tradeOptionRepositoryInterface);
    }

    public function testShouldUseTheRealServiceWhenItHasNoFake(): void
    {
        self::assertInstanceOf(GameEquipmentService::class, $this->gameEquipmentService);
    }

    public function testShouldLetAPropertyChooseAmongSeveralFakes(): void
    {
        self::assertSame($this->chosenEventService, $this->eventService);
    }

    public function testShouldStubTheDatabase(): void
    {
        self::assertInstanceOf(Stub::class, $this->entityManager);
    }

    public function testShouldLeaveEntitiesToTheTest(): void
    {
        self::assertFalse(isset($this->daedalus));
    }

    public function testShouldUseTheGivenFakesAndKeepTheOthers(): void
    {
        $repository = $this->tradeOptionRepository;

        $this->useFakes(new FakeGetRandomIntegerService(7));

        self::assertSame(7, $this->getRandomInteger->execute(0, 10));
        self::assertSame($repository, $this->tradeOptionRepository);
    }

    public function testShouldStartEachTestWithNewFakes(): void
    {
        self::assertNotSame($this->tradeOptionRepository, UnitTestContainer::create()->get(InMemoryTradeOptionRepository::class));
    }
}
