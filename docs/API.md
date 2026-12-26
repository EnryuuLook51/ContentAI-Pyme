# API REST de ContentAI-PYME (v1)

- **URL base:** `http://localhost:8000/api/v1` en local, o el dominio del despliegue seguido de `/api/v1`.
- **Formato:** JSON en UTF-8. Envía `Content-Type: application/json` en las peticiones con cuerpo.
- **Autenticación:** cabecera `Authorization: Bearer <token>`. El token se obtiene en `/login`, vence a los 7 días (`API_TOKEN_MINUTES`) y se anula al cerrar sesión o cambiar la contraseña.
- **Límites por minuto:** 60 peticiones por usuario, 5 intentos de login y 10 generaciones con IA (`AI_REQUESTS_PER_MINUTE`).
- **Aislamiento:** cada usuario trabaja solo con su empresa. El id de un registro de otra empresa responde 404.

## Endpoints

| Método | Ruta | Descripción | Roles |
|---|---|---|---|
| POST | `/login` | Entrega un token | Público |
| POST | `/logout` | Anula el token usado | Todos |
| GET | `/yo` | Usuario y empresa del token | Todos |
| GET | `/catalogo` | Lista productos y servicios (15 por página, `?page=2`) | Gestor PYME |
| POST | `/catalogo` | Crea un producto o servicio | Gestor PYME |
| GET | `/catalogo/{id}` | Muestra un registro | Gestor PYME |
| PUT | `/catalogo/{id}` | Actualiza un registro | Gestor PYME |
| DELETE | `/catalogo/{id}` | Elimina o desactiva un registro | Gestor PYME |
| GET | `/opciones` | Ids válidos para generar contenido | Gestor PYME, creador |
| GET | `/contenidos` | Historial (15 por página) | Gestor PYME, creador |
| POST | `/contenidos` | Genera un contenido con la IA real | Gestor PYME, creador |
| GET | `/contenidos/{id}` | Muestra un contenido y sus versiones | Gestor PYME, creador |
| GET | `/resultados` | Resultados del estudio por estrategia | Gestor PYME, evaluador, administrador |

## Códigos de estado

| Código | Cuándo ocurre |
|---|---|
| 200 | Consulta o actualización correcta |
| 201 | Registro creado; la cabecera `Location` trae su dirección |
| 204 | Eliminación o cierre de sesión, sin cuerpo |
| 401 | Falta el token, no es válido o venció; o las credenciales son incorrectas |
| 403 | El rol no tiene permiso, la cuenta está desactivada o no tiene empresa |
| 404 | El recurso no existe o es de otra empresa |
| 405 | Método HTTP no permitido en esa ruta |
| 422 | Datos no válidos; el detalle viene en `errors` |
| 429 | Se superó un límite; la cabecera `Retry-After` indica los segundos de espera |
| 502 | El servicio de IA falló; la solicitud queda registrada con estado `failed` |

Todos los errores tienen un `message`:

```json
{
  "message": "Los datos enviados no son válidos.",
  "errors": { "name": ["El campo nombre es obligatorio."] }
}
```

## Iniciar sesión

