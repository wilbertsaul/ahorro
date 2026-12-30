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

    bash docker/publicar.sh

Emite el certificado y agrega el dominio a `/var/www/combustible/nginx/combustible.conf`, que Nginx ya tiene montado. Así no hay que recrear `jemigra_web` ni cortar los otros sitios. Antes guarda una copia y, si algo falla, restaura la configuración anterior.

Si reemplazas ese archivo al actualizar el portal de combustible, vuelve a ejecutar el script.

## 5. Confirmar las ofertas

Entra a https://ahorro.jemigra.com/panel. Las que el sistema no pudo leer solo se publican cuando las confirmas con "Sigue vigente". Esa confirmación vale 7 días; la del robot, 48 horas.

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
