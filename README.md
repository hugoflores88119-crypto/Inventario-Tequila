# API REST — Inventario Tequila

Proyecto final de Programación para Dispositivos Móviles. Código fuente de la API de inventario y caja en PHP/Laravel y PostgreSQL. Solo backend; no incluye el proyecto Android ni credenciales de producción.

| Método | Endpoint | Función |
|---|---|---|
| GET | `/api/health` | Estado de la API y la base de datos |
| POST | `/api/sync/push` | Envío de operaciones pendientes |
| GET | `/api/sync/pull` | Descarga de datos actualizados |

Los endpoints de sincronización usan la configuración `API_KEY` y un límite de 120 solicitudes por minuto. No usar una clave vacía en producción.

Estado: se publica el código principal de la API. La copia completa de la estructura Laravel y dependencias todavía no está íntegramente publicada en este repositorio.
