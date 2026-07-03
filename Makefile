.PHONY: up down test stan cs front

up:
	docker compose up -d --build

down:
	docker compose down

test:
	docker compose exec app composer test

stan:
	docker compose exec app composer stan

cs:
	docker compose exec app composer cs

front:
	@echo "Frontend arrives in Phase 7 (Nuxt scaffold). Nothing to run yet."
