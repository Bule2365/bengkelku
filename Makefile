.PHONY: up down migrate seed test db-verify lint ci

up:
	docker compose up -d

down:
	docker compose down

migrate:
	docker compose exec app php artisan migrate --force

seed:
	docker compose exec app php artisan db:seed --force

test:
	docker compose exec app vendor/bin/pest

db-verify:
	docker compose exec -e DATABASE_URL=postgresql://bengkel:bengkel_password@db:5432/bengkel_ku scripts/verify-db.sh

lint:
	docker compose exec app vendor/bin/pint --test

ci: lint test db-verify
