FROM composer:2.11 AS composer
FROM php:8.6-cli-alpine

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# mbstring is no longer part of the default 8.6 build, PHPUnit needs it.
# pecl is gone from the 8.6 images, and pcov 1.0.12 does not build on 8.6
# (INI_BOOL/INI_INT/INI_STR), so build pcov from source. Bump to v1.0.13 once released.
# pcov is off by default (it costs ~3x on the test suite); coverage runs re-enable it
# with -d pcov.enabled=1, see the coverage target in the Makefile.
ARG PCOV_REF=3795c08561d69ca7f55f693492de59a65a6a182d

RUN apk add --no-cache git unzip oniguruma \
    && apk add --no-cache --virtual .build-deps autoconf g++ make oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" mbstring \
    && curl -fsSL "https://github.com/krakjoe/pcov/archive/${PCOV_REF}.tar.gz" | tar -xz -C /tmp \
    && cd "/tmp/pcov-${PCOV_REF}" \
    && phpize \
    && ./configure \
    && make -j"$(nproc)" \
    && make install \
    && docker-php-ext-enable pcov \
    && echo 'pcov.enabled=0' >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini \
    && cd / && rm -rf "/tmp/pcov-${PCOV_REF}" \
    && apk del --no-network .build-deps

# the project is a bind mount owned by the host user, so git refuses it as root;
# without this composer cannot read the git metadata and cannot guess the root version
RUN git config --global --add safe.directory /srv/chess

WORKDIR /srv/chess
