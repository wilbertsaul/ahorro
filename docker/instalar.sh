#!/usr/bin/env bash
# Instala o actualiza el portal. No abre puertos ni toca Nginx u otros proyectos. Se puede repetir.
set -euo pipefail
cd "$(dirname "$0")/.."
alto() { echo "ERROR: $*" >&2; exit 1; }
poner() { # poner CLAVE VALOR, en .env
    case "$2" in *[\"\$\\\`]*) alto "$1 no puede llevar comillas, \$ ni barras invertidas.";; esac
    K="$1" V="$2" awk 'index($0, ENVIRON["K"] "=") == 1 { print ENVIRON["K"] "=" (ENVIRON["V"] ~ / / ? "\"" ENVIRON["V"] "\"" : ENVIRON["V"]); next } { print }' .env > .env.tmp
    chmod 600 .env.tmp && mv .env.tmp .env
}
valor() { sed -n "s/^$1=//p" .env | head -1; }

docker compose version >/dev/null 2>&1 || alto "falta Docker Compose."
if [ ! -f .env ]; then
    ! docker volume inspect ahorro_datos >/dev/null 2>&1 || alto "ya existe una base de datos de este portal, pero no su .env. Recupera ese archivo antes de seguir."
    install -m 600 .env.example .env
    poner APP_KEY "base64:$(openssl rand -base64 32)"
    poner DB_PASSWORD "$(openssl rand -hex 24)"
    poner MYSQL_ROOT_PASSWORD "$(openssl rand -hex 24)"
    echo "Datos que verá el público en Contacto. Enter para dejarlos vacíos."
    read -rp "  Responsable del sitio: " v; poner SITIO_RESPONSABLE "$v"
    read -rp "  Correo de contacto: " v; poner SITIO_CORREO "$v"
fi
red="$(valor RED_PROXY)"
if ! docker inspect jemigra_web -f '{{range $k, $v := .NetworkSettings.Networks}}{{println $k}}{{end}}' | grep -qx "$red"; then
    red="$(docker inspect jemigra_web -f '{{range $k, $v := .NetworkSettings.Networks}}{{println $k}}{{end}}' | sed '/^$/d' | head -1)"
    [ -n "$red" ] || alto "no encuentro la red del contenedor jemigra_web. Escríbela en RED_PROXY, dentro de .env."
    poner RED_PROXY "$red"
fi
echo "Red de Nginx: $red"

echo "Construyendo la imagen. La primera vez tarda varios minutos."
docker compose build
if [ -z "$(valor PANEL_CLAVE)" ]; then
    while :; do
        read -rsp "Clave nueva para el panel (12 caracteres o más): " a; echo
        read -rsp "Repítela: " b; echo
        [ "$a" = "$b" ] && [ "${#a}" -ge 12 ] && break
        echo "No coinciden o tiene menos de 12 caracteres."
    done
    hash="$(printf '%s' "$a" | docker compose run --rm -T --no-deps --entrypoint php app -r 'echo base64_encode(password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT, ["cost" => 12]));')"
    unset a b
    [ "${#hash}" -ge 60 ] || alto "no se pudo generar la clave del panel."
    poner PANEL_CLAVE "$hash"
fi
docker compose up -d --wait --wait-timeout 240 || { docker compose ps; alto "algún contenedor no arrancó. Mira: docker compose logs --tail 50"; }
docker compose exec -T app php artisan migrate --force
# Solo agrega lo que falta: no cambia lo editado en el panel.
docker compose exec -T app php artisan ahorro:cargar

echo; echo "Primera visita a las fuentes desde este servidor (puede tardar unos minutos):"
docker compose exec -T tareas php artisan ahorro:revisar || echo "La revisión falló. El sitio funciona igual."
docker compose exec -T tareas php artisan ahorro:sbs || echo "La SBS no respondió. El sitio funciona igual."
echo; docker compose ps
echo "Estado: $(docker compose exec -T app curl -s http://127.0.0.1:8080/estado || true)"
echo; echo "Listo por dentro. Falta el certificado y Nginx: paso 4 de DESPLIEGUE.md"
