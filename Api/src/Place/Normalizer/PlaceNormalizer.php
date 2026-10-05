<?php

declare(strict_types=1);

namespace Mush\Place\Normalizer;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Mush\Daedalus\Enum\DaedalusVariableEnum;
use Mush\Equipment\Entity\Config\ItemConfig;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Entity\GameItem;
use Mush\Equipment\Entity\Mechanics\Blueprint;
use Mush\Equipment\Entity\Mechanics\Book;
use Mush\Equipment\Enum\EquipmentClassEnum;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\EquipmentMechanicEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\MetaGame\Enum\SkinEnum;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Player;
use Mush\Project\Enum\ProjectName;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Entity\ContentStatus;
use Mush\Status\Entity\Status;
use Mush\Status\Enum\EquipmentStatusEnum;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class PlaceNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    private TranslationServiceInterface $translationService;

    public function __construct(
        TranslationServiceInterface $translationService
    ) {
        $this->translationService = $translationService;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Place::class => true,
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Place;
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Place $room */
        $room = $object;

        if (!($currentPlayer = $context['currentPlayer'] ?? [])) {
            throw new \LogicException('Current player is missing from context');
        }

        $players = $this->normalizePlayers(
            $room,
            $currentPlayer,
            $format,
            $context
        );

        $doors = $this->normalizeDoors(
            $room,
            $format,
            $context
        );

        $statuses = $this->normalizeStatuses(
            $room,
            $currentPlayer,
            $format,
            $context
        );

        $grouped = array_reduce(
            $room->getEquipments()->toArray(),
            static function (array $carry, GameEquipment $equipment): array {
                $class = $equipment->getNormalizationClass();
                $carry[$class][] = $equipment;

                return $carry;
            },
            []
        );

        $items = new ArrayCollection($grouped[EquipmentClassEnum::GAME_ITEM] ?? []);
        $equipments = new ArrayCollection($grouped[EquipmentClassEnum::GAME_EQUIPMENT] ?? []);
        $entities = new ArrayCollection($grouped[EquipmentClassEnum::ENTITY] ?? []);

        // If there are multiple sofas in the same room, allow them to be displayed in the shelf
        $items = $this->handleMultipleInstanceEquipments($room, $equipments, $items);
        $items = $this->putContaminatedItemsOnTop($items);
        $normalizedEquipments = $this->normalizeEquipments(
            currentPlayer: $currentPlayer,
            equipments: $equipments,
            format: $format,
            context: $context
        );
        $normalizedItems = $this->buildNormalizedItems($room, $equipments, $items, $currentPlayer, $format, $context);

        $normalizedEntities = $this->normalizeEquipments(
            currentPlayer: $currentPlayer,
            equipments: $entities,
            format: $format,
            context: $context
        );

        $language = $room->getDaedalus()->getLanguage();

        $currentPlayerIsFocused = $currentPlayer->getFocusedTerminal() !== null;

        return [
            'id' => $room->getId(),
            'key' => $room->getName(),
            'name' => $this->translationService->translate($room->getName() . '.name', [], 'rooms', $language),
            'statuses' => !$currentPlayerIsFocused ? $statuses : [],
            'doors' => !$currentPlayerIsFocused ? $doors : [],
            'players' => !$currentPlayerIsFocused ? $players : [],
            'items' => !$currentPlayerIsFocused ? $normalizedItems : [],
            'equipments' => !$currentPlayerIsFocused ? $normalizedEquipments : [],
            'entities' => !$currentPlayerIsFocused ? $normalizedEntities : [],
            'type' => $room->getType(),
            'skins' => $this->getSkins($room),
        ];
    }

    /**
     * Normalizes the items a player can reach from a room, using the exact same
     * filtering, grouping and sorting rules as the room inventory.
     *
     * @param Collection<array-key, GameEquipment> $additionalEquipments extra equipments to include on top of the room's ones (e.g. the player's inventory)
     */
    public function normalizeReachableItems(
        Place $room,
        Collection $additionalEquipments,
        Player $currentPlayer,
        ?string $format,
        array $context
    ): array {
        $allEquipments = new ArrayCollection(
            array_merge($room->getEquipments()->toArray(), $additionalEquipments->toArray())
        );

        [$equipments, $items] = $this->partitionItemsAndEquipments($allEquipments);

        return $this->buildNormalizedItems($room, $equipments, $items, $currentPlayer, $format, $context);
    }

    private function normalizePlayers(Place $room, Player $currentPlayer, ?string $format, array $context): array
    {
        $players = [];

        /** @var Player $player */
        foreach ($room->getPlayers()->getPlayerAlive() as $player) {
            if ($currentPlayer !== $player) {
                $players[] = $this->normalizer->normalize($player, $format, $context);
            }
        }

        return $players;
    }

    private function normalizeStatuses(Place $room, Player $currentPlayer, ?string $format, array $context): array
    {
        $statuses = [];

        /** @var Status $status */
        foreach ($room->getStatuses() as $status) {
            if ($status->getVisibility() === VisibilityEnum::PUBLIC) {
                $statuses[] = $this->normalizer->normalize($status, $format, $context);
            }
            if ($status->getVisibility() === VisibilityEnum::MUSH && $currentPlayer->isMush()) {
                $statuses[] = $this->normalizer->normalize($status, $format, $context);
            }
        }

        return $statuses;
    }

    private function normalizeDoors(Place $room, ?string $format, array $context): array
    {
        $doors = [];

        /** @var Door $door */
        foreach ($room->getDoors() as $door) {
            $normedDoor = $this->normalizer->normalize($door, $format, $context);
            if (\is_array($normedDoor)) {
                $doors[] = array_merge(
                    $normedDoor,
                    ['direction' => $door
                        ->getRooms()
                        ->filter(static fn (Place $doorRoom) => $doorRoom !== $room)
                        ->first()
                        ->getName(),
                    ]
                );
            }
        }

        return $doors;
    }

    /**
     * Normalizes equipments in the room for the given player.
     *
     * @param Player                               $currentPlayer player to normalize items for
     * @param Collection<array-key, GameEquipment> $equipments    equipments to normalize
     * @param ?string                              $format        format to use for normalization
     * @param array                                $context       context to use for normalization
     *
     * @throws ExceptionInterface
     */
    private function normalizeEquipments(
        Player $currentPlayer,
        Collection $equipments,
        ?string $format,
        array $context
    ): array {
        $normalizedEquipments = [];

        foreach ($equipments as $equipment) {
            if (!($equipment->getEquipment()->isPersonal() && $equipment->getOwner() !== $currentPlayer)) {
                $normalizedEquipments[] = $this->normalizer->normalize($equipment, $format, $context);
            }
        }

        return $normalizedEquipments;
    }

    /**
     * Splits a collection of equipments between equipments and items, ignoring doors.
     *
     * @param ArrayCollection<array-key, GameEquipment> $equipments
     */
    private function partitionItemsAndEquipments(ArrayCollection $equipments): array
    {
        $partitioned = $equipments
            ->filter(static fn (GameEquipment $gameEquipment) => $gameEquipment->getClassName() !== Door::class)
            ->partition(
                static fn ($_, GameEquipment $gameEquipment) => $gameEquipment->getNormalizationClass() === EquipmentClassEnum::GAME_EQUIPMENT
            );

        return [$partitioned[0], $partitioned[1]];
    }

    /**
     * Applies the shelf-display rules (multiple instances, contaminated on top) and normalizes items.
     */
    private function buildNormalizedItems(
        Place $room,
        ArrayCollection $equipments,
        ArrayCollection $items,
        Player $currentPlayer,
        ?string $format,
        array $context
    ): array {
        // If there are multiple sofas in the same room, allow them to be displayed in the shelf
        $items = $this->handleMultipleInstanceEquipments($room, $equipments, $items);
        $items = $this->putContaminatedItemsOnTop($items);

        return $this->normalizeItems($items, $currentPlayer, $format, $context);
    }

    /**
     * Normalizes items in the room for the given player.
     */
    private function normalizeItems(ArrayCollection $items, Player $currentPlayer, ?string $format, array $context): array
    {
        $piles = [];

        // For each group of item
        foreach ($this->groupItemCollectionByName($items, $currentPlayer) as $itemGroup) {
            $patron = $itemGroup->first();

            $patronConfig = $patron->getEquipment();

            if ($patronConfig instanceof ItemConfig) {
                // If not stackable, normalize each occurrence of the item
                if (!$patronConfig->isStackable()) {
                    $piles = $this->handleNonStackableItem(
                        $itemGroup,
                        $currentPlayer,
                        $format,
                        $context,
                        $piles
                    );
                } elseif (!($patronConfig->isPersonal() && $patron->getOwner() !== $currentPlayer)) {
                    $piles = $this->handleStackableItem(
                        $itemGroup,
                        $currentPlayer,
                        $format,
                        $context,
                        $piles
                    );
                }
            } else {
                $piles = $this->handleNonStackableItem(
                    $itemGroup,
                    $currentPlayer,
                    $format,
                    $context,
                    $piles
                );
            }
        }

        // Sort items in a stack fashion in shelves : last in, first out
        usort($piles, static fn (array $a, array $b) => $a['updatedAt'] <=> $b['updatedAt']);

        // remove updatedAt from the normalized items because it's not needed in the response
        return array_map(static fn (array $item) => array_diff_key($item, ['updatedAt' => null]), $piles);
    }

    private function handleNonStackableItem(
        ArrayCollection $itemGroup,
        Player $currentPlayer,
        ?string $format,
        array $context,
        array $piles
    ): array {
        foreach ($itemGroup as $item) {
            if (!($item->getEquipment()->isPersonal() && $item->getOwner() !== $currentPlayer)) {
                $piles[] = $this->normalizer->normalize($item, $format, $context);
            }
        }

        // Sort items in a stack fashion in shelves : last in, first out
        usort($piles, static fn (array $a, array $b) => $a['updatedAt'] <=> $b['updatedAt']);

        return $piles;
    }

    private function handleStackableItem(
        ArrayCollection $itemGroup,
        Player $currentPlayer,
        ?string $format,
        array $context,
        array $piles
    ): array {
        $statusesPiles = $this->groupByStatus($itemGroup, $currentPlayer);

        $oldestItemUpdatedDate = new \DateTime();
        foreach ($statusesPiles as $pileName => $statusesPile) {
            $item = current($statusesPile);
            if (!$item) {
                throw new \Exception('Item is null');
            }

            // The updated time of the pile is when the oldest item was updated
            // so the pile always stays at the same place in the shelf until the last item of it is picked up
            $oldestItemUpdatedDate = $item->getUpdatedAt() < $oldestItemUpdatedDate ? $item->getUpdatedAt() : $oldestItemUpdatedDate;

            /** @var array $normalizedItem */
            $normalizedItem = $this->normalizer->normalize($item, $format, $context);
            $normalizedItem['updatedAt'] = $oldestItemUpdatedDate;

            $countItem = \count($statusesPile);
            if ($countItem > 1) {
                $normalizedItem['number'] = $countItem;
            }
            $piles[] = $normalizedItem;
        }

        return $piles;
    }

    /**
     * Groups a collection of items by their names.
     *
     * Items hidden from the player will not be included in the result.
     */
    private function groupItemCollectionByName(ArrayCollection $items, Player $currentPlayer): array
    {
        $itemsGroup = [];

        /** @var GameItem $item */
        foreach ($items as $item) {
            // Do not include items hidden to the player
            $hiddenStatus = $item->getStatusByName(EquipmentStatusEnum::HIDDEN);
            if (!$hiddenStatus || ($hiddenStatus->getTarget() === $currentPlayer)) {
                $name = $item->getName();

                // Magebooks have the same name, group them by their associated skills
                $book = $item->getEquipment()->getMechanicByName(EquipmentMechanicEnum::BOOK);
                if ($book instanceof Book) {
                    $name .= $book->getSkill()->toString();
                }
                // Blueprints have the same name, group them by their crafted equipment and ingredients
                $blueprint = $item->getEquipment()->getMechanicByName(EquipmentMechanicEnum::BLUEPRINT);
                if ($blueprint instanceof Blueprint) {
                    $name .= $blueprint->getCraftedEquipmentName() . $blueprint->getIngredientsNames();
                }

                if (!isset($itemsGroup[$name])) {
                    $itemsGroup[$name] = new ArrayCollection();
                }

                /** @var Collection $currentCollection */
                $currentCollection = $itemsGroup[$name];
                $currentCollection->add($item);
            }
        }

        return $itemsGroup;
    }

    /**
     * Given a collection of gameItem, group them by status in an array.
     *
     * @return array<string, array<GameItem>>
     */
    private function groupByStatus(Collection $itemsGroup, Player $currentPlayer): array
    {
        $pile = [];

        /** @var GameItem $item */
        foreach ($itemsGroup as $item) {
            $pileName = $this->getPileName($item, $currentPlayer);
            if (!isset($pile[$pileName])) {
                $pile[$pileName] = [];
            }
            $pile[$pileName][] = $item;
        }

        return $pile;
    }

    /**
     * Return the name of the pile for a given item.
     */
    private function getPileName(GameItem $item, Player $currentPlayer): string
    {
        $itemStatuses = $item->getStatuses();

        $statusesFilter = EquipmentStatusEnum::splitItemPileStatus();
        if ($currentPlayer->isMush()) {
            $statusesFilter[] = EquipmentStatusEnum::CONTAMINATED;
        }

        /** @var ArrayCollection<array-key, Status> $relevantStatuses */
        $relevantStatuses = $itemStatuses->filter(static fn (Status $status) => \in_array($status->getName(), $statusesFilter, true));
        if ($relevantStatuses->isEmpty()) {
            return 'no_status';
        }

        $statusNames = $relevantStatuses->map(fn (Status $status) => $this->getStatusPileName($status))->toArray();

        // Sort status names to ensure consistent ordering
        sort($statusNames);

        // Join all status names with underscores to create unique pile name
        return implode('_', $statusNames);
    }

    /**
     * Return the part of the pile name contributed by a given status.
     */
    private function getStatusPileName(Status $status): string
    {
        if ($status instanceof ContentStatus) {
            return $status->getContent();
        }
        if ($status instanceof ChargeStatus) {
            return $status->getName() . '_' . $status->getCharge();
        }
        if ($status->getName() === EquipmentStatusEnum::PRIVATE_PROPERTY) {
            return $status->getName() . '_' . $status->getTarget()?->getId();
        }

        return $status->getName();
    }

    /**
     * Put contaminated items on top of the shelf.
     */
    private function putContaminatedItemsOnTop(ArrayCollection $items): ArrayCollection
    {
        $items = $items->toArray();
        usort(
            $items,
            static fn (GameEquipment $a, GameEquipment $b) => $b->hasStatus(EquipmentStatusEnum::CONTAMINATED) <=> $a->hasStatus(EquipmentStatusEnum::CONTAMINATED)
        );

        return new ArrayCollection($items);
    }

    private function getSkins(Place $place): array
    {
        $skins = $this->getProjectSkins($place);

        // add damage skins (only if bric broc is not finished)
        if (!$place->getDaedalus()->hasFinishedProject(ProjectName::BRIC_BROC)) {
            $daedalusHull = $place->getDaedalus()->getVariableByName(DaedalusVariableEnum::HULL);
            $hullPercentage = floor($daedalusHull->getValue() / $daedalusHull->getMaxValue() * 100);

            $damageTiers = [
                90 => SkinEnum::DAMAGE_TIER_1,
                70 => SkinEnum::DAMAGE_TIER_2,
                50 => SkinEnum::DAMAGE_TIER_3,
            ];

            foreach ($damageTiers as $threshold => $skin) {
                if ($hullPercentage < $threshold) {
                    $skins[] = ['skinName' => $skin];
                }
            }
        }

        // add dead mush in medlab
        if (
            $place->getName() === RoomEnum::MEDLAB
            && $place->getDaedalus()->getPlayers()->isThereAMushUnlockingProjects()
        ) {
            $skins[] = ['skinName' => SkinEnum::MUSH_DEAD];
        }

        return $skins;
    }

    private function getProjectSkins(Place $place): array
    {
        $skins = [];
        $daedalus = $place->getDaedalus();

        $skinMap = SkinEnum::getProjectPlacesSkins();

        $placeSkins = $skinMap[SkinEnum::ALL_ROOM];
        foreach ($placeSkins as $project => $skin) {
            if ($daedalus->hasFinishedProject(ProjectName::from($project))) {
                $skins[] = ['skinName' => $skin];
            }
        }

        $placeKey = $place->getName();
        if (!\array_key_exists($placeKey, $skinMap)) {
            return $skins;
        }
        $placeSkins = $skinMap[$placeKey];
        foreach ($placeSkins as $project => $skin) {
            if ($daedalus->hasFinishedProject(ProjectName::from($project))) {
                $skins[] = ['skinName' => $skin];
            }
        }

        return $skins;
    }

    /**
     * Handles the logic for displaying multiple instances of specific equipment types in the shelf.
     */
    private function handleMultipleInstanceEquipments(Place $room, ArrayCollection $equipments, ArrayCollection $items): ArrayCollection
    {
        $multiInstanceEquipments = [EquipmentEnum::SWEDISH_SOFA];

        foreach ($multiInstanceEquipments as $equipmentName) {
            if ($room->getEquipmentsByNames([$equipmentName])->count() > 1) {
                /** @var GameItem $equipment */
                foreach ($equipments as $equipment) {
                    if ($equipment->getName() === $equipmentName && !$items->contains($equipment)) {
                        $items->add($equipment);
                    }
                }
            }
        }

        return $items;
    }
}
