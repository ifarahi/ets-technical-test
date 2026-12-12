# Developer shortcuts. Everything runs inside the containers: nothing to install
# on the host except Docker. Run `make` to list the targets.

COMPOSE      = docker compose
COMPOSE_DEV  = $(COMPOSE) -f docker-compose.yml -f docker-compose.dev.yml
BACKEND      = $(COMPOSE_DEV) exec backend
CONSOLE      = $(BACKEND) php bin/console

.DEFAULT_GOAL := help
.PHONY: help up dev down restart logs ps clean sh composer console mongo-shell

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
