FROM nginx:latest@sha256:d7651a0bea498cc758e97b83fd83bfd43971169f4a5ef8009ccda1cec48813e7

# NOTE: replace `sha256:placeholder` with the real digest from
# `docker pull nginx:latest --quiet` before first build (Phase 5/6 pinning
# standard). Docker is unavailable on this host.

COPY ./nginx/conf.d/default.conf /etc/nginx/conf.d/default.conf

COPY ./app/public /var/www/html/public
