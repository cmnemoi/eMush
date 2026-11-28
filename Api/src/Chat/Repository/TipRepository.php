<?php

declare(strict_types=1);

namespace Mush\Chat\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Mush\Chat\Entity\Tip;
use Mush\Player\Entity\Player;

/**
 * @template-extends ServiceEntityRepository<Tip>
 */
final class TipRepository extends ServiceEntityRepository implements TipRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tip::class);
    }

    public function findByPlayer(Player $player): array
    {
        $queryBuilder = $this->createQueryBuilder('tip');

        $queryBuilder
            ->where('tip.player = :player')
            ->setParameter('player', $player);

        $queryBuilder->orderBy('tip.updatedAt', 'desc');

        return $queryBuilder->getQuery()->getResult();
    }

    public function deleteByPlayerAndType(Player $player, string $type): void
    {
        $queryBuilder = $this->createQueryBuilder('tip');

        $queryBuilder
            ->delete()
            ->where('tip.player = :player')
            ->andWhere('tip.type = :type')
            ->setParameter('type', $type)
            ->setParameter('player', $player);

        $queryBuilder->getQuery()->execute();
    }

    public function alreadyExist(Tip $tip): bool
    {
        $queryBuilder = $this->createQueryBuilder('tip');

        $queryBuilder
            ->where('tip.player = :player')
            ->andWhere('tip.translationKey = :translationKey')
            ->setParameter('translationKey', $tip->getTranslationKey())
            ->setParameter('player', $tip->getPlayer());

        $result = $queryBuilder->getQuery()->getOneOrNullResult();

        return $result !== null;
    }

    public function save(Tip $tip): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($tip);
        $entityManager->flush();
    }

    public function deleteByPlayer(Player $player): void
    {
        $queryBuilder = $this->createQueryBuilder('tip');

        $queryBuilder
            ->delete()
            ->where('tip.player = :player')
            ->setParameter('player', $player);

        $queryBuilder->getQuery()->execute();
    }
}
