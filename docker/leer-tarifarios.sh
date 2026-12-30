#!/usr/bin/env bash
# Muestra el texto de tarifarios oficiales que faltan registrar. Solo lee. Una visita por página.
cd "$(dirname "$0")/.."
docker compose exec -T tareas bash -s <<'DENTRO'
A="AhorroPeruBot/1.0 (+https://ahorro.jemigra.com/metodologia)"
bajar() { curl -sSL --proto '=https' --max-time 40 -A "$A" -o /tmp/doc -w '%{http_code}' "$1" 2>/tmp/err || cat /tmp/err; echo; sleep 2; }
texto() { if head -c 4 /tmp/doc | grep -q '%PDF'; then pdftotext -layout /tmp/doc - ; else php -r '$h=file_get_contents("/tmp/doc");$h=preg_replace("#<(script|style|noscript|svg)\b.*?</\\1>#is"," ",$h);echo html_entity_decode(strip_tags(str_replace("<"," <",$h)),ENT_QUOTES|ENT_HTML5);'; fi | sed -E 's/[ \t]+/ /g' | grep -v '^ *$' | head -c "${1:-3500}"; echo; }
enlaces() { grep -oE '(https?:)?//?[^"'"'"' <>]+\.pdf' /tmp/doc | sort -u | head -40; }
ver() { echo "######## $1"; bajar "$1"; texto "$2"; }

echo "==== CAJA AREQUIPA"; bajar https://www.cajaarequipa.pe/tarifario-campanas/
enlaces | grep -iE 'NACIONAL|CRECIENTE|DIGITAL' > /tmp/lista
while read -r u; do ver "$u" 4000; done < /tmp/lista
echo "==== CAJA PIURA"
ver https://cajapiura-img-prod-g4bhdmdxf3aue7g2.a02.azurefd.net/production/documents/cms/ahorra-y-gana-mas-con-tu-cuenta-light-83022449-0e97-4f7f-9208-c51c3bcef64b.pdf 6000
echo "######## plazo fijo paga mas"; bajar https://www.cajapiura.pe/campaigns-sweepstakes/details/campana-plazo-fijo-paga-mas; texto 2000; enlaces
echo "==== SANTANDER CONSUMER"; bajar https://www.santanderconsumer.com.pe/personas/ahorros/cuenta-imparable-santander; texto 200000 | grep -iE -A2 '5[.,]10|promocional|preferencial|vigen' | head -c 5000
echo; echo "==== PRYMERA"; ver https://prymera.pe/producto/ahorro-rentable-de-prymera 1500; enlaces
echo "==== CAJA CUSCO"; bajar https://www.cmac-cusco.com.pe/productos-detalle/persona-cuentas-de-ahorro/cuenta-de-ahorro; texto 2500; enlaces
echo "==== CONEXION"
for u in https://www.cajahuancayo.com.pe/robots.txt https://www.cajatrujillo.com.pe/robots.txt https://www.efectiva.com.pe/ https://www.cajalosandes.pe/ https://www.bancognb.com.pe/ https://www.surgir.com.pe/ https://www.cajametropolitana.com.pe/ https://www.cajamaynas.pe/ https://www.cmactacna.com.pe/ https://www.bancofalabella.pe/cuentas/cuenta-ahorro; do echo "$u"; bajar "$u"; done
DENTRO
