.PHONY: up down build shell migrate seed fresh test pint phpstan horizon logs key

up:
	docker-compose up -d

down:
	docker-compose down

build:
	docker-compose build --no-cache

shell:
	docker-compose exec app bash

key:
	docker-compose exec app php artisan key:generate

migrate:
	docker-compose exec app php artisan migrate

seed:
	docker-compose exec app php artisan db:seed

fresh:
	docker-compose exec app php artisan migrate:fresh --seed

test:
	docker-compose exec app vendor/bin/pest

test-coverage:
	docker-compose exec app vendor/bin/pest --coverage

pint:
	docker-compose exec app vendor/bin/pint

pint-check:
	docker-compose exec app vendor/bin/pint --test

phpstan:
	docker-compose exec app vendor/bin/phpstan analyse

horizon:
	docker-compose exec app php artisan horizon

horizon-status:
	docker-compose exec app php artisan horizon:status

logs:
	docker-compose logs -f app nginx

ps:
	docker-compose ps
