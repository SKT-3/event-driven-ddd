#!/bin/bash
set -e

REGION="us-east-1"
ACCOUNT="000000000000"

sqs_arn() {
  echo "arn:aws:sqs:$REGION:$ACCOUNT:$1"
}

sqs_url() {
  echo "http://sqs.$REGION.localhost.localstack.cloud:4566/$ACCOUNT/$1"
}

create_queue() {
  local qname=$1
  awslocal sqs create-queue --queue-name "$qname" --region "$REGION"
}

create_queue_with_dlq() {
  name=$1
  dlq=$2
  create_queue "$dlq"
  dlq_arn=$(sqs_arn "$dlq")
  create_queue "$name"
  queue_url=$(sqs_url "$name")
  awslocal sqs set-queue-attributes \
    --queue-url "$queue_url" \
    --attributes "{\"RedrivePolicy\":\"{\\\"deadLetterTargetArn\\\":\\\"$dlq_arn\\\",\\\"maxReceiveCount\\\":3}\"}" \
    --region "$REGION"
}

echo "=== Creating SQS queues ==="
create_queue_with_dlq "order-service-commands"        "order-service-dlq"
create_queue_with_dlq "inventory-service-commands"    "inventory-service-dlq"
create_queue        "inventory-service-replies"
create_queue_with_dlq "payment-service-commands"      "payment-service-dlq"
create_queue        "payment-service-replies"
create_queue        "saga-orchestrator-commands"
create_queue        "saga-orchestrator-replies"
create_queue_with_dlq "notification-service-messages" "notification-service-dlq"
create_queue_with_dlq "analytics-service-messages"    "analytics-service-dlq"

echo "=== Creating SNS topic ==="
awslocal sns create-topic --name order-events --region "$REGION"
topic_arn="arn:aws:sns:$REGION:$ACCOUNT:order-events"

echo "=== Subscribing SQS queues to SNS order-events ==="
awslocal sns subscribe \
  --topic-arn "$topic_arn" \
  --protocol sqs \
  --notification-endpoint "arn:aws:sqs:$REGION:$ACCOUNT:notification-service-messages" \
  --region "$REGION"

echo "=== Creating EventBridge rule for analytics ==="
awslocal events create-event-bus --name order-bus --region "$REGION" || true
awslocal events put-rule \
  --name order-created-rule \
  --event-bus-name order-bus \
  --event-pattern '{"source":["order-service"],"detail-type":["OrderCreated"]}' \
  --region "$REGION"
awslocal events put-targets \
  --rule order-created-rule \
  --event-bus-name order-bus \
  --targets "Id=1,Arn=arn:aws:sqs:$REGION:$ACCOUNT:analytics-service-messages" \
  --region "$REGION"

echo "=== LocalStack resources ready ==="
