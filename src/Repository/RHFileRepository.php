<?php

namespace App\Repository;

use App\Entity\RHFile;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RHFile>
 *
 * @method RHFile|null find($id, $lockMode = null, $lockVersion = null)
 * @method RHFile|null findOneBy(array $criteria, array $orderBy = null)
 * @method RHFile[]    findAll()
 * @method RHFile[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RHFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RHFile::class);
    }

    public function save(RHFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(RHFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByUploadedBy(User $user): array
    {
        return $this->createQueryBuilder('rf')
            ->andWhere('rf.uploadedBy = :user')
            ->setParameter('user', $user)
            ->orderBy('rf.uploadedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('rf')
            ->orderBy('rf.uploadedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByIds(array $ids): array
    {
        return $this->createQueryBuilder('rf')
            ->andWhere('rf.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }
}
