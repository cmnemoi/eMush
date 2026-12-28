<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Action\Actions;

use Mockery;
use Mush\Action\Actions\SpreadFire;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Status\Service\StatusServiceInterface;

/**
 * @internal
 */
final class SpreadFireActionTest extends AbstractActionTest
{
    private Mockery\Mock|StatusServiceInterface $statusService;

    /**
     * @before
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->createActionEntity(ActionEnum::SPREAD_FIRE, 1);
        $this->statusService = \Mockery::mock(StatusServiceInterface::class);

        $this->actionHandler = new SpreadFire(
            $this->eventService,
            $this->actionService,
            $this->validator,
            $this->statusService,
            self::createStub(RandomServiceInterface::class)
        );
    }

    /**
     * @after
     */
    protected function tearDown(): void
    {
        \Mockery::close();
    }

    public function testExecute(): void
    {
        $room = new Place();

        $daedalus = DaedalusFactory::createDaedalus();
        $player = $this->createPlayer($daedalus, $room);

        $room->setDaedalus($player->getDaedalus());

        $this->actionHandler->loadParameters($this->actionConfig, $this->actionProvider, $player);

        // No item in the room
        $this->actionService->shouldReceive('applyCostToPlayer')->andReturn($player);
        $this->statusService->shouldReceive('createStatusFromName')->once();

        $result = $this->actionHandler->execute();

        self::assertInstanceOf(Success::class, $result);
    }
}
