<?php

declare(strict_types=1);

namespace Edd\OrderService\UI\Console;

use Edd\OrderService\Application\PlaceOrder;
use Edd\OrderService\Application\PlaceOrderHandler;
use Edd\OrderService\Domain\Amount;
use Edd\OrderService\Domain\CustomerId;
use Edd\OrderService\Domain\ProductId;
use Edd\OrderService\Domain\Quantity;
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
        $customerId = new CustomerId($this->requireString($input, 'customerId'));
        $productId = new ProductId($this->requireString($input, 'productId'));
        $quantity = new Quantity($this->requireInt($input, 'quantity'));
        $amount = new Amount($this->requireFloat($input, 'amount'));

        $correlationIdValue = $input->getArgument('correlationId');
        $correlationId = \is_string($correlationIdValue) ? $correlationIdValue : CorrelationId::generate()->id;

        $orderId = $this->handler->handle(new PlaceOrder($customerId, $productId, $quantity, $amount, $correlationId));

        $output->writeln("Order placed: $orderId");
        $output->writeln("Correlation: $correlationId");

        return Command::SUCCESS;
    }

    private function requireString(InputInterface $input, string $name): string
    {
        $value = $input->getArgument($name);
        if (!\is_string($value)) {
            throw new \RuntimeException("Argument '$name' must be a string");
        }

        return $value;
    }

    private function requireInt(InputInterface $input, string $name): int
    {
        $value = filter_var($input->getArgument($name), FILTER_VALIDATE_INT);
        if ($value === false) {
            throw new \RuntimeException("Argument '$name' must be an integer");
        }

        return $value;
    }

    private function requireFloat(InputInterface $input, string $name): float
    {
        $value = filter_var($input->getArgument($name), FILTER_VALIDATE_FLOAT);
        if ($value === false) {
            throw new \RuntimeException("Argument '$name' must be a float");
        }

        return $value;
    }
}
