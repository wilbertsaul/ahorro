#!/usr/bin/env bash
# Publica el dominio con HTTPS. Agrega el portal a un archivo que Nginx ya tiene montado, por eso no reinicia
# el contenedor ni corta los otros sitios. Si algo falla, deja la configuración como estaba. Se puede repetir.
set -euo pipefail
cd "$(dirname "$0")/.."
DOMINIO=ahorro.jemigra.com
WEB=jemigra_web
CONF="${CONF:-/var/www/combustible/nginx/combustible.conf}"
CERT="${CERT_DIR:-/etc/letsencrypt/live}/$DOMINIO/fullchain.pem"
INICIO="# >>> ahorro.jemigra.com (lo administra ahorro/portal/docker/publicar.sh)"
FIN="# <<< ahorro.jemigra.com"

[ -f "$CONF" ] || { echo "ERROR: no existe $CONF" >&2; exit 1; }
docker exec "$WEB" nginx -t 2>/dev/null || { echo "ERROR: la configuración actual de Nginx ya tiene un problema. No se cambió nada." >&2; docker exec "$WEB" nginx -t; exit 1; }
copia="$(mktemp)"; cp "$CONF" "$copia"
respaldo="$CONF.$(date +%Y%m%d_%H%M%S).bak"; cp "$CONF" "$respaldo"

aplicar() { # escribe sobre el mismo archivo: así el contenedor ve el cambio
    { sed "/^# >>> ahorro\.jemigra\.com/,/^# <<< ahorro\.jemigra\.com/d" "$copia"; echo "$INICIO"; cat; echo "$FIN"; } > "$copia.nuevo"
    cat "$copia.nuevo" > "$CONF"
    if ! docker exec "$WEB" nginx -t; then
        cat "$copia" > "$CONF"
        echo "ERROR: Nginx rechazó el cambio. Se restauró la configuración anterior y tus sitios siguen igual." >&2
        exit 1
    fi
    docker exec "$WEB" nginx -s reload
}

if [ ! -f "$CERT" ]; then
    echo "1. Abriendo el puerto 80 del dominio para emitir el certificado"
    awk '/^limit_req_zone/ { next } { print } /^}/ { exit }' docker/nginx-ahorro.conf | aplicar
    sleep 2
    if ! certbot certonly --webroot -w /var/www/certbot -d "$DOMINIO" --non-interactive --agree-tos --deploy-hook "docker exec $WEB nginx -s reload"; then
        cat "$copia" > "$CONF"; docker exec "$WEB" nginx -s reload
        echo "ERROR: no se pudo emitir el certificado. Se restauró la configuración anterior." >&2
        exit 1
    fi
fi
echo "2. Activando HTTPS"
aplicar < docker/nginx-ahorro.conf
sleep 2
codigo="$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "https://$DOMINIO/" || true)"
echo "https://$DOMINIO/ responde: $codigo"
echo "Copia de la configuración anterior: $respaldo"
[ "$codigo" = 200 ] && echo "PUBLICADO" || { echo "Revisa: docker compose logs --tail 30 app"; exit 1; }
