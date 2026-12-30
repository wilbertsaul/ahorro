# Publicar ahorro.jemigra.com en Contabo

El portal queda en `/var/www/ahorro/portal`, con tres contenedores propios: `ahorro_app`, `ahorro_tareas` y `ahorro_db`. No abre puertos. Hasta el paso 4 no se toca nada compartido.

## 1. Descargar el código

    mkdir -p /var/www/ahorro
    git clone https://github.com/wilbertsaul/ahorro.git /var/www/ahorro/portal
    cd /var/www/ahorro/portal

## 2. Revisar el servidor

    bash docker/revisar-servidor.sh

Solo lee. Sirve para confirmar el DNS, la red de Docker y cómo emites tus certificados.

## 3. Instalar

    bash docker/instalar.sh

Genera las contraseñas, pide la clave del panel, enciende el portal y hace la primera revisión de las fuentes. Las contraseñas quedan solo en `.env`.

## 4. Certificado y Nginx

Es el único paso que toca algo compartido con tus otros sitios.

1. Emite el certificado de `ahorro.jemigra.com` con el mismo método que usaste para `combustible.jemigra.com`.
2. Copia `docker/nginx-ahorro.conf` junto a la configuración de combustible. Corrige las rutas del certificado si las tuyas son distintas.
3. Valida. Recarga **solo si dice `test is successful`**:

       docker exec jemigra_web nginx -t
       docker exec jemigra_web nginx -s reload

Para revertir, quita ese archivo, valida y recarga.

## 5. Confirmar las ofertas

Entra a https://ahorro.jemigra.com/panel. Las que el sistema no pudo leer solo se publican cuando las confirmas con "Sigue vigente".

## 6. Correo de alertas

En `.env` completa `ALERTA_CORREO` y los datos `MAIL_`, con `MAIL_MAILER=smtp`. Con Gmail: `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, tu cuenta en `MAIL_USERNAME` y `MAIL_FROM_ADDRESS`, y una contraseña de aplicación en `MAIL_PASSWORD`, sin espacios. Después:

    docker compose up -d
    docker compose exec tareas php artisan ahorro:resumen

## 7. Respaldo diario

    (crontab -l 2>/dev/null; echo '20 3 * * * bash /var/www/ahorro/portal/docker/respaldar.sh >/dev/null 2>&1') | crontab -
    bash docker/respaldar.sh && bash docker/probar-respaldo.sh

## Actualizar a una versión nueva

Sube los cambios desde tu PC con `git push`. En el servidor:

    cd /var/www/ahorro/portal
    git pull --ff-only && bash docker/instalar.sh

Conserva `.env`, la base de datos y la clave del panel. No edites archivos del código en el servidor: el siguiente `git pull` fallaría.

No uses `docker compose down -v` ni `docker system prune --volumes`: borran la base de datos.
