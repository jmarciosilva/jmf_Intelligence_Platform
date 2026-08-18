# Nginx 1.27 alpine (SYSTEM_DESIGN §2.1). Única porta exposta do ambiente.
FROM nginx:1.27-alpine

# curl é usado pelo health check do próprio container.
RUN apk add --no-cache curl

COPY docker/nginx/conf.d/app.conf /etc/nginx/conf.d/default.conf

# Sem TLS nesta fase: TLS pertence a F10.1 (ROADMAP F1.1, "Fora do escopo").
EXPOSE 80
