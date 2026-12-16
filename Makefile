COMPOSE ?= docker compose
# Arguments for `make composer` and `make console`, e.g. ARGS="require vendor/package".
ARGS ?=

.DEFAULT_GOAL := help

PHONY :=

PHONY += help
help: ## Show the available targets
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

# Local development

PHONY += env
env: ## Create .env, or add missing settings to it
	@grep -qs '^LOCAL_UID=' .env || printf 'LOCAL_UID=%s\n' "$$(id -u)" >> .env

PHONY += setup
setup: env build install up ## First-time setup: .env, image, dependencies, start

PHONY += build
build: ## Build the local image
	$(COMPOSE) build --pull

PHONY += install
install: ## Install the PHP dependencies
	$(COMPOSE) run --rm --no-deps --entrypoint composer app install

PHONY += up
up: ## Start everything and wait until it's healthy
	$(COMPOSE) up -d --wait

PHONY += down
down: ## Stop and remove the containers (keeps the data)
	$(COMPOSE) down

PHONY += composer
composer: ## Run Composer, e.g. make composer ARGS="require vendor/package"
	$(COMPOSE) exec app composer $(ARGS)

PHONY += console
console: ## Run a Symfony console command, e.g. make console ARGS="debug:router"
	$(COMPOSE) exec app php bin/console $(ARGS)

# Tests and code quality

PHONY += phpcs
phpcs: ## Check the coding standard (PSR-12)
	$(COMPOSE) exec app vendor/bin/phpcs

PHONY += phpcbf
phpcbf: ## Fix coding standard violations
	$(COMPOSE) exec app vendor/bin/phpcbf

PHONY += phpstan
phpstan: ## Static analysis (PHPStan, level max)
	$(COMPOSE) exec app vendor/bin/phpstan analyse --memory-limit=512M

PHONY += test
test: ## PHPUnit tests (they use the database)
	$(COMPOSE) exec app vendor/bin/phpunit

PHONY += check
check: phpcs phpstan test ## All checks: PHPCS, PHPStan and PHPUnit

.PHONY: $(PHONY)
