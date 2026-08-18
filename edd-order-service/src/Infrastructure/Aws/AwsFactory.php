<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Aws;

use AsyncAws\Core\Configuration;
use AsyncAws\EventBridge\EventBridgeClient;
use AsyncAws\Sns\SnsClient;
use AsyncAws\Sqs\SqsClient;

final class AwsFactory
{
    public static function createSnsClient(string $endpoint, string $region, string $key, string $secret): SnsClient
    {
        return new SnsClient(Configuration::create([
            'endpoint' => $endpoint,
            'region' => $region,
            'accessKeyId' => $key,
            'accessKeySecret' => $secret,
        ]));
    }

    public static function createSqsClient(string $endpoint, string $region, string $key, string $secret): SqsClient
    {
        return new SqsClient(Configuration::create([
            'endpoint' => $endpoint,
            'region' => $region,
            'accessKeyId' => $key,
            'accessKeySecret' => $secret,
        ]));
    }

    public static function createEventBridgeClient(string $endpoint, string $region, string $key, string $secret): EventBridgeClient
    {
        return new EventBridgeClient(Configuration::create([
            'endpoint' => $endpoint,
            'region' => $region,
            'accessKeyId' => $key,
            'accessKeySecret' => $secret,
        ]));
    }
}
