#!/bin/sh
set -e

export DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service
echo "=== place order ==="
php /workspace/edd-order-service/bin/console app:place-order customer1 PROD1 1 99.00 CORR1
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
echo "=== payment charge ==="
php /workspace/edd-payment-service/bin/console app:consume-commands --limit=1
php /workspace/edd-payment-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: PaymentCharged ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1
php /workspace/edd-saga-orchestrator/bin/console app:relay-commands

export DATABASE_URL=pgsql://edd:edd@postgres:5432/order_service
echo "=== order confirm ==="
php /workspace/edd-order-service/bin/console app:consume-commands --limit=1
php /workspace/edd-order-service/bin/console app:relay-outbox

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== saga: OrderConfirmed ==="
php /workspace/edd-saga-orchestrator/bin/console app:consume --limit=1

export DATABASE_URL=pgsql://edd:edd@postgres:5432/notification_service
echo "=== notification ==="
php /workspace/edd-notification-service/bin/console app:consume-notifications --limit=1

export DATABASE_URL=pgsql://edd:edd@postgres:5432/analytics_service
echo "=== analytics ==="
php /workspace/edd-analytics-service/bin/console app:consume-analytics --limit=1

export DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator
echo "=== dlq monitor ==="
set +e
php /workspace/edd-saga-orchestrator/bin/console app:monitor-dlqs
set -e

echo "=== HAPPY PATH DONE ==="
