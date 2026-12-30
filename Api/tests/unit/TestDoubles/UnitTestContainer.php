<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use Doctrine\ORM\EntityRepository;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\Finder\Finder;

/**
 * The application's own Symfony container, where each interface with a fake uses it.
 *
 * Services and fakes are discovered, not listed:
 * - services come from `config/services.yaml`, as in production;
 * - an interface uses the fake named after it: `InMemory*`, `Fake*`, `Fixed*` or `Stub*`, in `src` or a `TestDoubles` folder.
 *   Other fakes are used when a property of the test has their type;
 * - what has neither (Doctrine, Symfony...) is a PHPUnit stub.
 */
final class UnitTestContainer
{
    /** @var null|class-string<Container> */
    private static ?string $compiledContainer = null;

    /** @var array<string, string> the service used by each interface that has fakes */
    private static array $usedBy = [];

    /** A new container, with new fakes. It is compiled once for all tests. */
    public static function create(object ...$chosenFakes): Container
    {
        self::$compiledContainer ??= self::compile();

        $container = new self::$compiledContainer();
        foreach ($chosenFakes as $fake) {
            $replaced = array_intersect_key(self::$usedBy, class_implements($fake));
            foreach (array_unique([$fake::class, ...array_values($replaced)]) as $id) {
                $container->set($id, $fake);
            }
        }

        return $container;
    }

    public static function isFake(string $class): bool
    {
        return str_contains($class, '\TestDoubles\\') || preg_match('/\\\(InMemory|Fake|Fixed)\w+$/', $class) === 1;
    }

    /** @internal used by the compiled container */
    public static function ambiguous(string $interface, string $candidates): never
    {
        throw new \LogicException("{$interface} has several fakes: {$candidates}. Choose one with a property of that type.");
    }

    private static function compile(): string
    {
        $builder = new ContainerBuilder();
        (new YamlFileLoader($builder, new FileLocator(\dirname(__DIR__, 3) . '/config')))->load('services.yaml');
        foreach ($builder->getDefinitions() as $id => $definition) {
            if (!class_exists($definition->getClass() ?? $id) || $definition->getDecoratedService() !== null) {
                $builder->removeDefinition($id);
            }
        }

        foreach ($builder->getAliases() as $id => $alias) {
            if (!$builder->has((string) $alias)) {
                $builder->removeAlias($id);
            }
        }

        self::useFakes($builder);
        self::stubWhatIsMissing($builder);

        foreach ([...$builder->getDefinitions(), ...$builder->getAliases()] as $service) {
            $service->setPublic(true);
        }
        // A service that can't be built is only an error for the tests that use it.
        $builder->getCompilerPassConfig()->setRemovingPasses([]);
        $builder->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $builder->compile();

        $class = 'CompiledUnitTestContainer';
        eval(substr((new PhpDumper($builder))->dump(['class' => $class]), \strlen('<?php')));

        return $class;
    }

    private static function useFakes(ContainerBuilder $builder): void
    {
        $candidates = [];
        foreach (self::discoverFakes() as $fake) {
            $builder->setDefinition($fake, (new Definition($fake))->setAutowired(true));
            foreach (class_implements($fake) as $interface) {
                if (str_starts_with($interface, 'Mush\\')) {
                    $candidates[$interface][] = $fake;
                }
            }
        }

        foreach ($candidates as $interface => $fakes) {
            $defaultFakes = self::defaultFakesOf($interface, $fakes);
            if (\count($defaultFakes) === 1) {
                $builder->setAlias($interface, $defaultFakes[0]);
            } elseif ($defaultFakes !== []) {
                $builder->removeAlias($interface);
                $builder->register($interface, $interface)
                    ->setFactory([self::class, 'ambiguous'])
                    ->setArguments([$interface, implode(', ', $defaultFakes)]);
            }
            self::$usedBy[$interface] = $builder->hasAlias($interface) ? (string) $builder->getAlias($interface) : $interface;
        }
    }

    /** The fakes named after the interface, or shared by all modules. */
    private static function defaultFakesOf(string $interface, array $fakes): array
    {
        $name = str_replace('Interface', '', substr(strrchr($interface, '\\'), 1));
        $named = array_filter($fakes, static fn (string $fake) => preg_match("/\\\\(InMemory|Fake|Fixed|Stub){$name}$/", $fake) === 1);
        $shared = array_filter($named, static fn (string $fake) => str_starts_with($fake, __NAMESPACE__ . '\\'));

        return array_values($shared ?: $named);
    }

    private static function discoverFakes(): iterable
    {
        $files = (new Finder())->files()->in([\dirname(__DIR__, 3) . '/src', \dirname(__DIR__, 3) . '/tests/unit'])->name('*.php')->sortByName();
        foreach ($files as $file) {
            $class = (str_contains($file->getPath(), '/tests/unit') ? 'Mush\Tests\unit\\' : 'Mush\\')
                . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            if (self::isFake($class) && class_exists($class) && (new \ReflectionClass($class))->isInstantiable()) {
                yield $class;
            }
        }
    }

    private static function stubWhatIsMissing(ContainerBuilder $builder): void
    {
        foreach ($builder->getDefinitions() as $id => $definition) {
            $class = $definition->getClass() ?? $id;
            if (is_subclass_of($class, EntityRepository::class)) {
                self::registerStub($builder, $class);

                continue;
            }
            foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
                $type = $parameter->getType();
                if ($type instanceof \ReflectionNamedType && self::canBeStubbed($type) && !$builder->has($type->getName())) {
                    self::registerStub($builder, $type->getName());
                }
            }
        }
    }

    /** Our own interfaces, and everything from Doctrine, Symfony... but never an entity. */
    private static function canBeStubbed(\ReflectionNamedType $type): bool
    {
        return !$type->isBuiltin() && (interface_exists($type->getName()) || !str_starts_with($type->getName(), 'Mush\\'));
    }

    private static function registerStub(ContainerBuilder $builder, string $class): void
    {
        $builder->register($class, $class)->setFactory([StubFactory::class, 'stub'])->setArguments([$class]);
    }
}
