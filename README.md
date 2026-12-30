# Ahorro Perú

Portal que muestra dónde se puede abrir hoy una cuenta de ahorro o un plazo fijo en el Perú. Laravel 13 y PHP 8.3 o superior.

## Levantarlo en tu PC

Haz doble clic en `iniciar.bat`. La primera vez crea la base de datos (`database/database.sqlite`) y carga las ofertas. Luego abre http://localhost:8090.

El sitio funciona mientras esa ventana esté abierta. Usa el PHP de `C:\php` con la configuración de `local/php.ini`, sin modificar tu instalación.

| Archivo | Para qué |
|---|---|
| `iniciar.bat` | Levantar el sitio |
| `clave-panel.bat` | Definir la clave de http://localhost:8090/panel |
| `actualizar.bat` | Visitar las páginas oficiales y la SBS en ese momento |

En la PC las tareas diarias no corren solas: usa `actualizar.bat`. Para leer tarifarios en PDF hace falta `pdftotext` (Poppler) en el PATH; sin él, esas ofertas se confirman a mano en el panel.

## Tareas diarias en el servidor

| Hora de Lima | Tarea | Comando |
|---|---|---|
| Medianoche | Salen las ofertas vencidas y entran las aprobadas que empiezan ese día | Ninguno: se comparan las fechas en cada visita |
| 05:00 | Visita las páginas oficiales y confirma que sigan mostrando la tasa y las fechas | `php artisan ahorro:revisar` |
| 05:40 | Consulta la SBS y contrasta | `php artisan ahorro:sbs` |
| 07:00 | Envía un correo, solo si hay algo que atender | `php artisan ahorro:resumen` |
| 11:00 y 17:00, del 1 al 5 | Repite la visita a las páginas | `php artisan ahorro:revisar` |

El caché de las páginas dura 2 minutos.

## Qué te toca a ti

En `/panel`:

- **Aprobar** cada oferta nueva. El sistema detecta cambios, pero no publica tasas por su cuenta.
- **Sigue vigente**: confirma una oferta que el robot no pudo leer. Una oferta sin verificar durante 48 horas se oculta.
- **Avisos**: tarifarios que cambiaron, enlaces rotos y diferencias con la SBS.

Cuando la SBS registra más que la web, la oferta se retira hasta que la apruebes de nuevo.

Cada trimestre, actualiza el monto del Fondo de Seguro de Depósitos en `config/ahorro.php`. El actual rige hasta el 28/02/2027.

Las ofertas iniciales se verificaron el 28/12/2026. Desde el mediodía del 30/12/2026 dejarán de verse si no se confirman con `actualizar.bat` o en el panel.

## Pruebas

Necesitan `composer install`, `pdftotext` y una base MySQL vacía llamada `ahorro_pruebas`:

```
vendor/bin/phpunit
```

## Antes de subirlo a GitHub

`.gitignore` ya excluye `.env`, la base de datos, `PLAN.md` y `PROMPT.md`. No escribas claves ni correos en otros archivos.
