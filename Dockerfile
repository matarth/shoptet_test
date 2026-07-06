FROM php:8.5-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        libpq-dev \
        unzip \
    && docker-php-ext-install pdo_pgsql \
    && curl -1sLf "https://dl.cloudsmith.io/public/symfony/stable/setup.deb.sh" | bash \
    && apt-get install -y --no-install-recommends symfony-cli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

CMD ["sleep", "infinity"]
