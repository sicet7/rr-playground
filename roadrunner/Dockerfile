# syntax=docker/dockerfile:1
FROM spiralscout/velox:2025.1 AS velox

ARG APP_VERSION="undefined"
ARG BUILD_TIME="undefined"

WORKDIR /build

COPY . ./

# we don't need CGO
ENV CGO_ENABLED=0

# RUN build
RUN --mount=type=secret,id=rt_token,env=RT_TOKEN mkdir -p ./dist && \
    vx build -c velox.toml -o /build/dist/

FROM php:8.4-cli

WORKDIR /var/www/app

ADD entrypoint.sh /init/entrypoint.sh

#COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

COPY --from=velox /build/dist/rr /usr/local/bin/rr
RUN docker-php-ext-install sockets && \
    docker-php-ext-enable sockets && \
    chmod +x /usr/local/bin/rr && \
    chmod +x /init/entrypoint.sh
#    chmod +x /usr/local/bin/install-php-extensions && \
#    sync && \
#    install-php-extensions sockets && \
#    rm /usr/local/bin/install-php-extensions

ENTRYPOINT [ "/init/entrypoint.sh" ]