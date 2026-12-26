# ContentAI-PYME · Grupo 07

Plataforma web para generar contenido comercial con inteligencia artificial a partir del perfil digital de una PYME (empresa, marca, público objetivo y catálogo). Curso **Aplicaciones Distribuidas I** — Universidad Nacional del Santa.

**Segundo avance (semana 11):** aplicación Laravel 12 (MVC) conectada a MySQL, con CRUD de los módulos centrales, validaciones del lado del servidor, autenticación con roles y **integración real con Google Gemini**, incluido el registro de cada interacción para la evaluación experimental.

## Qué hace

| Módulo | Funcionalidad |
|---|---|
| Acceso | Inicio y cierre de sesión, cuentas activas/inactivas, 4 roles (administrador, gestor PYME, creador de contenido, evaluador) |
| Perfil de la PYME | Empresa e identidad de marca, públicos objetivo, productos y servicios, campañas (CRUD con validación) |
| Generación con IA | 11 tipos de contenido, 6 canales, 3 estrategias de prompt (genérica, estructurada, contextualizada) y modo experimento |
| Revisión | Historial, detalle, edición como nueva versión (la original de la IA se conserva), aprobación y descarte |
| Investigación | Evaluación ciega (escala 1–5) y panel de resultados preliminares por estrategia |
| Administración | Usuarios, registro de interacciones con la IA y auditoría |

## Requisitos

- PHP 8.2 o superior con las extensiones `pdo_mysql`, `mbstring`, `openssl`, `curl`, `xml`, `fileinfo` y `intl`
- Composer 2
- MySQL 8.0.16+ o MariaDB 10.4+ (XAMPP o Laragon sirven)
- Una clave de API de Google Gemini: <https://aistudio.google.com/apikey>

## Instalación

```bash
git clone https://github.com/EnryuuLook51/ContentAI-Pyme.git
cd ContentAI-Pyme
composer install
cp .env.example .env        # en Windows: copy .env.example .env
php artisan key:generate
```

### Base de datos

1. Crea la base de datos vacía:

   ```sql
   CREATE DATABASE contentai_pyme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Configura la conexión en `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=contentai_pyme
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Crea las tablas y carga los datos de demostración:

   ```bash
   php artisan migrate --seed
   ```

   Para empezar de cero: `php artisan migrate:fresh --seed` (borra todos los datos).

Las migraciones están en `database/migrations` y reproducen el esquema de `BaseDatos/contentai_pyme_final.sql`.

### Inteligencia artificial (Google Gemini)

Agrega tu clave en `.env`. **No la subas nunca al repositorio** (`.env` está en `.gitignore`).

```dotenv
GEMINI_API_KEY=tu_clave
GEMINI_MODEL=gemini-3.5-flash-lite
GEMINI_TEMPERATURE=0.7
GEMINI_MAX_OUTPUT_TOKENS=2048
GEMINI_TIMEOUT=60
AI_REQUESTS_PER_MINUTE=10
```

Comprueba la conexión real antes de usar la aplicación:

```bash
php artisan contentai:probar-ia
```

Si el modelo no está disponible para tu cuenta, cambia `GEMINI_MODEL` (por ejemplo, `gemini-3.8-flash`) y ejecuta `php artisan config:clear`.

## Ejecutar

```bash
php artisan serve
```

Abre <http://localhost:8000>.

### Cuentas de demostración

En una instalación local, la contraseña de todas las cuentas es `Demo2026!`. En un despliegue público (`APP_ENV=production` o Railway) esa contraseña no se usa: define la variable `DEMO_PASSWORD` con la que quieras para estas cuentas.

| Rol | Correo | Empresa |
|---|---|---|
| Administrador | admin@contentai-pyme.local | — |
| Gestor PYME | demo@contentai-pyme.local | TecnoBarrio |
| Gestor PYME | agro@contentai-pyme.local | AgroVerde Santa |
| Creador de contenido | creador@contentai-pyme.local | TecnoBarrio |
| Evaluador | evaluador@contentai-pyme.local | — |

Hay además una **cuenta de prueba pública**, que se puede compartir junto con el enlace de la app: `prueba@contentai-pyme.local`, contraseña `Prueba2026!`. Es gestora de una empresa sintética propia (Librería El Lápiz): no administra la plataforma, no ve los datos del estudio y puede hacer 10 solicitudes de generación por día (`PUBLIC_ACCOUNT_DAILY_GENERATIONS`). Cada despliegue restaura sus datos de ejemplo.

TecnoBarrio y AgroVerde Santa son **casos sintéticos** (`companies.is_synthetic = 1`): datos ficticios que no deben presentarse como observaciones reales.

El seeder se puede ejecutar en cada despliegue: no repone la contraseña, el rol ni el estado de una cuenta que ya existe. La única excepción es que, con `DEMO_PASSWORD` definida, reemplaza la contraseña `Demo2026!` en las cuentas de un despliegue público que todavía la conserven. Después puedes cambiar cada contraseña en «Usuarios» y se mantiene.

