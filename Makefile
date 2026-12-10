.DEFAULT_GOAL := help
.PHONY: help up down sh install build check lint cs cs-fix stan test yarn-check

# The gate commands live in composer.json and package.json scripts, so CI runs exactly the same thing.
PHP  = docker compose run --rm -T php
NODE = docker compose run --rm -T --no-deps node

help: ## List targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-12s %s\n", $$1, $$2}'

up: ## Start the stack (site on http://localhost:$${NGINX_PORT:-8090})
	docker compose up -d

down: ## Stop the stack
	docker compose down

sh: ## Shell in the PHP container
	docker compose run --rm php sh

install: ## Install PHP and JS dependencies
	$(PHP) composer install --no-interaction
	$(NODE) yarn install --frozen-lockfile

build: ## Build production assets
	$(NODE) yarn build

check: ## Backend quality gate: lint, coding standard, static analysis, tests
	$(PHP) composer check

lint: ## Lint container, Twig and YAML
	$(PHP) composer lint

cs: ## Check coding standard (no changes)
	$(PHP) composer cs

cs-fix: ## Apply coding standard
	$(PHP) composer cs-fix

stan: ## Static analysis (PHPStan, level max)
	$(PHP) composer stan

test: ## Run PHPUnit against a fresh test database
	$(PHP) composer test

yarn-check: ## Frontend quality gate: lint, format, build
	$(NODE) yarn run check
