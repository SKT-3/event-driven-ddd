<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Database;

use Doctrine\ORM\EntityManager;
use Edd\InventoryService\Domain\Exception\ReservationNotFoundException;
use Edd\InventoryService\Domain\Reservation;
use Edd\InventoryService\Domain\ReservationRepository;

final class DoctrineReservationRepository implements ReservationRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(Reservation $reservation): void
    {
        $this->entityManager->persist($reservation);
    }

    public function update(Reservation $reservation): void
    {
        $this->entityManager->persist($reservation);
    }

    public function getByOrderId(string $orderId): Reservation
    {
        $result = $this->entityManager->getRepository(Reservation::class)->findOneBy(['orderId' => $orderId]);

        if (!$result instanceof Reservation) {
            throw ReservationNotFoundException::forOrderId($orderId);
        }

        return $result;
    }
}
