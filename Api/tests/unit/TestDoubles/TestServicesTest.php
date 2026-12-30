<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Communications\Repository\TradeOptionRepositoryInterface;
use Mush\Communications\Service\AreTradeOptionConditionsAreMetService;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryTradeOptionRepository;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class TestServicesTest extends TestCase
{
    public function testShouldGiveTheFakeOfAVolatileDependency(): void
    {
        self::assertInstanceOf(InMemoryTradeOptionRepository::class, (new TestServices())->get(TradeOptionRepositoryInterface::class));
    }

    public function testShouldBuildAServiceFromItsConstructor(): void
    {
        self::assertInstanceOf(AreTradeOptionConditionsAreMetService::class, (new TestServices())->get(AreTradeOptionConditionsAreMetService::class));
    }

    public function testShouldShareAServiceInsideATestButNotBetweenTests(): void
    {
        $services = new TestServices();
        $repository = $services->get(TradeOptionRepositoryInterface::class);

        self::assertSame($repository, $services->get(TradeOptionRepositoryInterface::class));
        self::assertNotSame($repository, (new TestServices())->get(TradeOptionRepositoryInterface::class));
    }

    public function testShouldUseTheProvidedImplementation(): void
    {
        $services = (new TestServices())->provide(GetRandomIntegerServiceInterface::class, new FakeGetRandomIntegerService(7));

        self::assertSame(7, $services->get(GetRandomIntegerServiceInterface::class)->execute(0, 10));
    }

    public function testShouldNameTheDependencyWithoutFake(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('No fake for ' . RandomServiceInterface::class . ' -> ' . EntityManagerInterface::class);

        (new TestServices())->get(RandomServiceInterface::class);
    }

    public function testShouldRefuseToReplaceAServiceAlreadyInUse(): void
    {
        $services = new TestServices();
        $services->get(AreTradeOptionConditionsAreMetService::class);

        $this->expectException(\LogicException::class);

        $services->provide(TradeOptionRepositoryInterface::class, new InMemoryTradeOptionRepository());
    }
}
