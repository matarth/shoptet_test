get_container = $(firstword $(container) php)

.PHONY: up test check fix phpstan

test:
	docker compose exec \
		-e APP_ENV=test \
		-e 'DATABASE_URL=postgresql://test:test@test-database:5432/test-db?serverVersion=17&charset=utf8' \
		$(get_container) bash -c 'composer test'

check:
	docker compose exec $(get_container) bash -c 'composer check'

fix:
	docker compose exec $(get_container) bash -c 'composer cs-fix'

phpstan:
	docker compose exec $(get_container) bash -c 'composer phpstan'
