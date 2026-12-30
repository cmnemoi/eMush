<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use Mush\Communications\Repository\LinkWithSolRepositoryInterface;
use Mush\Communications\Repository\NeronVersionRepositoryInterface;
use Mush\Communications\Repository\RebelBaseRepositoryInterface;
use Mush\Communications\Repository\TradeOptionRepositoryInterface;
use Mush\Communications\Repository\TradeRepositoryInterface;
use Mush\Communications\Repository\XylophRepositoryInterface;
use Mush\Communications\Service\GenerateTradeInterface;
use Mush\Daedalus\Repository\DaedalusRepositoryInterface;
use Mush\Daedalus\Repository\InMemoryDaedalusRepository;
use Mush\Equipment\Repository\GameEquipmentRepositoryInterface;
use Mush\Equipment\Repository\InMemoryGameEquipmentRepository;
use Mush\Equipment\Service\DamageEquipmentService;
use Mush\Equipment\Service\DamageEquipmentServiceInterface;
use Mush\Equipment\Service\DeleteEquipmentServiceInterface;
use Mush\Equipment\Service\EquipmentService;
use Mush\Equipment\Service\EquipmentServiceInterface;
use Mush\Equipment\Service\GameEquipmentService;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\Random\D100RollServiceInterface;
use Mush\Game\Service\Random\FakeD100RollService;
use Mush\Game\Service\Random\FakeGetRandomElementsFromArrayService;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Game\Service\Random\GetRandomElementsFromArrayServiceInterface;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Game\Service\RandomService;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Hunter\Repository\HunterRepositoryInterface;
use Mush\MetaGame\Service\AdminServiceInterface;
use Mush\Modifier\Service\FakeModifierCreationService;
use Mush\Modifier\Service\ModifierCreationServiceInterface;
use Mush\Player\Repository\ClosedPlayerRepositoryInterface;
use Mush\Player\Repository\InMemoryClosedPlayerRepository;
use Mush\Player\Repository\InMemoryPlayerInfoRepository;
use Mush\Player\Repository\InMemoryPlayerRepository;
use Mush\Player\Repository\PlayerInfoRepositoryInterface;
use Mush\Player\Repository\PlayerRepositoryInterface;
use Mush\Player\Service\PlayerService;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\Project\Repository\InMemoryProjectRepository;
use Mush\Project\Repository\ProjectRepositoryInterface;
use Mush\RoomLog\Repository\InMemoryRoomLogRepository;
use Mush\RoomLog\Repository\RoomLogRepositoryInterface;
use Mush\RoomLog\Service\RoomLogService;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Status\Repository\StatusRepositoryInterface;
use Mush\Status\Service\FakeStatusService;
use Mush\Status\Service\StatusServiceInterface;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryLinkWithSolRepository;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryNeronVersionRepository;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryRebelBaseRepository;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryTradeOptionRepository;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryTradeRepository;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryXylophRepository;
use Mush\Tests\unit\Communications\TestDoubles\Service\FakeDeleteEquipmentService;
use Mush\Tests\unit\Communications\TestDoubles\Service\FakeEventService;
use Mush\Tests\unit\Communications\TestDoubles\Service\GenerateFixedTradeService;
use Mush\Tests\unit\Game\TestDoubles\FakeAdminService;
use Mush\Tests\unit\Hunter\TestDoubles\InMemoryHunterRepository;
use Mush\Tests\unit\Status\TestDoubles\InMemoryStatusRepository;
use Mush\Tests\unit\TestDoubles\Service\StubTranslationService;

/**
 * Builds services for unit tests: constructors are autowired like in production, and every volatile
 * dependency (database, randomness, events...) gets its fake.
 *
 * Create one per test, so that no state leaks from one test to another.
 */
