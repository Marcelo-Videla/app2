FROM php:8.3-cli-alpine

WORKDIR /app

RUN apk add --no-cache sqlite-dev \
    && docker-php-ext-install pdo pdo_sqlite

COPY . /app
RUN chmod +x /app/docker/start.sh

EXPOSE 10000

CMD ["/app/docker/start.sh"]
