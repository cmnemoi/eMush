<?php

declare(strict_types=1);

namespace Mush\tests\api\Chat;

use Mush\Chat\Entity\Channel;
use Mush\Chat\Services\ChannelServiceInterface;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Service\DaedalusServiceInterface;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\GameConfigEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\MetaGame\Service\ModerationServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\RoomLog\Entity\RoomLog;
use Mush\Tests\ApiTester;
use Mush\User\Entity\User;

final class GetPrivateChannelsForDaedalusCest
{
    private DaedalusServiceInterface $daedalusService;
    private PlayerServiceInterface $playerService;
    private ChannelServiceInterface $channelService;
    private ModerationServiceInterface $moderationService;
    private GameConfig $gameConfig;
    private User $user;
    private Daedalus $daedalus;
    private Player $player;
    private Channel $channel1;
    private Channel $channel2;

    public function _before(ApiTester $I): void
    {
        $this->user = $I->loginUser('default');
        $this->user->setRoles(['ROLE_MODERATOR']);
        $this->daedalusService = $I->grabService(DaedalusServiceInterface::class);
        $this->playerService = $I->grabService(PlayerServiceInterface::class);
        $this->channelService = $I->grabService(ChannelServiceInterface::class);
        $this->moderationService = $I->grabService(ModerationServiceInterface::class);
        $this->gameConfig = $I->grabEntityFromRepository(GameConfig::class, ['name' => GameConfigEnum::DEFAULT]);

        $this->daedalus = $this->daedalusService->createDaedalus($this->gameConfig, 'test_daedalus', LanguageEnum::FRENCH);
        $this->player = $this->playerService->createPlayer($this->daedalus, $this->user, CharacterEnum::CHUN);

        $this->channel1 = $this->channelService->createPrivateChannel($this->player);
        $this->channelService->removePlayer($this->player->getPlayerInfo(), $this->channel1);
        $this->channel2 = $this->channelService->createPrivateChannel($this->player);
    }

    public function shouldOnlyReceiveOpenedPrivateChannelsIfNoReportIsMade(ApiTester $I): void
    {
        $I->sendGetRequest("/channel/private-channels/{$this->daedalus->getDaedalusInfo()->getId()}");

        $I->seeResponseCodeIs(200);
        $I->dontSeeResponseContainsJson([
            'id' => $this->channel1->getId(), 'scope' => 'private', 'name' => 'Canal privé',
        ]);
        $I->SeeResponseContainsJson([
            'id' => $this->channel2->getId(), 'scope' => 'private', 'name' => 'Canal privé',
        ]);
    }

    public function shouldReceiveAllPrivateChannelIfReportIsMade(ApiTester $I): void
    {
        $log = new RoomLog();
        $I->haveInRepository($log);
        $this->moderationService->reportPlayer($this->player->getPlayerInfo(), $this->user, 'test', $log, 'test');

        $I->sendGetRequest("/channel/private-channels/{$this->daedalus->getDaedalusInfo()->getId()}");

        $I->seeResponseCodeIs(200);
        $I->SeeResponseContainsJson([
            'id' => $this->channel1->getId(), 'scope' => 'private', 'name' => 'Canal privé',
        ]);
        $I->SeeResponseContainsJson([
            'id' => $this->channel2->getId(), 'scope' => 'private', 'name' => 'Canal privé',
        ]);
    }
}
