# Event-Driven DDD on LocalStack / Docker

This is a reproducible, Docker-based demonstration of event-driven architecture and Domain-Driven Design patterns using PHP 8.4, Symfony 7.2, Doctrine DBAL, PostgreSQL and LocalStack.

## What is being demonstrated

- **DDD aggregates and domain events** (`Order`, `Reservation`, `Payment`)
- **Asynchronous messaging** through AWS-style queues (SQS), fan-out (SNS) and routing (EventBridge)
- **Transactional outbox** for reliable event/command publishing
- **Durable Saga orchestration** with compensation on failure
- **Idempotent consumers** based on envelope `messageId`
- **DLQ / dead-letter queues** with `maxReceiveCount: 3` and a monitor command
- **Correlation ID propagation** across every command and event
- **Clean code / SOLID / strong OOP**: typed DTOs, domain exceptions, `phpstan` level 5 on every service

## Repositories

| Repo | Purpose |
|------|---------|
| `edd-infrastructure` | Docker, LocalStack provisioning, databases, shared operational scripts |
| `edd-shared` | Kernel: aggregates ids, `EventEnvelope`, `SagaCommand`, schema registry, outbox contracts, idempotency, domain exception base |
| `edd-order-service` | `Order` aggregate, `OrderPlaced`, `OrderConfirmed`, `OrderCancelled`, SNS outbox |
| `edd-inventory-service` | `Reservation` aggregate, reserve / release, SQS command consumer |
| `edd-payment-service` | `Payment` aggregate, charge / fail, SQS command consumer |
| `edd-saga-orchestrator` | Durable saga state machine, command outbox, compensation orchestration |
| `edd-notification-service` | SNS fan-out consumer, persisted notifications |
| `edd-analytics-service` | EventBridge rule consumer, persisted analytics events |

## Architecture overview

### Happy path

```
PlaceOrder -> OrderService outbox -> SNS/SQS
  -> Saga: OrderPlaced -> ReserveInventory (outbox)
  -> Inventory reserves -> InventoryReserved (outbox)
  -> Saga: InventoryReserved -> ChargePayment (outbox)
  -> Payment charges -> PaymentCharged (outbox)
  -> Saga: PaymentCharged -> ConfirmOrder (outbox)
  -> Order confirms -> OrderConfirmed (outbox)
  -> Saga: OrderConfirmed
  -> Notification (SNS fan-out) + Analytics (EventBridge rule)
```

### Compensation path

```
... ReserveInventory succeeds, ChargePayment fails
  -> Saga: PaymentFailed -> ReleaseInventory
  -> Inventory releases -> InventoryReleased
  -> Saga: InventoryReleased -> CancelOrder
  -> Order cancels -> OrderCancelled
```

Every command is written to the **transactional outbox** inside the same DB transaction as the aggregate state. A separate `app:relay-*` process publishes the outbox rows. If the publisher crashes the row stays `processed = false` and can be retried safely.

## Quick start

### Requirements

- Docker Desktop / Docker with Docker Compose
- No PHP installation on the host is required; PHP runs inside the `edd-php` container

### Start everything

```bash
make up
make init
```

This starts:
- `edd-postgres` (PostgreSQL 15)
- `edd-localstack` (SQS, SNS, EventBridge)
- `edd-php` (PHP 8.4 + Composer)

and creates the queues, SNS topic, EventBridge bus/rule and all databases.

### End-to-end tests

```bash
make test-happy    # full happy path
make test-fail     # payment-fail + compensation path
make phpstan       # PHPStan level 5 on all PHP services
```

### Check health

```bash
make health
make test-queues
```

### Stop and clean

```bash
make down
```

This removes the PostgreSQL volume and LocalStack data for a clean reset.

## Docker design

The infrastructure is deliberately **shared**: a single `edd-infrastructure` repo owns the Docker setup and all service repositories are mounted as volumes into the `edd-php` container. This is the best fit for a portfolio monorepo because it:

1. Removes the need for a per-service PHP Docker image.
2. Keeps LocalStack and PostgreSQL state in one place.
3. Lets the same `php` binary run any service by changing `DATABASE_URL`.
4. Mirrors real microservices while keeping local development friction low.

`edd-shared` is the shared **library**, not an image. It is consumed through Composer path repositories and contains the contracts that every service depends on: aggregates, envelopes, the schema registry, the idempotency store and the base `DomainException`.

## Domain model

### Aggregates

- `Order` (`PENDING -> CONFIRMED | CANCELLED`)
- `Reservation` (`reserved | released`)
- `Payment` (`charged | failed`)

Aggregates protect invariants, for example `Order::confirm()` throws an `InvalidStatusTransitionException` if the order is not `PENDING`, and `cancel()` is guarded against double-cancellation.

### DTOs / Commands

Strongly typed commands are passed through the SQS/SNS layers:

- `PlaceOrder`, `ConfirmOrder`, `CancelOrder`
- `ReserveInventory`, `ReleaseInventory`
- `ChargePayment`, `RefundPayment`
- `SagaCommand` (transport DTO used by the saga)
- `EventEnvelope` (transport DTO for all events)

### Exceptions

Every service throws typed domain exceptions extending `Edd\Shared\Exception\DomainException`:

- `OrderNotFoundException`
- `InvalidStatusTransitionException`
- `SagaNotFoundException`

Domain exceptions are rethrown by application handlers and rollback the transaction, preserving consistency.

## Idempotency

Consumers parse the `EventEnvelope` first and use its stable `messageId` (not the transport SQS id) as the idempotency key. This means the same logical event can be delivered twice with different SQS message ids and the second copy is still recognised as a duplicate and skipped.

Evidence table: `saga_orchestrator.processed_messages` (consumer + message_id + processed_at).

## Dead-letter queues

SQS queues created by `init-aws.sh` carry a `RedrivePolicy` with `maxReceiveCount: 3`. Any message that fails or is not acknowledged three times is moved to the matching DLQ. The `app:monitor-dlqs` command prints counts and returns a non-zero exit code when any DLQ is non-empty, making it easy to wire into a CI check.

## Testing philosophy

- **Static analysis**: `phpstan` level 5 is configured for `edd-shared` and every service.
- **End-to-end**: `happy.sh` and `fail.sh` exercise the complete orchestration including SNS, EventBridge, Saga, outbox, idempotency and DLQ.
- **Durability**: the saga test in `happy.sh` shows an `OrderPlaced` event being consumed, persisted as `started`, the command outbox appended, and the flow continuing even if the relay step is retried.

## Commands inside the container

All Symfony console commands are run through `docker exec edd-php` and the correct `DATABASE_URL`:

```bash
docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service edd-php \
  php /workspace/edd-order-service/bin/console app:place-order customer1 PROD1 1 99.00 CORR1
```

Other useful commands:

```bash
docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service edd-php \
  php /workspace/edd-order-service/bin/console app:relay-outbox

docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator edd-php \
  php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1

docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator edd-php \
  php /workspace/edd-saga-orchestrator/bin/console app:monitor-dlqs
```

## Ports

| Service | Port |
|---------|------|
| LocalStack | `4566` |
| PostgreSQL | `5432` |

## Development notes

- The `php` service waits for `postgres` and `localstack` to be healthy before starting.
- `happy.sh` and `fail.sh` are self-contained end-to-end scripts and are the final verification after any refactor.
- Common operational commands are exposed through `make` targets; see `Makefile` for the complete list.
