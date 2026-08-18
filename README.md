# Event-Driven DDD on LocalStack

![CI](https://github.com/SKT-3/event-driven-ddd/actions/workflows/ci.yml/badge.svg)

A reproducible, Docker-based portfolio project demonstrating **event-driven architecture**, **Domain-Driven Design**, **durable Saga orchestration** and **clean PHP** using PHP 8.4, Symfony 7.2, PostgreSQL 15 and LocalStack.

## What it demonstrates

- DDD aggregates, domain events and bounded contexts
- Asynchronous messaging with SQS, SNS and EventBridge
- Transactional outbox for reliable dual-write handling
- Durable Saga orchestration with compensating actions
- Idempotent consumers with correlation ID propagation
- DLQ / dead-letter queue handling
- PHPStan level 10 on every service
- PHP-CS-Fixer linting in CI

## Architecture & saga flow

A single saga orchestrates the order, inventory and payment bounded contexts. Solid arrows are the happy path; dashed arrows show the compensation path when payment fails.

```mermaid
flowchart TD
    Start([Place order]) --> OS[Order Service]
    OS -->|OrderPlaced| SAGA[Saga Orchestrator]
    SAGA -->|ReserveInventory| INV[Inventory Service]
    INV -->|InventoryReserved| SAGA
    SAGA -->|ChargePayment| PAY[Payment Service]
    PAY -->|PaymentCharged| SAGA
    SAGA -->|ConfirmOrder| OS
    OS -->|OrderConfirmed| SAGA
    SAGA -->|SNS / EventBridge| OUT[Notification & Analytics]
    SAGA --> End([Done])

    PAY -.->|PaymentFailed| SAGA
    SAGA -.->|ReleaseInventory| INV
    SAGA -.->|CancelOrder| OS
    OS -->|OrderCancelled| SAGA
```

## Repositories in this monorepo

| Directory | Responsibility |
|-----------|----------------|
| [`edd-infrastructure`](edd-infrastructure) | Docker, LocalStack provisioning, databases, scripts and operational docs |
| [`edd-shared`](edd-shared) | Shared kernel: aggregate ids, `EventEnvelope`, `SagaCommand`, `SchemaRegistry`, outbox/idempotency contracts, domain exceptions, transactions |
| [`edd-order-service`](edd-order-service) | `Order` aggregate, `OrderPlaced` / `OrderConfirmed` / `OrderCancelled` |
| [`edd-inventory-service`](edd-inventory-service) | `Reservation` aggregate, reserve / release |
| [`edd-payment-service`](edd-payment-service) | `Payment` aggregate, charge / fail |
| [`edd-saga-orchestrator`](edd-saga-orchestrator) | Durable saga state machine, compensation, command outbox |
| [`edd-notification-service`](edd-notification-service) | SNS fan-out consumer |
| [`edd-analytics-service`](edd-analytics-service) | EventBridge rule consumer |

## Quick start

No PHP or AWS is required on the host. Everything runs inside Docker.

```bash
cd edd-infrastructure
make up
make init
make health
make test-happy
make test-fail
make phpstan
make lint
```

- `make up` starts the stack (PostgreSQL, LocalStack, PHP worker container).
- `make init` provisions SQS, SNS, EventBridge and their rules in LocalStack.
- `make health` checks PostgreSQL and LocalStack readiness.
- `make test-happy` runs the full success path.
- `make test-fail` runs the payment-failure compensation path.
- `make phpstan` runs PHPStan level 10 on every service.
- `make lint` runs PHP-CS-Fixer in dry-run mode.
- `make cs-fix` applies fixer changes.

See the full operational guide in [`edd-infrastructure/README.md`](edd-infrastructure/README.md).

## How the system works

1. **Placing an order** (`app:place-order`) creates an `Order` aggregate and appends the `OrderPlaced` event to the transactional outbox in the same PostgreSQL transaction.
2. The `Outbox Relay` polls the `outbox` table and publishes unprocessed events to SQS.
3. The **Saga Orchestrator** consumes `OrderPlaced`, persists saga state and emits the next command (`ReserveInventory`, `ChargePayment`, etc.) through its own outbox.
4. Each service consumes its command, updates its aggregate and publishes a reply or domain event via the outbox.
5. On success the saga emits `ConfirmOrder`. On payment failure it emits `ReleaseInventory` and `CancelOrder` to compensate.
6. **Notification** and **Analytics** services consume the final `OrderConfirmed` / `OrderCancelled` events from SNS and EventBridge.
7. All consumers are idempotent and all services have DLQs for poison messages.

## How to test and verify

### End-to-end happy path

```bash
cd edd-infrastructure
make test-happy
```

Expected: order placed, inventory reserved, payment charged, order confirmed, notification and analytics processed, all DLQs empty.

### End-to-end failure / compensation path

```bash
make test-fail
```

Expected: order placed, inventory reserved, payment fails, inventory released, order cancelled, saga compensated.

### Static analysis and lint

```bash
make phpstan
make lint
```

PHPStan is configured at level 10 for every service. PHP-CS-Fixer enforces PSR-12, `declare(strict_types=1)` and ordered imports.

## CI

The GitHub Actions pipeline (`.github/workflows/ci.yml`) builds the stack and runs:

1. `make up`
2. `make init`
3. `composer install` for all services
4. `make lint`
5. `make phpstan`
6. `make test-happy`
7. `make test-fail`

## Tech stack

- PHP `>=8.4`
- Symfony `7.2.*`
- Doctrine ORM `^3.6` + DBAL `^4.2` on PostgreSQL 15
- LocalStack `3.7` for SQS, SNS and EventBridge
- AsyncAws PHP clients
- `ramsey/uuid`
- PHPUnit, PHPStan 2.2 level 10, PHP-CS-Fixer 3.x

## License

Proprietary — demo and interview portfolio.
