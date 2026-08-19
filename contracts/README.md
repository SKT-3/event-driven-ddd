# Event & Command Contracts

The JSON on the bus is the **only contract** between services. No PHP classes are shared
across bounded contexts — a consumer could be written in any language.

## Rules

1. **Producers validate before publish.** Every outbox relay validates the payload against
   its local schema registry before sending to SQS/SNS/EventBridge.
2. **Consumers validate on receipt.** Every consumer validates the inbound payload and maps
   it to a local DTO (anti-corruption layer). Consumers never import a producer's classes.
3. **Versioned schemas.** Every event/command carries a `version`. Breaking changes require
   a new version; consumers ignore versions they do not understand.
4. **Stable message ids.** The envelope `messageId` is the idempotency key. Consumers keep a
   `processed_messages` registry and skip duplicates (at-least-once delivery).
5. **Correlation ids everywhere.** `correlationId` is propagated through every hop so a
   business transaction can be traced across all services.

## Layout

| File | Purpose |
|------|---------|
| `envelope.json` | The `EventEnvelope` wrapper — the only shared wire structure |
| `saga-command.json` | Wire format of saga orchestrator commands |
| `events/*.v1.json` | Payload schema per domain event (producer/consumer noted via `x-producer` / `x-consumers`) |
| `commands/*.v1.json` | Payload schema per saga command |

## Flow ownership

| Contract | Producer | Consumers |
|----------|----------|-----------|
| OrderPlaced | order-service | saga-orchestrator, notification, analytics |
| InventoryReserved / InventoryReservationFailed / InventoryReleased | inventory-service | saga-orchestrator |
| PaymentCharged / PaymentFailed | payment-service | saga-orchestrator |
| OrderConfirmed / OrderCancelled | order-service | saga-orchestrator, notification, analytics |
| ReserveInventory / ReleaseInventory | saga-orchestrator | inventory-service |
| ChargePayment | saga-orchestrator | payment-service |
| ConfirmOrder / CancelOrder | saga-orchestrator | order-service |
