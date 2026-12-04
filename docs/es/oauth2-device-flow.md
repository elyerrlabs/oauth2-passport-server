## Configuración del servidor

Antes de integrar el flujo de autorización de dispositivos, registra tu aplicación como cliente OAuth en el servidor Oauth2 Passport.

### 1. Registra tu aplicación

Abre el panel de administración del servidor Oauth2 Passport:

**URL de registro de clientes administrativos:**  
https://server.domain.com/admin/clients

**URL de registro de clientes de desarrollador:**
https://server.domain.com/oauth/clients

Crea un cliente OAuth y configúralo como **Cliente público**.

**Restricción de seguridad:** El flujo de autorización de dispositivos solo admite clientes públicos. Los clientes confidenciales y los secretos de cliente están deshabilitados y no se pueden usar con este flujo.

Esta restricción evita que aplicaciones ejecutadas en dispositivos con capacidades de entrada limitadas, como televisores, consolas, aplicaciones CLI y dispositivos IoT, dependan de credenciales que no pueden proteger de forma segura.

Después del registro, copia el `client_id` generado. Tu aplicación lo necesitará para solicitar la autorización del dispositivo.

### 2. Dominio y endpoints del servidor

El dominio del servidor de autorización es:

`https://server.domain.com`

Tu aplicación se comunicará con estos endpoints:

| Propósito | Método | Endpoint |
|---|---|---|
| Solicitar un código de dispositivo | POST | `https://server.domain.com/api/oauth/device/code` |
| Mostrar la página de verificación del usuario | GET | `https://server.domain.com/oauth/device` |
| Obtener el token de acceso | POST | `https://server.domain.com/api/oauth/token` |

**Importante:** El endpoint del código de dispositivo y el endpoint de tokens son solicitudes distintas. Tu aplicación debe usar cada endpoint para su propósito específico.

### 3. Solicita un código de dispositivo

Desde tu aplicación, envía una solicitud POST a:

`https://server.domain.com/api/oauth/device/code`

Incluye estos parámetros:

| Parámetro | Obligatorio | Descripción |
|---|---|---|
| `client_id` | Sí | Identificador de cliente generado al registrar la aplicación. |
| `scope` | No | Permisos solicitados por la aplicación, separados por espacios. Por ejemplo: `openid profile email`. |

Ejemplo con cURL:

```bash
curl -X POST https://server.domain.com/api/oauth/device/code \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "client_id=YOUR_CLIENT_ID" \
  -d "scope=openid profile email"
```

Reemplaza `YOUR_CLIENT_ID` por el identificador generado al registrar el cliente.

El servidor devolverá una respuesta similar a esta:

```json
{
  "device_code": "SERVER_GENERATED_DEVICE_CODE",
  "user_code": "ABCD1234",
  "verification_uri": "https://server.domain.com/oauth/device",
  "verification_uri_complete": "https://server.domain.com/oauth/device?user_code=ABCD1234",
  "expires_in": 600,
  "interval": 5
}
```

Tu aplicación debe:

1. Guardar de forma segura el `device_code` para solicitar el token.
2. Mostrar el `user_code` al usuario.
3. Abrir o mostrar `verification_uri` para que el usuario autorice la aplicación.
4. Opcionalmente, usar `verification_uri_complete` para abrir la página de verificación con el código ya completado.
5. Usar `interval` para determinar cada cuánto consultar el endpoint de tokens.
6. Detener el proceso de autorización cuando se alcance `expires_in`.

### 4. Autorización del usuario

El usuario debe abrir la URL de verificación en un navegador, iniciar sesión en su cuenta del servidor Oauth2 Passport e ingresar el código de usuario mostrado, si este no está incluido en la URL.

Después, el usuario revisará los permisos solicitados y aprobará o rechazará la aplicación.

La aplicación del dispositivo no recibe directamente el resultado de autorización del navegador. Lo obtiene consultando el endpoint de tokens.

### 5. Obtén el token de acceso Bearer

Después de solicitar el código de dispositivo, tu aplicación debe enviar periódicamente una solicitud POST a:

`https://server.domain.com/api/oauth/token`

Incluye estos parámetros:

| Parámetro | Obligatorio | Descripción |
|---|---|---|
| `grant_type` | Sí | Debe ser `urn:ietf:params:oauth:grant-type:device_code`. |
| `device_code` | Sí | El `device_code` devuelto por el endpoint de autorización de dispositivos. No uses aquí el `user_code`. |
| `client_id` | Sí | Identificador del Cliente público registrado. |

**Esta configuración del flujo de dispositivos no requiere ni acepta `client_secret`.**

Ejemplo:

```bash
curl -X POST https://server.domain.com/api/oauth/token \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=urn:ietf:params:oauth:grant-type:device_code" \
  -d "device_code=YOUR_DEVICE_CODE" \
  -d "client_id=YOUR_CLIENT_ID"
```

Si la autorización se realiza correctamente, el servidor devolverá una respuesta OAuth similar a esta:

```json
{
  "token_type": "Bearer",
  "expires_in": 31536000,
  "access_token": "YOUR_ACCESS_TOKEN",
  "refresh_token": "YOUR_REFRESH_TOKEN"
}
```

Ahora tu aplicación puede usar el token de acceso para acceder a recursos API protegidos:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

### 6. Respuestas durante la consulta

Mientras espera a que el usuario autorice la aplicación, el endpoint de tokens puede devolver estos errores:

| Error | Descripción | Comportamiento de la aplicación |
|---|---|---|
| `authorization_pending` | El usuario aún no ha completado la autorización. | Continúa consultando con el intervalo especificado. |
| `slow_down` | La aplicación consulta con demasiada frecuencia. | Aumenta el intervalo al menos 5 segundos. |
| `access_denied` | El usuario rechazó la autorización. | Detén el proceso de autorización. |
| `expired_token` | El código de dispositivo venció. | Detén y reinicia el proceso de autorización. |
| `invalid_grant` | La concesión de autorización enviada no es válida. | Detén el proceso y gestiona el error. |

### Resumen de endpoints

| Paso | Destino de la solicitud | Datos que envía la aplicación |
|---|---|---|
| 1. Registrar cliente | `https://server.domain.com/admin/clients` | Registrar la aplicación como Cliente público. |
| 2. Solicitar código de dispositivo | `POST /api/oauth/device/code` | `client_id` y `scope` opcional. |
| 3. Autorizar al usuario | `GET /oauth/device` | El usuario abre la URL de verificación y aprueba o rechaza la solicitud. |
| 4. Obtener tokens | `POST /api/oauth/token` | `grant_type`, `device_code` y `client_id`. |
| 5. Acceder a recursos protegidos | Endpoint de tu API | `Authorization: Bearer ACCESS_TOKEN`. |

### Consideraciones de seguridad

- El flujo de autorización de dispositivos solo admite clientes públicos. Los clientes confidenciales y los secretos de cliente están deshabilitados para este flujo.
- Nunca expongas ni registres en logs el `device_code`, el token de acceso ni el token de actualización.
- El `user_code` está destinado a mostrarse al usuario.
- Guarda los tokens de forma segura y protégelos contra accesos no autorizados.
- Usa HTTPS y valida el certificado del servidor.
- Respeta el intervalo de consulta y la expiración del código de dispositivo.
- Considera que la aplicación está autorizada solo después de recibir una respuesta de token satisfactoria.
