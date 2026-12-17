FROM php:8.5-fpm

# PHP extension installer (handles build deps for imagick, gd, intl, ...)
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# install basic dependencies
RUN apt-get update && \
    apt-get install -y --no-install-recommends \
    vim nano curl wget git subversion ca-certificates apt-transport-https \
    build-essential locales acl mailutils zip unzip \
    gnupg \
    sudo \
    python3 \
    ghostscript \
    binutils \
    libproj-dev \
    gdal-bin \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# install php extensions
RUN install-php-extensions pdo_mysql imagick zip intl gd opcache @composer

# allow imagick pdf execution
RUN for f in /etc/ImageMagick-*/policy.xml; do \
        sed -i -e 's@<policy domain="coder" rights="none" pattern="PDF" />@<policy domain="coder" rights="read|write" pattern="PDF" />@' "$f"; \
    done

# install node (LTS) and yarn
ARG NODE_MAJOR=24
RUN curl -fsSL https://deb.nodesource.com/setup_${NODE_MAJOR}.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && npm install -g corepack \
    && corepack enable \
    && corepack prepare yarn@1.22.22 --activate \
    && rm -rf /var/lib/apt/lists/*

# install symfony cli
RUN curl -1sLf 'https://dl.cloudsmith.io/public/symfony/stable/setup.deb.sh' | bash \
    && apt-get install -y --no-install-recommends symfony-cli \
    && rm -rf /var/lib/apt/lists/*

# php configuration
RUN printf '[PHP]\ndate.timezone = "Europe/Vienna"\n' > /usr/local/etc/php/conf.d/tzone.ini \
    && printf '[PHP]\nmemory_limit = 1G\n' > /usr/local/etc/php/conf.d/memory_limit.ini \
    && printf '[PHP]\n; files are uploaded as base64 JSON: a 30 MB file is a ~40 MB request\npost_max_size = 64M\nupload_max_filesize = 64M\n' > /usr/local/etc/php/conf.d/uploads.ini

RUN git config --global user.email "you@example.com" && git config --global user.name "Your Name"

RUN mkdir -p /home/wwwroot/regiosuisse-tools/var \
    && chown -R www-data:www-data /home/wwwroot/regiosuisse-tools/var

RUN groupadd dev -g 999 \
    && useradd dev -g dev -d /home/dev -m \
    && passwd -d dev \
    && echo "dev ALL=(ALL) ALL" > /etc/sudoers

RUN echo "en_US.UTF-8 UTF-8" > /etc/locale.gen && \
    echo "fr_FR.UTF-8 UTF-8" >> /etc/locale.gen && \
    echo "de_DE.UTF-8 UTF-8" >> /etc/locale.gen && \
    locale-gen

WORKDIR /home/wwwroot/regiosuisse-tools/

EXPOSE 9000
CMD ["php-fpm"]
