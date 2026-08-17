<?php

declare(strict_types=1);

namespace Edd\Shared\Infrastructure\Database;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

final class EntityManagerFactory
{
    /**
     * @param list<string> $entityPaths
     */
    public static function create(string $url, array $entityPaths): EntityManager
    {
        $params = (new DsnParser())->parse($url);
        $params['driver'] = 'pdo_pgsql';

        $connection = DriverManager::getConnection($params);
        $config = ORMSetup::createAttributeMetadataConfiguration($entityPaths, true);
        $config->enableNativeLazyObjects(true);

        return new EntityManager($connection, $config);
    }
}
