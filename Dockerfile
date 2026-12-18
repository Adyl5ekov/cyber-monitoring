FROM ubuntu:24.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
        software-properties-common \
        ca-certificates \
        curl \
    && add-apt-repository -y ppa:ondrej/php \
    && apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        php8.5-fpm \
        php8.5-mysql \
        php8.5-cli \
    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /run/php

WORKDIR /var/www/html

COPY docker/nginx/default.conf /etc/nginx/sites-available/default
COPY . /var/www/html

EXPOSE 80

CMD bash -c "service php8.5-fpm start && nginx -g 'daemon off;'"
