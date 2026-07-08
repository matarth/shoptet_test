get_container = $(firstword $(container) php)

.PHONY: up test check fix phpstan

test:
	docker compose exec \
		-e APP_ENV=test \
		-e 'DATABASE_URL=mysql://test:test@test-database:3306/test-db?serverVersion=mariadb-11.4.0&charset=utf8mb4' \
		$(get_container) bash -c 'composer test'

check:
	docker compose exec $(get_container) bash -c 'composer check'

fix:
	docker compose exec $(get_container) bash -c 'composer cs-fix'

phpstan:
	docker compose exec $(get_container) bash -c 'composer phpstan'
