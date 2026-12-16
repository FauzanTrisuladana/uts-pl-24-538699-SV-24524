# ==============================================================================
# TAHAP 1: BUILDER (Image Dikunci dengan Digest)
# ==============================================================================
FROM node:24-alpine@sha256:116b800c3754b440ee0aa3ed2f20f5bf3d99a554bfd9adeea09ea8017f6e85f5 AS builder

WORKDIR /app

RUN npm install -g pnpm@10

COPY package.json pnpm-lock.yaml* package-lock.json* ./

RUN if [ -f pnpm-lock.yaml ]; then pnpm install --frozen-lockfile; else npm ci; fi

COPY . .

ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}

RUN if [ -f pnpm-lock.yaml ]; then pnpm run build; else npm run build; fi


# ==============================================================================
# TAHAP 2: RUNNER (Nginx Alpine Non-Root, Port 8080)
# ==============================================================================
FROM nginx:1.27-alpine@sha256:65645c7bb6a0661892a8b03b89d0743208a18dd2f3f17a54ef4b76fb8e2f2a10 AS runner

RUN apk add --no-cache curl \
    && sed -i -E 's|(/var)?/run/nginx\.pid|/tmp/nginx.pid|g' /etc/nginx/nginx.conf \
    && sed -i 's|^user  nginx;|# user nginx;|g' /etc/nginx/nginx.conf \
    && mkdir -p /var/cache/nginx /var/run/nginx /tmp/nginx \
    && chown -R nginx:nginx /var/cache/nginx /var/run/nginx /tmp/nginx /etc/nginx/conf.d /usr/share/nginx/html

COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --chown=nginx:nginx --from=builder /app/dist /usr/share/nginx/html

USER nginx

HEALTHCHECK --interval=30s --timeout=5s --start-period=5s --retries=3 \
    CMD curl -f http://127.0.0.1:8080/ || exit 1

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
