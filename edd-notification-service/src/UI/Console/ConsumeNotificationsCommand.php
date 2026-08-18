<?php

declare(strict_types=1);

namespace Edd\NotificationService\UI\Console;

use Edd\NotificationService\Infrastructure\Aws\NotificationConsumer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:consume-notifications')]
final class ConsumeNotificationsCommand extends Command
{
    public function __construct(private NotificationConsumer $consumer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Messages to consume before exiting', 1);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT);
        if ($limit === false) {
            throw new \RuntimeException('Limit must be an integer');
        }

        $processed = 0;
        for ($i = 0; $i < $limit; $i++) {
            $processed += $this->consumer->runOnce();
        }

        $output->writeln("Processed $processed notification(s)");

        return Command::SUCCESS;
    }
}