`POST /login`. Campos: `email` y `password` (obligatorios), `device_name` (opcional, para identificar el token).

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@contentai-pyme.local","password":"TU_CONTRASEÑA","device_name":"postman"}'
```

```json
{
  "token": "1|xxxxxxxxxxxxxxxx",
  "token_type": "Bearer",
  "expires_at": "2027-01-01T22:56:27-05:00",
  "user": {
    "id": 2, "name": "Gestor TecnoBarrio", "email": "demo@contentai-pyme.local", "role": "pyme_manager",
    "company": { "id": 1, "business_name": "TecnoBarrio" }
  }
}
```

El token se muestra una sola vez. Los ejemplos siguientes lo leen de la variable `TOKEN`.

## Catálogo

| Campo | Tipo | Regla |
|---|---|---|
| `item_type` | texto | Obligatorio: `product` o `service` |
| `name` | texto | Obligatorio, máximo 180 caracteres |
| `category` | texto | Obligatorio, máximo 120 |
| `description`, `features`, `benefits` | texto | Obligatorios, máximo 2000 cada uno |
| `restricted_terms` | texto | Opcional, máximo 1000. Afirmaciones que la IA debe evitar |
| `price_reference` | texto | Opcional, máximo 100 |
| `target_audience_id` | entero | Opcional; debe ser un público de tu empresa |
| `is_active` | booleano | Opcional; `true` al crear, y sin cambios al actualizar si se omite |

```bash
curl -X POST http://localhost:8000/api/v1/catalogo \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"item_type":"service","name":"Instalación de redes","category":"Redes","description":"Cableado de red para locales pequeños","features":"Cable UTP y configuración del router","benefits":"Conexión estable en todo el local"}'
```

Responde 201 con el registro dentro de `data`. `PUT /catalogo/{id}` recibe los mismos campos, y los obligatorios se envían siempre.

`DELETE /catalogo/{id}` responde 204 si eliminó el registro. Si ya se usó para generar contenido, lo desactiva para no perder la trazabilidad y responde 200 con el registro y un `message`.

## Generar contenido

Consulta primero `GET /opciones` para obtener los ids de tu empresa.

| Campo | Tipo | Regla |
|---|---|---|
| `catalog_item_id` | entero | Obligatorio; producto o servicio activo |
| `target_audience_id` | entero | Obligatorio |
| `content_type_id` | entero | Obligatorio |
| `communication_channel_id` | entero | Opcional |
| `campaign_id` | entero | Opcional |
| `user_instruction` | texto | Obligatorio, de 10 a 1000 caracteres |
| `prompt_strategy` | texto | Obligatorio: `baseline_generic`, `structured_template` o `contextualized_pyme` |
| `experiment_case_code` | texto | Opcional. `CASO-01` a `CASO-12` están reservados para el estudio |

```bash
curl -X POST http://localhost:8000/api/v1/contenidos \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"catalog_item_id":1,"target_audience_id":1,"content_type_id":1,"communication_channel_id":2,"user_instruction":"Conseguir consultas por mantenimiento en enero","prompt_strategy":"contextualized_pyme"}'
```

Respuesta 201 de una llamada real a Gemini (el cuerpo del texto está recortado):

```json
{
  "data": {
    "id": 41,
    "status": "completed",
    "error_message": null,
    "prompt_strategy": "contextualized_pyme",
    "user_instruction": "Conseguir consultas por mantenimiento en enero",
    "experiment_case_code": null,
    "catalog_item": { "id": 1, "name": "Mantenimiento preventivo de computadoras" },
    "content_type": { "id": 1, "name": "Publicaciones para redes sociales" },
    "communication_channel": { "id": 2, "name": "Facebook Comercial" },
    "llm_model": "gemini-3.5-flash-lite",
    "response_time_ms": 3108,
    "prompt_tokens": 797,
    "completion_tokens": 202,
    "created_at": "2026-12-25T22:56:28-05:00",
    "versions": [
      {
        "id": 37,
        "version_number": 1,
        "origin": "ai_generated",
        "review_status": "generated",
        "title": "Empieza enero con tu equipo al día y evita paralizar tu negocio en Chimbote",
        "body": "Empezar el año con computadoras lentas o fallas por acumulación de polvo puede costarte ventas valiosas…",
        "call_to_action": "Escríbenos por WhatsApp",
        "hashtags": "#TecnoBarrio #MantenimientoPreventivo #TuEquipoAlDia #SoporteTecnicoChimbote #NegociosChimbote"
      }
    ]
  }
}
```

## Resultados del estudio

`GET /resultados` devuelve los mismos datos que el panel web: solo los 12 casos del estudio con la versión actual del prompt. El gestor PYME ve los casos de su empresa.

- `cases`: número de casos incluidos.
- `strategies`: un objeto por estrategia, con las solicitudes (`requests`, `completed`, `failed`), los promedios de tiempo y tokens (`avg_ms`, `avg_prompt_tokens`, `avg_completion_tokens`) y la evaluación (`evaluations`, `brand`, `audience`, `clarity`, `cta`, `overall`, `needs_correction`, `useful`).
- Las notas van de 1 a 5, y `needs_correction` y `useful` son proporciones de 0 a 1. Si no hay evaluaciones, valen `null`.
