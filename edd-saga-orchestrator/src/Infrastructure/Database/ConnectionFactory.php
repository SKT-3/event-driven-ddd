<?php
declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class ConnectionFactory
{
    public static function create(string $url): Connection
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['host'])) {
            throw new \InvalidArgumentException('Invalid database URL');
        }

        return DriverManager::getConnection([
            'driver' => 'pdo_pgsql',
            'host' => $parts['host'],
            'port' => $parts['port'] ?? 5432,
            'user' => $parts['user'] ?? '',
            'password' => $parts['pass'] ?? '',
            'dbname' => isset($parts['path']) ? ltrim($parts['path'], '/') : '',
        ]);
    }
}