final class TestServices
{
    /** Volatile dependencies, replaced by a fake in every test. */
    private const array FAKES = [
        AdminServiceInterface::class => FakeAdminService::class,
        ClosedPlayerRepositoryInterface::class => InMemoryClosedPlayerRepository::class,
        D100RollServiceInterface::class => FakeD100RollService::class,
        DaedalusRepositoryInterface::class => InMemoryDaedalusRepository::class,
        DeleteEquipmentServiceInterface::class => FakeDeleteEquipmentService::class,
        EventServiceInterface::class => FakeEventService::class,
        GameEquipmentRepositoryInterface::class => InMemoryGameEquipmentRepository::class,
        GenerateTradeInterface::class => GenerateFixedTradeService::class,
        GetRandomElementsFromArrayServiceInterface::class => FakeGetRandomElementsFromArrayService::class,
        HunterRepositoryInterface::class => InMemoryHunterRepository::class,
        LinkWithSolRepositoryInterface::class => InMemoryLinkWithSolRepository::class,
        ModifierCreationServiceInterface::class => FakeModifierCreationService::class,
        NeronVersionRepositoryInterface::class => InMemoryNeronVersionRepository::class,
        PlayerInfoRepositoryInterface::class => InMemoryPlayerInfoRepository::class,
        PlayerRepositoryInterface::class => InMemoryPlayerRepository::class,
        ProjectRepositoryInterface::class => InMemoryProjectRepository::class,
        RebelBaseRepositoryInterface::class => InMemoryRebelBaseRepository::class,
        RoomLogRepositoryInterface::class => InMemoryRoomLogRepository::class,
        StatusRepositoryInterface::class => InMemoryStatusRepository::class,
        StatusServiceInterface::class => FakeStatusService::class,
        TradeOptionRepositoryInterface::class => InMemoryTradeOptionRepository::class,
        TradeRepositoryInterface::class => InMemoryTradeRepository::class,
        TranslationServiceInterface::class => StubTranslationService::class,
        XylophRepositoryInterface::class => InMemoryXylophRepository::class,
    ];

    /** Our own logic behind an interface: tests run the real one. */
    private const array REAL = [
        DamageEquipmentServiceInterface::class => DamageEquipmentService::class,
        EquipmentServiceInterface::class => EquipmentService::class,
        GameEquipmentServiceInterface::class => GameEquipmentService::class,
        PlayerServiceInterface::class => PlayerService::class,
        RandomServiceInterface::class => RandomService::class,
        RoomLogServiceInterface::class => RoomLogService::class,
    ];

    /** @var array<class-string, object> */
    private array $provided;

    /** @var array<class-string, object> */
    private array $built = [];

    /** @var list<class-string> */
    private array $beingBuilt = [];

    public function __construct()
    {
        $this->provided = [GetRandomIntegerServiceInterface::class => new FakeGetRandomIntegerService(0)];
    }

    /**
     * Replaces a service, for this test only.
     *
     * @template T of object
     *
     * @param class-string<T> $service
     * @param T               $implementation
     */
    public function provide(string $service, object $implementation): self
    {
        if (isset($this->built[$service])) {
            throw new \LogicException("{$service} is already used by another service: provide it before getting any.");
        }
        $this->provided[$service] = $implementation;

        return $this;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $service
     *
     * @return T
     */
    public function get(string $service): object
    {
        return $this->provided[$service] ?? $this->built[$service] ??= $this->build($service);
    }

    private function build(string $service): object
    {
        $path = implode(' -> ', [...$this->beingBuilt, $service]);
        if (\in_array($service, $this->beingBuilt, true)) {
            throw new \LogicException("Circular dependency: {$path}");
        }

        $class = new \ReflectionClass(self::FAKES[$service] ?? self::REAL[$service] ?? $service);
        if (!$class->isInstantiable()) {
            throw new \LogicException("No fake for {$path}. Add it to TestServices, or provide() one in the test.");
        }

        $this->beingBuilt[] = $service;

        try {
            return $class->newInstanceArgs($this->dependenciesOf($class));
        } finally {
            array_pop($this->beingBuilt);
        }
    }

    /** @return array<string, object> */
    private function dependenciesOf(\ReflectionClass $class): array
    {
        $dependencies = [];
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->isDefaultValueAvailable()) {
                continue;
            }
            $type = $parameter->getType();
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
                throw new \LogicException("{$class->getName()} needs a value for \${$parameter->getName()}: provide() it in the test.");
            }
            $dependencies[$parameter->getName()] = $this->get($type->getName());
        }

        return $dependencies;
    }
}
