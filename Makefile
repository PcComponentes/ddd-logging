UID := $(shell id -u)
GID := $(shell id -g)

DOCKER_PHP_SERVICE=php

.PHONY: start erase build composer-install bash logs composer-show tests check

start: erase build composer-install bash

erase:
		docker compose down -v

build:
		docker compose build && \
		docker compose pull

composer-install:
		docker compose run --rm -u ${UID}:${GID} -e COMPOSER_CACHE_DIR=/tmp/composer-cache ${DOCKER_PHP_SERVICE} composer install

bash:
		docker compose run --rm -u ${UID}:${GID} ${DOCKER_PHP_SERVICE} sh

logs:
		docker compose logs -f ${DOCKER_PHP_SERVICE}

composer-show:
		docker compose run --rm -u ${UID}:${GID} ${DOCKER_PHP_SERVICE} composer show

tests:
		docker compose run --rm -u ${UID}:${GID} ${DOCKER_PHP_SERVICE} phpunit

grumphp:
		docker compose run --rm -u ${UID}:${GID} ${DOCKER_PHP_SERVICE} vendor/bin/grumphp run
