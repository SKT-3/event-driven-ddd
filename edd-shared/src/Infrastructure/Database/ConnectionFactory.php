<?php

declare(strict_types=1);

namespace Edd\Shared\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;

final class ConnectionFactory
{
    public static function create(string $url): Connection
    {
        $params = (new DsnParser())->parse($url);

        $params['driver'] = 'pdo_pgsql';

        return DriverManager::getConnection($params);
    }
}
