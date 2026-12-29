COMPOSE = docker compose

export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

.PHONY: dev down logs test lint

dev:
	$(COMPOSE) up --build --wait
	@$(COMPOSE) port web 8000

down:
	$(COMPOSE) down

logs:
	$(COMPOSE) logs -f

test:
	$(COMPOSE) run --rm --build web composer test
	$(COMPOSE) run --rm --build --no-deps calc-service python -m unittest discover -s tests -t .

lint:
	$(COMPOSE) run --rm --build web sh -c "vendor/bin/pint --test && vendor/bin/phpunit --testsuite Architecture"
	$(COMPOSE) run --rm --build --no-deps calc-service sh -c "ruff check . && mypy app"
