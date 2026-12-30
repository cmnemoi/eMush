<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use PHPUnit\Framework\Attributes\Before;

/**
 * Fills the typed properties of a unit test with services and fakes, before `setUp()`.
 *
 * `private InMemoryTradeRepository $trades;` gives the very repository that the tested service uses.
 * When an interface has several fakes, the type of the property chooses one.
 */
trait Autowired
{
    /**
     * @before
     */
    #[Before]
    protected function autowireTest(): void
    {
        $this->useFakes();
    }

    /** For the fakes that take a value, like a chosen random number. The fakes already in properties are kept. */
    private function useFakes(object ...$fakes): void
    {
        $given = array_map(static fn (object $fake) => $fake::class, $fakes);
        $defaults = UnitTestContainer::create();
        foreach ($this->typesOfProperties() as $property => $type) {
            if (UnitTestContainer::isFake($type) && !\in_array($type, $given, true)) {
                $fakes[] = $this->{$property} ?? $defaults->get($type);
            }
        }

        $services = UnitTestContainer::create(...$fakes);
        foreach ($this->typesOfProperties() as $property => $type) {
            if ($services->has($type)) {
                $this->{$property} = $services->get($type);
            }
        }
    }

    /** @return array<string, class-string> */
    private function typesOfProperties(): array
    {
        $types = [];
        foreach ((new \ReflectionClass(self::class))->getProperties() as $property) {
            $type = $property->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin() && !$property->isStatic() && $property->getDeclaringClass()->getName() === self::class) {
                $types[$property->getName()] = $type->getName();
            }
        }

        return $types;
    }
}
