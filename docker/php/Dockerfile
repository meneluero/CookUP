FROM php:8.3-fpm-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN apk add --no-cache \
        zlib \
        libzip \
        libpng \
        libjpeg-turbo \
        postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        zlib-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        postgresql-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        opcache \
        zip \
        gd \
        bcmath \
        pgsql \
        pdo_pgsql \
    && apk del .build-deps

# Produkcyjne ustawienia PHP z obrazu: błędy tylko do logu (docker compose logs php), nie na stronie,
# a w śladach wyjątków bez argumentów funkcji. Do tego nasze: bez wersji PHP w nagłówkach i limity uploadu pętli.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
      echo 'expose_php = Off'; \
      echo 'upload_max_filesize = 20M'; \
      echo 'post_max_size = 25M'; \
      echo 'max_file_uploads = 5'; \
    } > "$PHP_INI_DIR/conf.d/cookup.ini"

# CRON: zadania z docker/php/crontab. sed usuwa \r, gdyby Git na Windowsie zapisał plik z końcami linii CRLF
# (crond nie rozpoznałby wtedy polecenia).
COPY docker/php/crontab /etc/crontabs/root
RUN sed -i 's/\r$//' /etc/crontabs/root

COPY . .

# Obraz produkcyjny ma w sobie biblioteki (vendor/ nie ma w Gicie) i foldery na pliki użytkowników, których
# właścicielem jest PHP - nowy wolumen przejmuje te uprawnienia. Podfoldery tworzymy od razu, bo założone
# przez skrypt uruchomiony jako root (np. seed-loops.php) blokowałyby upload. Lokalnie /app przykrywa katalog projektu.
RUN composer install --no-dev --no-interaction --optimize-autoloader \
    && mkdir -p public/uploads/audio public/uploads/covers public/uploads/collabs \
    && chown -R www-data:www-data public/uploads

# crond działa w tle (zadania dostają zmienne kontenera, np. DB_*), a php-fpm zostaje głównym procesem kontenera
CMD ["sh", "-c", "crond -b; exec php-fpm"]
