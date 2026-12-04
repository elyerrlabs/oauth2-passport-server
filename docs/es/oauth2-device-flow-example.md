## Ejemplo de integración con Python

Este ejemplo muestra cómo obtener un token de acceso Bearer de OAuth 2.0 usando Python.

### Requisitos

Instala la dependencia necesaria:

```bash
pip install requests
```

### Implementación en Python

Crea un archivo llamado `device_flow.py`:

```python
import time
import requests
import webbrowser

# Configuración del servidor de autorización
ISSUER = "https://server.domain.com"

DEVICE_ENDPOINT = f"{ISSUER}/api/oauth/device/code"
TOKEN_ENDPOINT = f"{ISSUER}/api/oauth/token"

# Reemplaza por el ID de cliente generado durante el registro
CLIENT_ID = "YOUR_CLIENT_ID"

# Permisos solicitados por la aplicación
SCOPES = "openid profile email"

#
# Verifica los certificados SSL (usa False para certificados autofirmados)
VERIFY_SSL = False  

def request_device_code():
    response = requests.post(
        DEVICE_ENDPOINT,
        data={
            "client_id": CLIENT_ID,
            "scope": SCOPES,
        },
        timeout=15,
        verify=VERIFY_SSL
    )

    response.raise_for_status()
    return response.json()


def request_access_token(device_code, interval, expires_in):
    start_time = time.monotonic()

    while time.monotonic() - start_time < expires_in:
        response = requests.post(
            TOKEN_ENDPOINT,
            data={
                "grant_type": "urn:ietf:params:oauth:grant-type:device_code",
                "device_code": device_code,
                "client_id": CLIENT_ID,
            },
            timeout=15,
            verify=VERIFY_SSL
        )

        data = response.json()

        if response.ok:
            return data

        error = data.get("error")

        if error == "authorization_pending":
            time.sleep(interval)
            continue

        if error == "slow_down":
            interval += 5
            time.sleep(interval)
            continue

        if error in ("access_denied", "expired_token"):
            raise RuntimeError(f"Authorization failed: {error}")

        response.raise_for_status()
        raise RuntimeError(f"OAuth error: {data}")

    raise TimeoutError("The device authorization request has expired.")


def main():
    try:
        # Paso 1: Solicita un código de dispositivo
        device = request_device_code()

        device_code = device["device_code"]
        user_code = device["user_code"]
        verification_uri = device["verification_uri"]
        interval = device.get("interval", 5)
        expires_in = device["expires_in"]

        # Paso 2: Muestra las instrucciones de autorización
        print("\nAutorización del dispositivo")
        print("-------------------")
        print(f"Código de usuario: {user_code}")
        print(f"URL de verificación: {verification_uri}")
        print(f"Expira en: {expires_in} segundos")

        # Paso 3: Abre el navegador
        complete_uri = device.get(
            "verification_uri_complete",
            verification_uri,
        )

        webbrowser.open(complete_uri)

        print("\nEsperando la autorización del usuario...")

        # Paso 4: Consulta el endpoint de tokens
        token = request_access_token(
            device_code,
            interval,
            expires_in,
        )

        # Paso 5: Muestra el token de acceso
        print("\n¡Autorización exitosa!")
        print("-------------------------")
        print(f"Tipo de token: {token['token_type']}")
        print(f"Expira en: {token['expires_in']} segundos")
        print(f"Token de acceso: {token['access_token']}")

        # Guarda de forma segura el token de actualización si está presente.
        if "refresh_token" in token:
            print("Token de actualización: recibido")

    except requests.RequestException as error:
        print(f"Error en la solicitud HTTP: {error}")

    except (RuntimeError, TimeoutError) as error:
        print(f"Error de autorización: {error}")


if __name__ == "__main__":
    main()
```

### Ejecuta la aplicación

Reemplaza `YOUR_CLIENT_ID` por el identificador generado en el panel de administración de Elyerr.

Ejecuta:

```bash
python device_flow.py
```

La aplicación:

1. Solicitará a Elyerr un código de dispositivo.
2. Mostrará el código de usuario y la URL de verificación.
3. Abrirá el navegador para que el usuario autorice la aplicación.
4. Consultará el endpoint de tokens mientras espera la autorización.
5. Recibirá el token de acceso Bearer después de la aprobación.

### Usa el token de acceso

Una vez obtenido, el token de acceso puede autenticar solicitudes a endpoints API protegidos:

```python
response = requests.get(
    "https://server.domain.com/api/user",
    headers={
        "Authorization": f"Bearer {token['access_token']}"
    },
    timeout=15,
)

print(response.status_code)
print(response.text)
```

Reemplaza `/api/user` por un endpoint protegido disponible en tu aplicación.

**Importante:** Este ejemplo usa un Cliente público. No se envía ni se requiere `client_secret`. En producción, guarda de forma segura los tokens de acceso y actualización, evita imprimirlos en logs y mantén habilitada la verificación de certificados TLS.
