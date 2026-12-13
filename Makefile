# Developer shortcuts. Everything runs inside the containers: nothing to install
# on the host except Docker. Run `make` to list the targets.

COMPOSE      = docker compose
COMPOSE_DEV  = $(COMPOSE) -f docker-compose.yml -f docker-compose.dev.yml
BACKEND      = $(COMPOSE_DEV) exec backend
# One-off container from the frontend dev image: works whichever stack is up.
FRONTEND     = $(COMPOSE_DEV) run --rm --no-deps -T frontend
CONSOLE      = $(BACKEND) php bin/console

.DEFAULT_GOAL := help
.PHONY: help up dev down restart logs ps clean reset sh composer console mongo-shell test coverage stan cs cs-fix back-qa qa seed \
        front-image npm front-lint front-format front-typecheck front-test front-coverage front-qa e2e

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

## --- Stack ------------------------------------------------------------------
up: ## Start the production-like stack (what reviewers run)
	$(COMPOSE) up -d --build --wait

dev: ## Start the development stack (bind mounts, Xdebug available)
	$(COMPOSE_DEV) up -d --build --wait

down: ## Stop the stack
	$(COMPOSE_DEV) down --remove-orphans

restart: down dev ## Restart the development stack

logs: ## Follow the logs (s=service to filter, e.g. make logs s=backend)
	$(COMPOSE_DEV) logs -f --tail=100 $(s)

ps: ## Show container status
	$(COMPOSE_DEV) ps

clean: ## Stop the stack and DELETE all data (database, JWT keys)
	$(COMPOSE_DEV) down --remove-orphans --volumes

## --- Backend ----------------------------------------------------------------
sh: ## Open a shell in the backend container
	$(BACKEND) sh

composer: ## Run Composer (c="require foo/bar")
	$(BACKEND) composer $(c)

console: ## Run a Symfony console command (c="debug:router")
	$(CONSOLE) $(c)

mongo-shell: ## Open a MongoDB shell as the application user
	$(COMPOSE_DEV) exec mongo sh -c 'mongosh "mongodb://$$MONGO_APP_USERNAME:$$MONGO_APP_PASSWORD@localhost:27017/$$MONGO_APP_DATABASE?authSource=$$MONGO_APP_DATABASE&directConnection=true"'

reset: clean dev ## Recreate the dev stack from scratch (fresh database and demo data)

## --- Frontend ---------------------------------------------------------------
front-image:
	@$(COMPOSE_DEV) build -q frontend

npm: front-image ## Run npm in the frontend dev image (c="install foo")
	$(FRONTEND) npm $(c)

front-lint: front-image ## Lint the frontend (ESLint + Prettier check)
	$(FRONTEND) sh -c "npm run lint && npm run format:check"

front-format: front-image ## Format the frontend code (Prettier)
	$(FRONTEND) npm run format

front-typecheck: front-image ## Type-check the frontend (TypeScript, strict)
	$(FRONTEND) npm run typecheck

front-test: front-image ## Run the frontend unit and component tests (Jest)
	$(FRONTEND) npm test

front-coverage: front-image ## Frontend tests with coverage (frontend/coverage/lcov-report/index.html)
	$(FRONTEND) npm run test:coverage

front-qa: front-image ## Everything CI runs on the frontend
	$(FRONTEND) sh -c "npm run lint && npm run format:check && npm run typecheck && npm test"

e2e: ## End-to-end tests (Playwright, desktop + mobile) against the running stack
	$(COMPOSE) --profile e2e build e2e
	$(COMPOSE) --profile e2e run --rm e2e

## --- Backend quality --------------------------------------------------------
test: ## Run the backend test suite
	$(BACKEND) composer test

coverage: ## Run the backend tests with a coverage report (backend/var/coverage/index.html)
	$(BACKEND) composer test:coverage

stan: ## Static analysis (PHPStan, level max)
	$(BACKEND) composer phpstan

cs: ## Check the coding style
	$(BACKEND) composer cs:check

cs-fix: ## Fix the coding style
	$(BACKEND) composer cs:fix

back-qa: ## Everything CI runs on the backend: coding style, static analysis, tests
	$(BACKEND) composer qa

qa: back-qa front-qa ## Everything CI runs, backend and frontend

seed: ## Load the demo data (idempotent)
	$(CONSOLE) app:seed
