#!/usr/bin/env bash
# Solo lee: no cambia nada ni muestra claves. Copia la salida completa y envíala.
echo "== Sistema"; . /etc/os-release 2>/dev/null; echo "$PRETTY_NAME, $(nproc) núcleos"; free -m | sed -n 1,3p; df -h /var/www 2>/dev/null
echo "== Docker"; docker --version; docker compose version
echo "== Contenedores"; docker ps --format '{{.Names}}\t{{.Image}}\t{{.Status}}'
echo "== Redes y carpetas de jemigra_web"
docker inspect jemigra_web -f '{{range $k, $v := .NetworkSettings.Networks}}red: {{$k}}{{println}}{{end}}{{range .Mounts}}carpeta: {{.Source}} -> {{.Destination}}{{println}}{{end}}'
echo "== Nginx: configuración del portal de combustible, como modelo"
docker exec jemigra_web sh -c 'nginx -v 2>&1; grep -rl combustible.jemigra.com /etc/nginx/ 2>/dev/null | while read f; do echo "archivo: $f"; cat "$f"; done'
echo "== Certificados"
command -v certbot; docker ps -a --format '{{.Names}}' | grep -i certbot
ls -d /etc/letsencrypt/live/*/ 2>/dev/null; docker exec jemigra_web sh -c 'ls -d /etc/letsencrypt/live/*/ 2>/dev/null'
grep -h -E '^(authenticator|webroot_path|installer)' /etc/letsencrypt/renewal/combustible.jemigra.com*.conf 2>/dev/null
echo "== DNS"
echo "ahorro.jemigra.com -> $(getent ahostsv4 ahorro.jemigra.com | awk '{print $1; exit}')"
echo "combustible.jemigra.com -> $(getent ahostsv4 combustible.jemigra.com | awk '{print $1; exit}')"
echo "== Carpeta"; ls -la /var/www/ahorro 2>/dev/null || echo "/var/www/ahorro todavía no existe"
