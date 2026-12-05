# API REST — Inventario Tequila

Proyecto de Programación para Dispositivos Móviles: backend de inventario y caja desarrollado con PHP, Laravel y PostgreSQL. No incluye la aplicación Android ni credenciales de producción.

## Código fuente

- `backend/routes/api.php`: rutas HTTP.
- `backend/app/Http/Controllers/SyncController.php`: sincronización y lógica de la API.
- `backend/app/Http/Middleware/VerifyApiKey.php`: verificación de API key.
- `backend/app/Models/`: modelos Eloquent.
- `backend/database/migrations/`: esquema de datos.
- `backend/database/seeders/`: catálogo de ejemplo, con cantidades iniciales en cero.
- `backend/tests/Feature/SyncTest.php`: pruebas de sincronización, idempotencia y autenticación.
- `backend/Dockerfile` y `render.yaml`: configuración original de despliegue.

## Endpoints

| Método | Endpoint | Función |
|---|---|---|
| GET | `/api/health` | Estado de la API y la base de datos |
| POST | `/api/sync/push` | Envío de operaciones pendientes |
| GET | `/api/sync/pull` | Descarga de datos actualizados |

Los endpoints de sincronización están protegidos por la configuración `API_KEY` y un límite de 120 solicitudes por minuto. No usar una clave vacía en producción. Los valores reales de `APP_KEY`, `DB_URL` y `API_KEY` deben configurarse fuera de Git.

## Alcance de esta publicación

Se incluye el código principal de la API y las pruebas originales; no se han transferido todos los archivos auxiliares de la estructura Laravel ni `composer.lock`. Por ello esta copia es adecuada para revisar el código, pero no constituye todavía un paquete de despliegue autónomo. No se han ejecutado las pruebas contra un servidor.
