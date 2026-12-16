# Avustus integration

Integration between the grant application service, Avustus2 and ATV. A port of
the Java application `avustus-integration-rest` to Symfony. So far it contains
only the local environment and a health check; no features have been ported.

Symfony 8.2, PHP 8.5, FrankenPHP, MySQL 8 and Redis.

## Local development

Requires Docker and [Stonehenge](https://github.com/druidfi/stonehenge).

```bash
make setup
```

The application is at https://avustus-integration.docker.so. Run `make` to list
all commands; the most common ones:

| Command | |
|---|---|
| `make up` / `make down` | Start / stop |
| `make check` | PHPCS (PSR-12), PHPStan (level max) and PHPUnit |
| `make phpcbf` | Fix coding standard violations |
| `make console ARGS="..."` | Symfony console |
| `make composer ARGS="..."` | Composer |

## Configuration

Environment variables; `compose.yaml` sets them locally. `.env` is only read by
Docker Compose, not by Symfony.

| Variable | |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DRUPAL_DB_PASS` | MySQL. The same names as in the Java application, except `DB_PORT` (default 3306), which was part of `DB_HOST` |
| `REDIS_URL` | Redis. Not used yet |

## Health check

`GET /health` returns 200 if the database answers and 503 if not. It doesn't
check Redis yet; add that together with the queue.

The Java application accepted messages while its database was down. If `/health`
becomes OpenShift's readiness probe, a database outage stops all traffic.

## Notes for the port

- **Queue:** Redis replaces ActiveMQ, as the Java applications that use it are
  retired. Find out who reads the `auditlogs` and `incoming-update-datalake`
  queues before ActiveMQ is removed.
- **Order:** messages must be processed one by one, in order. That means one
  worker, and a retry must not let later messages overtake a failed one.
- **Durability:** Redis needs append-only persistence and `noeviction` in
  production too. If Redis is down, refuse the message; the Java application
  kept it in memory.
- **Failed messages:** the `DLQ` and `failed-*` queues and their daily check
  need equivalents.
- **Credentials:** the Java application copied all request headers into the
  message, including `Authorization`. Don't repeat that.
- **Existing database:** the Flyway migration `V1.0.0` starts with `DROP TABLE`.
  Don't copy it into a Doctrine migration.
- **Database timeouts:** PHP waits up to 24 hours for an answer from MySQL
  (`mysqlnd.net_read_timeout`). Only `/health` limits it so far; set a limit for
  the ported endpoints too.
- **Symfony upgrades:** 8.2 is supported until July 2027. Upgrade to each new
  minor version, about every six months, until the 8.4 LTS.
