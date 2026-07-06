.PHONY: up down test stan cs docs front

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

docs:
	docker compose exec app php artisan scribe:generate

front:
	docker compose up --build frontend
