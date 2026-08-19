<?php

declare(strict_types=1);

/**
 * End-to-end test runner. Runs inside the edd-php container.
 *
 * Drives the full saga (happy path + compensation path) through the real
 * SQS/SNS/EventBridge infrastructure and asserts the resulting state
 * directly in each service's own database. Also verifies consumer
 * idempotency and that every DLQ stays empty.
 */

const PG_HOST = 'postgres';
const PG_USER = 'edd';
const PG_PASS = 'edd';

$failures = 0;
$assertions = 0;

function check(bool $condition, string $description): void
{
    global $failures, $assertions;
    $assertions++;
    if ($condition) {
        echo "  PASS  $description\n";
    } else {
        $failures++;
        echo "  FAIL  $description\n";
    }
}

function db(string $database): PDO
{
    return new PDO(
        sprintf('pgsql:host=%s;dbname=%s', PG_HOST, $database),
        PG_USER,
        PG_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * @return array<string, mixed>|null
 */
function fetchRow(string $database, string $sql, array $params = []): ?array
{
    $stmt = db($database)->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row === false ? null : $row;
}

function scalar(string $database, string $sql, array $params = []): mixed
{
    $stmt = db($database)->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
}

function run(string $service, string $database, string $command): string
{
    $cmd = sprintf(
        'DATABASE_URL=pgsql://edd:edd@postgres:5432/%s php /workspace/%s/bin/console %s 2>&1',
        $database,
        $service,
        $command
    );
    $output = shell_exec($cmd);
    if ($output === null || $output === false) {
        throw new RuntimeException("Command produced no output: $cmd");
    }

    return $output;
}

function driveSagaStep(): void
{
    run('edd-saga-orchestrator', 'saga_orchestrator', 'app:consume --limit=1');
    run('edd-saga-orchestrator', 'saga_orchestrator', 'app:relay-commands');
}

function drain(string $service, string $database, string $commandName): void
{
    for ($i = 0; $i < 10; $i++) {
        $output = run($service, $database, "$commandName --limit=5");
        if (preg_match('/Processed 0 /', $output) === 1) {
            return;
        }
    }
}

function dlqDepths(): array
{
    $output = run('edd-saga-orchestrator', 'saga_orchestrator', 'app:monitor-dlqs');
    $depths = [];
    foreach (explode("\n", $output) as $line) {
        if (preg_match('/^([a-z-]+-dlq): (\d+)$/', trim($line), $m)) {
            $depths[$m[1]] = (int) $m[2];
        }
    }

    return $depths;
}

echo "==============================================\n";
echo " SETUP: drain fan-out queues from earlier runs\n";
echo "==============================================\n";
drain('edd-notification-service', 'notification_service', 'app:consume-notifications');
drain('edd-analytics-service', 'analytics_service', 'app:consume-analytics');
echo "  queues drained\n";

echo "\n==============================================\n";
echo " SCENARIO 1: happy path (order confirmed)\n";
echo "==============================================\n";

$correlation = 'E2E-HAPPY-' . bin2hex(random_bytes(4));
$placed = run('edd-order-service', 'order_service', "app:place-order customer1 PROD1 1 99.00 $correlation");
if (!preg_match('/Order placed: ([0-9a-f-]{36})/', $placed, $m)) {
    echo "FATAL: could not place order:\n$placed\n";
    exit(1);
}
$orderId = $m[1];
echo "  order: $orderId  correlation: $correlation\n";

run('edd-order-service', 'order_service', 'app:relay-outbox');
driveSagaStep();                                                                    // OrderPlaced -> ReserveInventory
run('edd-inventory-service', 'inventory_service', 'app:consume-commands --limit=1');
run('edd-inventory-service', 'inventory_service', 'app:relay-outbox');
driveSagaStep();                                                                    // InventoryReserved -> ChargePayment
run('edd-payment-service', 'payment_service', 'app:consume-commands --limit=1');
run('edd-payment-service', 'payment_service', 'app:relay-outbox');
driveSagaStep();                                                                    // PaymentCharged -> ConfirmOrder
run('edd-order-service', 'order_service', 'app:consume-commands --limit=1');
run('edd-order-service', 'order_service', 'app:relay-outbox');
driveSagaStep();                                                                    // OrderConfirmed -> saga terminal
drain('edd-notification-service', 'notification_service', 'app:consume-notifications');
drain('edd-analytics-service', 'analytics_service', 'app:consume-analytics');

check(
    scalar('order_service', 'SELECT status FROM orders WHERE id = ?', [$orderId]) === 'confirmed',
    'order status is confirmed in order_service DB'
);
$reservation = fetchRow('inventory_service', 'SELECT status, quantity FROM reservations WHERE order_id = ?', [$orderId]);
check($reservation !== null && $reservation['status'] === 'reserved', 'reservation is reserved in inventory_service DB');
$payment = fetchRow('payment_service', 'SELECT status, amount FROM payments WHERE order_id = ?', [$orderId]);
check($payment !== null && $payment['status'] === 'charged', 'payment is charged in payment_service DB');
check($payment !== null && abs((float) $payment['amount'] - 99.0) < 0.001, 'payment amount matches order amount');
check(
    scalar('saga_orchestrator', 'SELECT status FROM saga WHERE aggregate_id = ?', [$orderId]) === 'confirmed',
    'saga status is confirmed in saga_orchestrator DB'
);
check(
    (int) scalar('notification_service', "SELECT COUNT(*) FROM notifications WHERE content->>'correlationId' = ?", [$correlation]) >= 1,
    'notification persisted with the propagated correlation id'
);
check(
    (int) scalar('analytics_service', "SELECT COUNT(*) FROM analytics_events WHERE payload->>'correlationId' = ?", [$correlation]) >= 1,
    'analytics event persisted with the propagated correlation id'
);
check(
    (int) scalar('order_service', 'SELECT COUNT(*) FROM outbox WHERE processed = false') === 0,
    'order outbox fully relayed (no unprocessed rows)'
);

echo "\n==============================================\n";
echo " SCENARIO 2: payment failure -> compensation\n";
echo "==============================================\n";

$correlation2 = 'E2E-FAIL-' . bin2hex(random_bytes(4));
$placed2 = run('edd-order-service', 'order_service', "app:place-order customer1 PROD1 1 1000.00 $correlation2");
if (!preg_match('/Order placed: ([0-9a-f-]{36})/', $placed2, $m2)) {
    echo "FATAL: could not place order:\n$placed2\n";
    exit(1);
}
$orderId2 = $m2[1];
echo "  order: $orderId2  correlation: $correlation2\n";

run('edd-order-service', 'order_service', 'app:relay-outbox');
driveSagaStep();                                                                    // OrderPlaced -> ReserveInventory
run('edd-inventory-service', 'inventory_service', 'app:consume-commands --limit=1');
run('edd-inventory-service', 'inventory_service', 'app:relay-outbox');
driveSagaStep();                                                                    // InventoryReserved -> ChargePayment
run('edd-payment-service', 'payment_service', 'app:consume-commands --limit=1');
run('edd-payment-service', 'payment_service', 'app:relay-outbox');
driveSagaStep();                                                                    // PaymentFailed -> ReleaseInventory
run('edd-inventory-service', 'inventory_service', 'app:consume-commands --limit=1');
run('edd-inventory-service', 'inventory_service', 'app:relay-outbox');
driveSagaStep();                                                                    // InventoryReleased -> CancelOrder
run('edd-order-service', 'order_service', 'app:consume-commands --limit=1');
run('edd-order-service', 'order_service', 'app:relay-outbox');
driveSagaStep();                                                                    // OrderCancelled -> saga terminal
drain('edd-notification-service', 'notification_service', 'app:consume-notifications');
drain('edd-analytics-service', 'analytics_service', 'app:consume-analytics');

check(
    scalar('order_service', 'SELECT status FROM orders WHERE id = ?', [$orderId2]) === 'cancelled',
    'order status is cancelled in order_service DB'
);
check(
    scalar('inventory_service', 'SELECT status FROM reservations WHERE order_id = ?', [$orderId2]) === 'released',
    'reservation released (compensation) in inventory_service DB'
);
check(
    scalar('payment_service', 'SELECT status FROM payments WHERE order_id = ?', [$orderId2]) === 'failed',
    'payment recorded as failed in payment_service DB'
);
check(
    scalar('saga_orchestrator', 'SELECT status FROM saga WHERE aggregate_id = ?', [$orderId2]) === 'compensated',
    'saga status is compensated in saga_orchestrator DB'
);

echo "\n==============================================\n";
echo " SCENARIO 3: idempotency (duplicate delivery)\n";
echo "==============================================\n";

$ordersBefore = (int) scalar('order_service', 'SELECT COUNT(*) FROM orders');
$reservationsBefore = (int) scalar('inventory_service', 'SELECT COUNT(*) FROM reservations');
$paymentsBefore = (int) scalar('payment_service', 'SELECT COUNT(*) FROM payments');

// All queues are drained; re-running every consumer must be a no-op.
run('edd-order-service', 'order_service', 'app:consume-commands --limit=1');
run('edd-inventory-service', 'inventory_service', 'app:consume-commands --limit=1');
run('edd-payment-service', 'payment_service', 'app:consume-commands --limit=1');
run('edd-saga-orchestrator', 'saga_orchestrator', 'app:consume --limit=1');
run('edd-notification-service', 'notification_service', 'app:consume-notifications --limit=1');
run('edd-analytics-service', 'analytics_service', 'app:consume-analytics --limit=1');

check((int) scalar('order_service', 'SELECT COUNT(*) FROM orders') === $ordersBefore, 'replaying consumers created no duplicate orders');
check((int) scalar('inventory_service', 'SELECT COUNT(*) FROM reservations') === $reservationsBefore, 'replaying consumers created no duplicate reservations');
check((int) scalar('payment_service', 'SELECT COUNT(*) FROM payments') === $paymentsBefore, 'replaying consumers created no duplicate payments');

echo "\n==============================================\n";
echo " SCENARIO 4: DLQ depths\n";
echo "==============================================\n";

foreach (dlqDepths() as $queue => $depth) {
    check($depth === 0, "$queue is empty");
}

echo "\n----------------------------------------------\n";
echo sprintf("%d assertion(s), %d failure(s)\n", $assertions, $failures);
exit($failures === 0 ? 0 : 1);
