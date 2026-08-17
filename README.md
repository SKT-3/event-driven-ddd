# Event-Driven DDD on LocalStack

![CI](https://github.com/SKT-3/event-driven-ddd/actions/workflows/ci.yml/badge.svg)

A reproducible, Docker-based portfolio project demonstrating **event-driven architecture**, **Domain-Driven Design**, and **durable Saga orchestration** using PHP 8.4, Symfony 7.2, PostgreSQL and LocalStack.

## What it demonstrates

- DDD aggregates and domain events
- Asynchronous messaging with SQS, SNS and EventBridge
- Transactional outbox for reliable publishing
- Durable Saga orchestration with compensation
- Idempotent consumers
- DLQ / dead-letter queue handling
- Correlation ID propagation
- PHPStan level 5 on every service

## Repositories in this monorepo

| Directory | Responsibility |
|-----------|----------------|
| [`edd-infrastructure`](edd-infrastructure) | Docker, LocalStack provisioning, databases, scripts and operational docs |
| [`edd-shared`](edd-shared) | Shared kernel: aggregates ids, `EventEnvelope`, `SagaCommand`, schema registry, outbox/idempotency contracts, domain exceptions |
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
make test-happy
make test-fail
make phpstan
```

See the full architecture, testing and development guide in [`edd-infrastructure/README.md`](edd-infrastructure/README.md).

## CI

The GitHub Actions pipeline (`.github/workflows/ci.yml`) builds the stack and runs:

- `phpstan` on `edd-shared` and every service
- `happy.sh` end-to-end success path
- `fail.sh` compensation path

## Tech stack

- PHP `>=8.4`
- Symfony `7.2.*`
- Doctrine DBAL 4 + PostgreSQL 15
- LocalStack `3.7`
- AsyncAws (SQS, SNS, EventBridge)
- `ramsey/uuid`
- PHPUnit / PHPStan

## License

Proprietary — demo and interview portfolio.
