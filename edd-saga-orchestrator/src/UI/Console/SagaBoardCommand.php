<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\UI\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:saga-board', description: 'Observability board listing saga instances and their current state')]
final class SagaBoardCommand extends Command
{
    public function __construct(private Connection $connection)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Max sagas to list', 20);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT);
        if ($limit === false) {
            throw new \RuntimeException('Limit must be an integer');
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, aggregate_id, status, version, created_at, updated_at FROM saga ORDER BY updated_at DESC LIMIT ?',
            [$limit]
        );

        $table = new Table($output);
        $table->setHeaders(['Saga ID', 'Order ID', 'Status', 'Version', 'Created', 'Updated']);

        $stuck = 0;
        foreach ($rows as $row) {
            $status = $this->stringValue($row, 'status');
            $updatedAt = $this->stringValue($row, 'updated_at');

            $isTerminal = \in_array($status, ['confirmed', 'compensated', 'failed'], true);
            if (!$isTerminal && strtotime($updatedAt) !== false && time() - (int) strtotime($updatedAt) > 300) {
                $status .= ' (STUCK?)';
                $stuck++;
            }

            $table->addRow([
                substr($this->stringValue($row, 'id'), 0, 12) . '…',
                $this->stringValue($row, 'aggregate_id'),
                $status,
                $this->stringValue($row, 'version'),
                $this->stringValue($row, 'created_at'),
                $updatedAt,
            ]);
        }

        $table->render();
        $output->writeln(\sprintf('%d saga(s) shown.', \count($rows)));

        if ($stuck > 0) {
            $output->writeln("<error>ALARM: $stuck saga(s) look stuck (non-terminal, no update for 5+ minutes)</error>");

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function stringValue(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (\is_string($value)) {
            return $value;
        }
        if (\is_int($value) || \is_float($value)) {
            return (string) $value;
        }

        return '';
    }
}
