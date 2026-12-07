# ContentAI-PYME (Grupo 07) — contexto para Claude Code

Aplicación Laravel 12 + MySQL + vistas Blade que genera contenido comercial para PYMES con la API de Google Gemini.
Proyecto académico del curso Aplicaciones Distribuidas I (UNS). Idioma del proyecto: español.

- Código: `app/` (controladores, Form Requests, modelos, servicios en `app/Services`), rutas en `routes/web.php`,
  comandos en `routes/console.php`, migraciones y seeders en `database/`, vistas en `resources/views`.
- Pruebas: `php artisan test` (SQLite en memoria; la API se simula con `Http::fake`, no consume cuota).
- Instalación y comandos: ver `README.md`.

## Reglas
- Nunca escribir la clave de Gemini fuera de `.env`, ni hacer commit de `.env`.
- No inventar salidas de IA ni evaluaciones: las salidas vienen de la API real y las evaluaciones las hacen personas.
- Las empresas TecnoBarrio y AgroVerde Santa son datos sintéticos (`is_synthetic = 1`).

La tarea pendiente del segundo avance está en `TAREA_SEGUNDO_AVANCE.md`.
