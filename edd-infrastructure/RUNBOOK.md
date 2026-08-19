# Operations Runbook

## DLQ monitoring

**Alarm condition:** any dead-letter queue depth > 0.

Check with:

```bash
make monitor-dlqs
```

The command exits non-zero when any DLQ has messages — wire it to a scheduler/alerting
system in production (CloudWatch alarm on `ApproximateNumberOfMessages > 0`).

### Triage steps

1. **Inspect the message.** Receive (do not delete) from the DLQ and read the envelope:
   `messageId`, `correlationId`, `eventType`, `version`, `payload`.
2. **Trace the correlation id.** Use the `correlationId` to find every hop of the business
   transaction across services (saga state, outbox rows, processed_messages registries).
3. **Identify the failure class:**
   - *Poison message* (bad payload / schema mismatch): fix producer or add version handling,
     then discard or transform-and-redrive.
   - *Transient failure* (DB down, timeout): redrive to the source queue; idempotency
     guarantees the retry is safe.
   - *Bug in consumer*: fix, deploy, then redrive.
4. **Redrive or discard.** Never delete silently — record the decision.
5. **Check the saga.** If the message belonged to a saga, run `make saga-board` and verify
   the saga is not stuck. A stuck saga (non-terminal state, no update for 5+ minutes) needs
   its next command replayed or manual compensation.

### Weekly review

Review all DLQ activity weekly even when alarms did not fire:
- Confirm every DLQ is empty.
- Review discarded messages and their reasons.
- Look for repeated failure patterns (same eventType/consumer) that indicate systemic bugs.

## Saga monitoring

```bash
make saga-board
```

Lists recent sagas with status and flags non-terminal sagas without updates for 5+ minutes
as `STUCK?` (exit non-zero). For a stuck saga:

1. Find the saga row and its `correlationId` in `saga_orchestrator.saga`.
2. Check the saga outbox for unrelayed commands (`processed = false`) — run the relay.
3. Check the target service's queue and DLQ for the pending command.
4. If a reply was lost, re-run the consumers; idempotency prevents double effects.

## Eventual consistency

Order state is *pending* until the saga confirms it. Do not treat a pending order as failed:
consistency is eventual by design, and the saga board is the source of truth for in-flight
transactions.
