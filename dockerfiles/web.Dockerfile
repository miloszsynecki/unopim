# =============================================================================
# UnoPim Web Server (Apache + PHP 8.3)
# =============================================================================
# Alternative to Nginx + PHP-FPM. Use via: docker compose --profile apache up -d
#
# Multi-stage build:
#   Stage 1 (composer) — install PHP dependencies
#   Stage 2 (app)      — production Apache image
# =============================================================================

# ---------------------------------------------------------------------------
# Stage 1: Composer dependencies
# ---------------------------------------------------------------------------
FROM composer:2@sha256:919efe8e62179c71dfd31fad035fd671fe7454211c6b2aa30a10af0ab4acedba AS composer

WORKDIR /app
COPY composer.json composer.lock ./
COPY packages/ packages/
# Our feature packages (dekordom/*) come from the pim-hub checkout via the
# composer path repo "../pim-hub/packages/*". Pass it as a named build context
# (compose: additional_contexts: pimhub: ../pim-hub) and COPY them (no symlinks)
# so the image is self-contained.
COPY --from=pimhub packages/ /pim-hub/packages/
# Dev symlinks them (composer.json "symlink": true); an image must copy instead.
RUN sed -i 's/"symlink": *true/"symlink": false/' composer.json composer.lock
# The bought PrestaShop connector must not ship to other clients (pim-hub docs/licenses.md):
# WEBKUL_PRESTASHOP=0 builds without it, and the catalogue comes from dekordom/presta.
ARG WEBKUL_PRESTASHOP=1
RUN mkdir -p /connector-assets \
    && if [ "$WEBKUL_PRESTASHOP" = 1 ]; then \
        cp -R /pim-hub/packages/prestashop/publishable/. /connector-assets/; \
    else \
        composer remove unopim/prestashop --no-install --no-scripts --no-interaction --ignore-platform-reqs \
        && rm -rf /pim-hub/packages/prestashop; \
    fi
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs

# ---------------------------------------------------------------------------
# Stage 2: Production image
# ---------------------------------------------------------------------------
FROM php:8.4-apache@sha256:20da4cbf0dbb1b1951a3f88b2fb16a8272dd42c8a02901e7454bfa6151734402

LABEL maintainer="Webkul <support@webkul.com>"
LABEL org.opencontainers.image.title="UnoPim"
LABEL org.opencontainers.image.description="Open Source Product Information Management"
LABEL org.opencontainers.image.url="https://unopim.com"
LABEL org.opencontainers.image.source="https://github.com/unopim/unopim"
LABEL org.opencontainers.image.vendor="Webkul"
LABEL org.opencontainers.image.licenses="MIT"

# System dependencies + PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    git \
    unzip \
    qpdf \
    gosu \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    libgmp-dev \
    libpq-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        calendar \
        exif \
        gd \
        gmp \
        intl \
        pcntl \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        zip \
    && pecl install redis-6.1.0 \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP production configuration
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY dockerfiles/php.ini "$PHP_INI_DIR/conf.d/unopim.ini"

# Apache: enable modules and set document root to public/
RUN a2enmod rewrite headers deflate \
    && sed -i 's|/var/www/html|/var/www/html/public|g' \
        /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Install Composer (for runtime use in entrypoint)
COPY --from=composer /usr/bin/composer /usr/bin/composer

# Application code + Composer vendor from stage 1
WORKDIR /var/www/html
COPY . .
COPY --from=composer /app/vendor ./vendor
# Bought PrestaShop connector (pim-hub packages/prestashop, M2.2): its built
# admin assets are published here instead of `php artisan prestashop:install`.
COPY --from=composer /connector-assets/ public/themes/prestashop/

RUN touch vendor/composer/installed.json

# Set permissions
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=10s --start-period=180s --retries=3 \
    CMD curl -fsS http://localhost/up > /dev/null || exit 1

ENTRYPOINT ["/var/www/html/dockerfiles/web-entrypoint.sh"]
