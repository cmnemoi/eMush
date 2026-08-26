<?php

declare(strict_types=1);

namespace Mush\Player\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Mush\Player\Entity\ClosedPlayer;

/**
 * @template-extends ServiceEntityRepository<ClosedPlayer>
 */
class ClosedPlayerRepository extends ServiceEntityRepository implements ClosedPlayerRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ClosedPlayer::class);
    }

    public function save(ClosedPlayer $closedPlayer): void
    {
        $this->getEntityManager()->persist($closedPlayer);
        $this->getEntityManager()->flush();
    }

    public function findOneByUserIdAndClosedDaedalusId(int $userId, int $closedDaedalusId): ?ClosedPlayer
    {
        return $this->createQueryBuilder('closed_player')
            ->innerJoin('closed_player.playerInfo', 'player_info')
            ->innerJoin('player_info.user', 'user')
            ->where('user.id = :userId')
            ->andWhere('closed_player.closedDaedalus = :closedDaedalusId')
            ->setParameter('userId', $userId)
            ->setParameter('closedDaedalusId', $closedDaedalusId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