## API REST

La API está en `/api/v1` y usa tokens «Bearer» (Laravel Sanctum). Permite iniciar sesión, administrar el catálogo, generar contenido con la IA, consultar el historial y leer los resultados del estudio. La documentación completa, con ejemplos, está en [`docs/API.md`](docs/API.md).

## Estudio experimental

Los casos del estudio están en `database/experimento/casos.json` (12 casos sobre las empresas sintéticas).

`php artisan db:seed` carga las 40 llamadas reales a Gemini del estudio (36 completadas y 4 fallidas que se repitieron), guardadas en `database/experimento/generaciones.json`. También carga las 108 notas de los 3 evaluadores (`evaluaciones.csv`, sin nombres ni comentarios). El panel «Resultados» cuenta solo esos casos con la versión actual del prompt; lo que se genera en el uso normal no entra en los promedios, y los códigos `CASO-01` a `CASO-12` están reservados.

Para generar los textos otra vez desde cero, carga los datos sin el estudio (`php artisan migrate:fresh`, `php artisan db:seed --class=CatalogSeeder` y `php artisan db:seed --class=DemoSeeder`) y luego ejecuta:

```bash
php artisan contentai:experimento          # genera cada caso con las 3 estrategias (API real)
php artisan contentai:experimento CASO-01  # solo un caso
php artisan contentai:exportar             # CSV en storage/app/experimento/
```

El comando no repite los casos que ya están completos con la versión actual del prompt (`PromptBuilder::VERSION`); si el prompt cambia, los vuelve a generar. La exportación incluye solo esa versión, salvo que se use `--todas`. Además, si la API responde con límite de solicitudes, vuelve a ejecutarlo más tarde. Las evaluaciones las hacen personas con la cuenta de evaluador (menú «Evaluación ciega»); no se generan automáticamente.

## Pruebas

```bash
php artisan test
```

Las 57 pruebas usan SQLite en memoria y sustituyen la API de Gemini con `Http::fake()`, de modo que no consumen cuota ni necesitan clave. Cubren autenticación, roles, aislamiento entre empresas, CRUD, validaciones, generación con las tres estrategias, fallos de la API, límite de solicitudes, versiones, aprobación, evaluación, API REST, cuentas de demostración y resultados del estudio.

## Arquitectura

```
Navegador ──HTTP──▶ routes/web.php ──▶ Middleware (auth, active, role, company, throttle)
                                         │
                                         ▼
                      Controladores (app/Http/Controllers) ◀── Form Requests (validación)
                         │                         │
                         ▼                         ▼
               Modelos Eloquent (app/Models)   Servicios (app/Services)
                         │                     ├─ PromptBuilder: arma el prompt según la estrategia
                         ▼                     ├─ ContentGenerationService: registra y orquesta
                      MySQL                    └─ GeminiClient ──HTTPS──▶ API de Google Gemini
                         ▲
               Vistas Blade (resources/views)
```

| Carpeta | Contenido |
|---|---|
| `app/Http/Controllers` | Controladores de cada módulo; `Admin/` para administración |
| `app/Http/Requests` | Reglas de validación del lado del servidor |
| `app/Http/Middleware` | Control por rol, cuenta activa y empresa asociada |
| `app/Models` | 13 modelos Eloquent con sus relaciones |
| `app/Services/Ai` | Cliente de Gemini, constructor de prompts y tipos de apoyo |
| `database/migrations` y `database/seeders` | Esquema MySQL y datos maestros y de demostración |
| `resources/views` | Vistas Blade; estilos en `public/css/app.css` |
| `tests/` | Pruebas automatizadas (PHPUnit) |
| `BaseDatos/` | Script SQL equivalente a las migraciones |
| `prototipo-avance-1/` | Prototipo PHP/JS del primer avance (histórico) |

## Seguridad

- API con tokens que vencen a los 7 días, guardados como hash; se anulan al cerrar sesión o cambiar la contraseña.
- Contraseñas con hash bcrypt; sesiones con regeneración al iniciar sesión.
- Protección CSRF en todos los formularios (token de Laravel).
- Consultas con Eloquent y parámetros enlazados (sin SQL concatenado).
- Escape automático de salidas en Blade (`{{ }}`) contra XSS.
- Autorización por rol (middleware `role` y Gates) y aislamiento por empresa: cada consulta se filtra por la empresa del usuario autenticado; un id de otra empresa responde 404.
- Límite de 5 intentos de inicio de sesión por minuto y de 10 generaciones por minuto por usuario.
- La clave de Gemini solo se lee de `.env` y se envía en la cabecera `x-goog-api-key`; no se guarda en la base de datos ni en el prompt registrado.

## Registro para la investigación

Cada llamada a la IA se guarda en `content_requests`: estrategia, instrucción del usuario, snapshot del contexto (`compiled_context_json`), prompt final, proveedor, modelo, temperatura, tiempo de respuesta, tokens, estado y error. La salida se guarda en `content_versions` (versión 1 = original de la IA) y las calificaciones en `content_evaluations`.
