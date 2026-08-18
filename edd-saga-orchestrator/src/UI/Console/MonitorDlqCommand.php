<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\UI\Console;

use AsyncAws\Sqs\SqsClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:monitor-dlqs')]
final class MonitorDlqCommand extends Command
{
    public function __construct(private SqsClient $sqs)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dlqs = [
            'http://127.0.0.1:4566/000000000000/order-service-dlq',
            'http://127.0.0.1:4566/000000000000/inventory-service-dlq',
            'http://127.0.0.1:4566/000000000000/payment-service-dlq',
            'http://127.0.0.1:4566/000000000000/notification-service-dlq',
            'http://127.0.0.1:4566/000000000000/analytics-service-dlq',
        ];

        $alarm = false;
        foreach ($dlqs as $url) {
            $result = $this->sqs->getQueueAttributes([
                'QueueUrl' => $url,
                'AttributeNames' => ['ApproximateNumberOfMessages'],
            ]);
            $attrs = $result->getAttributes();
            $depth = (int) ($attrs['ApproximateNumberOfMessages'] ?? 0);
            $name = basename($url);

            $output->writeln("$name: $depth");

            if ($depth > 0) {
                $alarm = true;
                $output->writeln("<error>ALARM: $name has $depth message(s)</error>");
            }
        }

        return $alarm ? Command::FAILURE : Command::SUCCESS;
    }
}
