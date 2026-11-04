<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Chat\Listener;

use Mush\Chat\Entity\Channel;
use Mush\Chat\Entity\ChannelPlayer;
use Mush\Chat\Entity\Message;
use Mush\Chat\Enum\ChannelScopeEnum;
use Mush\Chat\Event\MessageEvent;
use Mush\Chat\Listener\MessageSubscriber;
use Mush\Chat\Repository\InMemoryMessageRepository;
use Mush\Chat\Services\MessageService;
use Mush\Chat\Services\ResolveRandomChatElementsService;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Daedalus\Service\GetHolidayForDaedalusService;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Enum\HolidayEnum;
use Mush\Game\Service\Random\FakeD100RollService;
use Mush\Game\Service\Random\FakeGetRandomElementsFromArrayService;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Player\Entity\Player;
use Mush\Player\Factory\PlayerFactory;
use Mush\Tests\unit\Chat\TestDoubles\FakeTranslationService;
use Mush\Tests\unit\Chat\TestDoubles\PassThroughEventService;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class MessageSubscriberTest extends TestCase
{
    private InMemoryMessageRepository $messageRepository;
    private MessageSubscriber $subscriber;

    private Daedalus $daedalus;
    private Player $alivePlayer;

    /**
     * @before
     */
    protected function setUp(): void
    {
        $fakeIntegerService = new FakeGetRandomIntegerService(result: 0);

        $this->messageRepository = new InMemoryMessageRepository();
        $this->subscriber = new MessageSubscriber(
            new GetHolidayForDaedalusService(),
            new FakeD100RollService(isSuccessful: true),
            new FakeGetRandomElementsFromArrayService(),
            $fakeIntegerService,
            new MessageService(new PassThroughEventService(), $this->messageRepository, new ResolveRandomChatElementsService($fakeIntegerService, new FakeGetRandomElementsFromArrayService())),
            new FakeTranslationService(),
        );

        $this->daedalus = DaedalusFactory::createDaedalus();
        $this->daedalus->getDaedalusConfig()->setHoliday(HolidayEnum::HALLOWEEN);
        $this->alivePlayer = PlayerFactory::createPlayerWithDaedalus($this->daedalus);
    }

    /**
     * @after
     */
    protected function tearDown(): void
    {
        $this->messageRepository->clear();
    }

    public function testGhostShouldTalkInPublicChannel(): void
    {
        $this->givenDeadPlayer();
        $channel = $this->givenChannelWithScope(ChannelScopeEnum::PUBLIC);

        $this->whenAlivePlayerPostsIn($channel);

        $this->thenGhostMessagesInChannelShouldBe(1, $channel);
    }

    public function testGhostShouldNotTalkInPrivateChannelItIsNotParticipantOf(): void
    {
        $this->givenDeadPlayer();
        $channel = $this->givenPrivateChannelWithAlivePlayerAsParticipant();

        $this->whenAlivePlayerPostsIn($channel);

        $this->thenGhostMessagesInChannelShouldBe(0, $channel);
    }

    public function testHumanGhostShouldNotTalkInMushChannel(): void
    {
        $this->givenDeadPlayer();
        $channel = $this->givenChannelWithScope(ChannelScopeEnum::MUSH);

        $this->whenAlivePlayerPostsIn($channel);

        $this->thenGhostMessagesInChannelShouldBe(0, $channel);
    }

    public function testMushGhostShouldTalkInMushChannel(): void
    {
        $this->givenDeadMushPlayer();
        $channel = $this->givenChannelWithScope(ChannelScopeEnum::MUSH);

        $this->whenAlivePlayerPostsIn($channel);

        $this->thenGhostMessagesInChannelShouldBe(1, $channel);
    }

    private function givenDeadPlayer(): Player
    {
        $deadPlayer = PlayerFactory::createPlayerWithDaedalus($this->daedalus);
        $deadPlayer->getPlayerInfo()->setGameStatus(GameStatusEnum::FINISHED);

        return $deadPlayer;
    }

    private function givenDeadMushPlayer(): void
    {
        $this->givenDeadPlayer()->getPlayerInfo()->getClosedPlayer()->setIsMush(true);
    }

    private function givenChannelWithScope(string $scope): Channel
    {
        return new Channel()
            ->setDaedalus($this->daedalus->getDaedalusInfo())
            ->setScope($scope);
    }

    private function givenPrivateChannelWithAlivePlayerAsParticipant(): Channel
    {
        $channel = $this->givenChannelWithScope(ChannelScopeEnum::PRIVATE);
        $channel->addParticipant(
            new ChannelPlayer()
                ->setChannel($channel)
                ->setParticipant($this->alivePlayer->getPlayerInfo())
        );

        return $channel;
    }

    private function whenAlivePlayerPostsIn(Channel $channel): void
    {
        $message = new Message()
            ->setAuthor($this->alivePlayer->getPlayerInfo())
            ->setChannel($channel)
            ->setMessage('Who is the mush?');

        $this->subscriber->onNewMessage(new MessageEvent($message, $this->alivePlayer, [], new \DateTime()));
    }

    private function thenGhostMessagesInChannelShouldBe(int $expectedCount, Channel $channel): void
    {
        $ghostMessages = array_filter(
            $this->messageRepository->findByChannel($channel),
            static fn (Message $message) => $message->isAGhostMessage(),
        );

        self::assertCount($expectedCount, $ghostMessages);
    }
}
