param(
    [Parameter(Position = 0)]
    [ValidateSet('up', 'down', 'init', 'logs', 'ps', 'test-queues')]
    [string]$Command = 'up'
)

$compose = Join-Path $PSScriptRoot 'docker-compose.yml'

switch ($Command) {
    'up' {
        docker-compose -f $compose up -d
    }
    'down' {
        docker-compose -f $compose down -v
    }
    'init' {
        docker exec edd-localstack /etc/localstack/init/ready.d/init-aws.sh
    }
    'logs' {
        docker-compose -f $compose logs -f
    }
    'ps' {
        docker-compose -f $compose ps
    }
    'test-queues' {
        awslocal sqs list-queues
    }
}
