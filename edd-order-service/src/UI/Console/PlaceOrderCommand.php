<?php
declare(strict_types=1);

namespace Edd\OrderService\UI\Console;

use Edd\OrderService\Application\PlaceOrder;
use Edd\OrderService\Application\PlaceOrderHandler;
use Edd\Shared\CorrelationId;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:place-order')]
final class PlaceOrderCommand extends Command
{
    public function __construct(private PlaceOrderHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('customerId', InputArgument::REQUIRED)
            ->addArgument('productId', InputArgument::REQUIRED)
            ->addArgument('quantity', InputArgument::REQUIRED)
            ->addArgument('amount', InputArgument::REQUIRED)
            ->addArgument('correlationId', InputArgument::OPTIONAL);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $correlationId = $input->getArgument('correlationId') ?? CorrelationId::generate()->id;

        $orderId = $this->handler->handle(new PlaceOrder(
            $input->getArgument('customerId'),
            $input->getArgument('productId'),
            (int) $input->getArgument('quantity'),
            (float) $input->getArgument('amount'),
            $correlationId,
        ));

        $output->writeln("Order placed: $orderId");
        $output->writeln("Correlation: $correlationId");

        return Command::SUCCESS;
    }
}
