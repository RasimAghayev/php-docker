FROM nginx:latest@sha256:placeholder

# NOTE: replace `sha256:placeholder` with the real digest from
# `docker pull nginx:latest --quiet` before first build (Phase 5/6 pinning
# standard). Docker is unavailable on this host.

COPY ./nginx/conf.d/default.conf /etc/nginx/conf.d/default.conf

COPY ./app/public /var/www/html/public

# Run as the image's built-in unprivileged `nginx` user (Trivy DS-0002):
# drop the `user` directive (only valid for a root master), move the pid file
# to /tmp and hand the temp/cache directory to nginx.
RUN sed -i -e '/^user /d' -e 's|^pid .*;|pid /tmp/nginx.pid;|' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx

USER nginx

# Non-root cannot bind ports below 1024 on every runtime, so listen on 8080.
EXPOSE 8080

# Trivy DS-0026: curl ships in the official nginx image.
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8080/ || exit 1
