# Imagem de desenvolvimento: PHP-FPM 8.4 com as extensões que a API usa.
FROM php:8.4-fpm-alpine

RUN apk add --no-cache git unzip icu-dev libzip-dev mysql-client \
    && docker-php-ext-install pdo_mysql intl zip opcache bcmath

# O PHP-FPM limpa as variáveis de ambiente por padrão; a API precisa delas (DB_HOST etc.)
RUN printf '[www]\nclear_env = no\n' > /usr/local/etc/php-fpm.d/zz-env.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
