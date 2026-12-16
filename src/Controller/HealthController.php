<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Health check for Docker and OpenShift probes: 200 if the database answers,
 * 503 if not. Public, so it reveals nothing else.
 */
#[AsController]
final readonly class HealthController
{
    /** How long to wait for an answer from the database, in seconds. */
    private const string READ_TIMEOUT = '2';

    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        // The connect timeout (doctrine.yaml) doesn't cover a database that
        // accepts the connection but doesn't answer; PHP would wait 24 hours.
        ini_set('mysqlnd.net_read_timeout', self::READ_TIMEOUT);

        try {
            $this->connection->fetchOne('SELECT 1');
        } catch (\Throwable $e) {
            $this->logger->error('Health check: the database is not available: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return new JsonResponse(['status' => 'database not available'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
