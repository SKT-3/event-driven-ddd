<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\UI\Console;

use Edd\SagaOrchestrator\Infrastructure\Saga\SagaCommandRelay;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:relay-commands')]
final class RelayCommand extends Command
{
    public function __construct(private SagaCommandRelay $relay)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Commands to relay in this run', 100);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT);
        if ($limit === false) {
            throw new \RuntimeException('Limit must be an integer');
        }

        $sent = $this->relay->run($limit);
        $output->writeln("Relayed $sent command(s)");

        return Command::SUCCESS;
    }
}
