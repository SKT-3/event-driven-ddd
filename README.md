# Event-Driven DDD on LocalStack

![CI](https://github.com/SKT-3/event-driven-ddd/actions/workflows/ci.yml/badge.svg)

A reproducible, Docker-based portfolio project demonstrating **event-driven architecture**, **Domain-Driven Design**, **durable Saga orchestration** and **clean PHP** using PHP 8.4, Symfony 7.2, PostgreSQL 15 and LocalStack.

## What it demonstrates

- **Independent bounded contexts** — each service owns its value objects, schema registry, outbox, idempotency store and database; the only shared code is the messaging envelope contract
- DDD aggregates, domain events and anti-corruption layers in every consumer
- Asynchronous messaging with SQS, SNS and EventBridge
- Transactional outbox for reliable dual-write handling
- Durable Saga orchestration with compensating actions
- Idempotent consumers with correlation ID propagation
- Database per service (six PostgreSQL databases)
- Documented wire contracts as JSON Schema ([`contracts/`](contracts))
- Observability: saga state board, DLQ monitoring and a [runbook](edd-infrastructure/RUNBOOK.md)
- Asserting end-to-end tests (happy, compensation, idempotency, DLQ depth)
- PHPStan level 10 on every service, PHP-CS-Fixer linting in CI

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
| [`contracts`](contracts) | JSON Schemas for every event and command — the only contract between services |
| [`edd-infrastructure`](edd-infrastructure) | Docker, LocalStack provisioning, databases, e2e tests, runbook |
| [`edd-shared`](edd-shared) | Messaging contract only: `EventEnvelope`, `MessageId`, `CorrelationId`, `DomainEventInterface`, `Json`, generic transaction infra |
| [`edd-order-service`](edd-order-service) | `Order` aggregate + its own VOs (`OrderId`, `CustomerId`, `ProductId`, `Quantity`, `Amount`), outbox, schema registry (DB: `order_service`) |
| [`edd-inventory-service`](edd-inventory-service) | `Reservation` aggregate + its own `ProductId`/`Quantity`, reserve / release (DB: `inventory_service`) |
| [`edd-payment-service`](edd-payment-service) | `Payment` aggregate + its own `Amount`, charge / fail (DB: `payment_service`) |
| [`edd-saga-orchestrator`](edd-saga-orchestrator) | Owns `SagaState`, `SagaCommand`, `SagaCommandFactory`; durable state machine and compensation (DB: `saga_orchestrator`) |
| [`edd-notification-service`](edd-notification-service) | SNS fan-out consumer with local ACL DTO (DB: `notification_service`) |
| [`edd-analytics-service`](edd-analytics-service) | EventBridge rule consumer with local ACL DTO (DB: `analytics_service`) |

Every service is structured so it could be split into its own repository tomorrow: no service imports another service's classes. The integration contract is the event schema on the bus, not shared PHP code.

## Quick start

No PHP or AWS is required on the host. Everything runs inside Docker.

```bash
cd edd-infrastructure
make up
make init
make health
make test-e2e
make phpstan
make lint
```

- `make up` starts the stack (PostgreSQL, LocalStack, PHP worker container).
- `make init` provisions SQS, SNS, EventBridge and their rules in LocalStack.
- `make health` checks PostgreSQL and LocalStack readiness.
- `make test-e2e` runs the asserting end-to-end suite (happy path, compensation, idempotency, DLQ depth).
- `make test-happy` / `make test-fail` drive the flows step by step with visible output.
- `make saga-board` shows recent sagas and flags stuck ones.
- `make monitor-dlqs` alarms when any DLQ depth > 0.
- `make phpstan` runs PHPStan level 10 on every service.
- `make lint` runs PHP-CS-Fixer in dry-run mode; `make cs-fix` applies changes.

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

### End-to-end suite

```bash
cd edd-infrastructure
make test-e2e
```

The runner (`edd-infrastructure/tests/e2e.php`) drives the real SQS/SNS/EventBridge flow and asserts directly in each service's database:

1. **Happy path** — order confirmed, reservation reserved, payment charged, saga `confirmed`, notification + analytics persisted with the propagated correlation id, outbox fully relayed.
2. **Compensation path** — payment fails at amount ≥ 1000, reservation released, order cancelled, saga `compensated`.
3. **Idempotency** — replaying every consumer creates zero duplicate rows.
4. **DLQ depth** — all five DLQs empty.

Exit code is non-zero if any assertion fails.

### Observability

```bash
make saga-board      # saga instances + stuck detection
make monitor-dlqs    # alarm if any DLQ depth > 0
```

See [`edd-infrastructure/RUNBOOK.md`](edd-infrastructure/RUNBOOK.md) for DLQ triage steps and the weekly review process.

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
6. `make test-e2e`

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
