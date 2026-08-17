#!/bin/sh
set -e

export DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service
echo "=== place order (will fail payment) ==="
php /workspace/edd-order-service/bin/console app:place-order customer1 PROD1 1 1000.00 CORR2
php /workspace/edd-order-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: OrderPlaced ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1
php /workspace/edd-saga-orchestrator/bin/console app:relay-commands

export DATABASE_URL=pgsql://edd:edd@postgres:5432/inventory_service
echo "=== inventory reserve ==="
php /workspace/edd-inventory-service/bin/console app:consume-commands --limit=1
php /workspace/edd-inventory-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: InventoryReserved ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1
php /workspace/edd-saga-orchestrator/bin/console app:relay-commands

export DATABASE_URL=pgsql://edd:edd@postgres:5432/payment_service
echo "=== payment charge (fail) ==="
php /workspace/edd-payment-service/bin/console app:consume-commands --limit=1
php /workspace/edd-payment-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: PaymentFailed ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1
php /workspace/edd-saga-orchestrator/bin/console app:relay-commands

export DATABASE_URL=pgsql://edd:edd@postgres:5432/inventory_service
echo "=== inventory release ==="
php /workspace/edd-inventory-service/bin/console app:consume-commands --limit=1
php /workspace/edd-inventory-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: InventoryReleased ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1
php /workspace/edd-saga-orchestrator/bin/console app:relay-commands

export DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service
echo "=== order cancel ==="
php /workspace/edd-order-service/bin/console app:consume-commands --limit=1
php /workspace/edd-order-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: OrderCancelled ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1

echo "=== FAILURE/COMPENSATION PATH DONE ==="
