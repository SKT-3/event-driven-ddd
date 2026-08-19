.PHONY: up down init logs ps health test-queues test-happy test-fail test-e2e phpstan lint cs-fix saga-board monitor-dlqs

up:
	docker compose up -d

down:
	docker compose down -v

init:
	docker exec edd-localstack sh /etc/localstack/init/ready.d/init-aws.sh

logs:
	docker compose logs -f

ps:
	docker compose ps

health:
	@docker exec edd-postgres pg_isready -U edd >/dev/null 2>&1 && echo "postgres: ok" || echo "postgres: not ready"
	@curl -fs http://127.0.0.1:4566/_localstack/health >/dev/null 2>&1 && echo "localstack: ok" || echo "localstack: not ready"

test-queues:
	docker exec edd-localstack awslocal sqs list-queues

test-happy:
	docker exec edd-php sh /workspace/edd-infrastructure/happy.sh

test-fail:
	docker exec edd-php sh /workspace/edd-infrastructure/fail.sh

test-e2e:
	docker exec edd-php php /workspace/edd-infrastructure/tests/e2e.php

saga-board:
	docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator edd-php php /workspace/edd-saga-orchestrator/bin/console app:saga-board

monitor-dlqs:
	docker exec -e DATABASE_URL=pgsql://edd:edd@postgres:5432/saga_orchestrator edd-php php /workspace/edd-saga-orchestrator/bin/console app:monitor-dlqs

phpstan:
	docker exec edd-php /workspace/edd-order-service/vendor/bin/phpstan analyse \
		-c /workspace/edd-shared/phpstan.neon --no-progress
	docker exec edd-php /workspace/edd-order-service/vendor/bin/phpstan analyse \
		-c /workspace/edd-order-service/phpstan.neon --no-progress
	docker exec edd-php sh -c 'cd /workspace/edd-inventory-service && /workspace/edd-order-service/vendor/bin/phpstan analyse -c phpstan.neon --no-progress'
	docker exec edd-php sh -c 'cd /workspace/edd-payment-service && /workspace/edd-order-service/vendor/bin/phpstan analyse -c phpstan.neon --no-progress'
	docker exec edd-php sh -c 'cd /workspace/edd-saga-orchestrator && /workspace/edd-order-service/vendor/bin/phpstan analyse -c phpstan.neon --no-progress'
	docker exec edd-php sh -c 'cd /workspace/edd-notification-service && /workspace/edd-order-service/vendor/bin/phpstan analyse -c phpstan.neon --no-progress'
	docker exec edd-php sh -c 'cd /workspace/edd-analytics-service && /workspace/edd-order-service/vendor/bin/phpstan analyse -c phpstan.neon --no-progress'

lint:
	docker exec edd-php /workspace/edd-order-service/vendor/bin/php-cs-fixer fix --dry-run --diff --config=/workspace/.php-cs-fixer.php

cs-fix:
	docker exec edd-php /workspace/edd-order-service/vendor/bin/php-cs-fixer fix --config=/workspace/.php-cs-fixer.php
