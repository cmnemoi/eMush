<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Action\Actions;

use Mush\Action\Actions\ExtinguishItem;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Equipment\Entity\GameItem;
use Mush\Equipment\Enum\GameRationEnum;
use Mush\Equipment\Event\EquipmentCycleEvent;
use Mush\Game\Enum\EventEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Status\Entity\Status;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class ExtinguishItemCest extends AbstractFunctionalTest
{
    private ActionConfig $actionConfig;

    private ExtinguishItem $extinguish;

    private EventServiceInterface $eventService;

    private GameItem $ration;

    private Status $status;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->actionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['actionName' => ActionEnum::EXTINGUISH_ITEM]);
        $this->extinguish = $I->grabService(ExtinguishItem::class);

        $this->eventService = $I->grabService(EventServiceInterface::class);

        $this->ration = $this->createEquipment(GameRationEnum::STANDARD_RATION, $this->player);
        $this->status = $this->createStatusOn(EquipmentStatusEnum::SMOULDERING, $this->ration);
    }

    public function testExtinguishItemAction(FunctionalTester $I): void
    {
        $this->extinguish->loadParameters(
            $this->actionConfig,
            $this->status,
            $this->chun,
            $this->ration
        );

        $I->assertNull($this->extinguish->cannotExecuteReason());
        $this->extinguish->execute();

        $I->assertFalse($this->ration->hasStatus(EquipmentStatusEnum::SMOULDERING));
    }

    public function burningItemsShouldGetDestroyed(FunctionalTester $I): void
    {
        $event = new EquipmentCycleEvent(
            $this->ration,
            $this->daedalus,
            [EventEnum::NEW_CYCLE],
            new \DateTime()
        );

        $this->eventService->callEvent($event, EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE);

        $I->assertFalse($this->chun->getPlace()->hasEquipmentByName(GameRationEnum::STANDARD_RATION));
    }
}
