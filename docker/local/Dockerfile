# Local development image, built by compose.yaml. The project folder is mounted
# over /app, so the code isn't copied in.
FROM dunglas/frankenphp:php8.5-alpine

# PHP's production settings: errors go to the log instead of the client, and a
# fatal error gives HTTP 500.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions intl pdo_mysql redis \
    # Check changed files on every request instead of every 2 seconds.
    && echo 'opcache.revalidate_freq=0' > "$PHP_INI_DIR/conf.d/zz-local.ini" \
    # The container runs without capabilities, so the binary can't have any.
    && apk add --no-cache --virtual .build-deps libcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del .build-deps \
    # Caddy keeps its state here; any user in group 0 must be able to write it.
    && chgrp -R 0 /data /config \
    && chmod -R g=u /data /config

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/local/Caddyfile /etc/frankenphp/Caddyfile

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app
USER 1000:0
EXPOSE 8080

# Replaces the parent image's check, which uses Caddy's admin API (turned off
# in the Caddyfile).
HEALTHCHECK --interval=10s --timeout=5s --start-period=10s \
    CMD curl -fsS -o /dev/null http://localhost:8080/health || exit 1

# FrankenPHP runs as PID 1, so it gets SIGTERM and stops gracefully.
ENTRYPOINT ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
CMD []
