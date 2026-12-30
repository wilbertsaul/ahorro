#!/usr/bin/env bash
# Muestra el texto y los enlaces de páginas oficiales. Solo lee.
# Uso: bash docker/leer-tarifarios.sh URL [URL...]
cd "$(dirname "$0")/.."
[ $# -gt 0 ] || { echo "Uso: bash docker/leer-tarifarios.sh URL [URL...]"; exit 1; }
printf '%s\n' "$@" | docker compose exec -T tareas bash -c '
A="AhorroPeruBot/1.0 (+https://ahorro.jemigra.com/metodologia)"
while read -r u; do
    echo; echo "######## $u"; rm -f /tmp/doc
    curl -sSL --proto "=https" --max-time 40 -A "$A" -o /tmp/doc -w "%{http_code}\n" "$u" 2>&1 </dev/null; sleep 2
    [ -s /tmp/doc ] || continue
    if head -c 4 /tmp/doc | grep -q "%PDF"; then pdftotext -layout /tmp/doc -
    else
        php -r "\$h=preg_replace(\"#<(script|style|noscript|svg|nav|header|footer)\b.*?</\\\\1>#is\",\" \",file_get_contents(\"/tmp/doc\"));echo html_entity_decode(strip_tags(str_replace(\"<\",\" <\",\$h)),ENT_QUOTES|ENT_HTML5);"
    fi | sed -E "s/[ \t]+/ /g" | grep -v "^ *$" | head -c 6000
    echo; echo "-- enlaces"
    grep -oE "href=\"[^\"]+\"" /tmp/doc | cut -d\" -f2 | grep -iE "ahorro|plazo|tarif|tasa|\.pdf" | sort -u | head -40
done'
