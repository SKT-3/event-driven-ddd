<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\UI\Console;

use Edd\AnalyticsService\Application\AnalyticsConsumer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:consume-analytics')]
final class ConsumeAnalyticsCommand extends Command
{
    public function __construct(private AnalyticsConsumer $consumer)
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

        $output->writeln("Processed $processed analytics event(s)");

        return Command::SUCCESS;
    }
}
