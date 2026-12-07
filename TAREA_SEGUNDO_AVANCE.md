# Tarea: completar la parte experimental del segundo avance

Objetivo: ejecutar la aplicación en esta PC con la API real de Gemini, generar los casos del estudio
y exportar los datos para completar las secciones 7.4 y 9.6 del informe.

Para Claude Code: sigue los pasos en orden, muestra la salida de cada comando y detente a preguntar
cuando un paso dependa del usuario (clave de API, contraseña de MySQL, evaluaciones).

## 1. Entorno
- Verifica `php -v` (8.2 o superior), `composer -V` y que MySQL/MariaDB esté en ejecución (XAMPP, Laragon o servicio).
- Verifica las extensiones `pdo_mysql`, `mbstring`, `openssl`, `curl`, `xml`, `fileinfo` e `intl` con `php -m`.

## 2. Instalación
```bash
composer install
cp .env.example .env            # en Windows: copy .env.example .env
php artisan key:generate
```
- Pregunta al usuario el usuario y la contraseña de MySQL y configúralos en `.env`.
- Crea la base: `CREATE DATABASE contentai_pyme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
- `php artisan migrate:fresh --seed`
- `php artisan test` → deben pasar las 36 pruebas.

## 3. Clave de Gemini
- Pide al usuario la clave y escríbela solo en `.env` como `GEMINI_API_KEY=...`. Luego `php artisan config:clear`.
- `php artisan contentai:probar-ia` → debe mostrar un texto generado.
- Si responde que el modelo no existe, cambia `GEMINI_MODEL` (por ejemplo `gemini-3.8-flash`) y repite.

## 4. Casos del estudio
```bash
php artisan contentai:experimento
```
- Genera 6 casos × 3 estrategias = 18 llamadas reales. Si alguna falla por límite (429), espera un minuto y vuelve a ejecutarlo: no repite las completadas.
- Al final todas las solicitudes deben estar en estado `completed`.

## 5. Evaluación ciega (la hacen personas, no Claude)
- `php artisan serve` y abrir http://localhost:8000
- Entrar como `evaluador@contentai-pyme.local` (contraseña `Demo2026!`) → «Evaluación ciega» y calificar las 18 salidas.
- Recomendado: el administrador (`admin@contentai-pyme.local`) crea un segundo evaluador para otro integrante y repite.

## 6. Exportar y capturas
```bash
php artisan contentai:exportar
```
- Archivos: `storage/app/experimento/generaciones.csv` y `evaluaciones.csv`.
- Capturas que debe tomar el usuario:
  1. Terminal con `php artisan contentai:probar-ia`.
  2. Historial filtrado por un caso (p. ej. CASO-01) con las 3 estrategias.
  3. Detalle de una solicitud contextualizada con la salida real.
  4. «Resultados por estrategia» después de las evaluaciones.

## 7. Repositorio
- Revisa que `.env` no esté en el commit (`git status`).
- Commit y push al repositorio del grupo.

## 8. Entregar a Claude (claude.ai)
Subir al chat los dos CSV y las 4 capturas para completar el informe.
