FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY public ./public

EXPOSE 8080

# Built-in server routes every request through public/index.php
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/index.php"]
