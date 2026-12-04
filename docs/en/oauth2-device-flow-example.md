## 7. Python Integration Example

This example demonstrates how to obtain an OAuth 2.0 Bearer access token using Python.

### Requirements

Install the required dependencies:

```bash
pip install requests
```

### Python implementation

Create a file named `device_flow.py`:

```python
import time
import requests
import webbrowser

# Authorization server configuration
ISSUER = "https://server.domain.com"

DEVICE_ENDPOINT = f"{ISSUER}/api/oauth/device/code"
TOKEN_ENDPOINT = f"{ISSUER}/api/oauth/token"

# Replace with the client ID generated during registration
CLIENT_ID = "YOUR_CLIENT_ID"

# Permissions requested by the application
SCOPES = "openid profile email"

#
# Verify SSL certificates (set to False for self-signed certificates)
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
        # Step 1: Request a device code
        device = request_device_code()

        device_code = device["device_code"]
        user_code = device["user_code"]
        verification_uri = device["verification_uri"]
        interval = device.get("interval", 5)
        expires_in = device["expires_in"]

        # Step 2: Display authorization instructions
        print("\nDevice Authorization")
        print("-------------------")
        print(f"User Code: {user_code}")
        print(f"Verification URL: {verification_uri}")
        print(f"Expires in: {expires_in} seconds")

        # Step 3: Open the browser
        complete_uri = device.get(
            "verification_uri_complete",
            verification_uri,
        )

        webbrowser.open(complete_uri)

        print("\nWaiting for user authorization...")

        # Step 4: Poll the token endpoint
        token = request_access_token(
            device_code,
            interval,
            expires_in,
        )

        # Step 5: Display the access token
        print("\nAuthorization successful!")
        print("-------------------------")
        print(f"Token Type: {token['token_type']}")
        print(f"Expires In: {token['expires_in']} seconds")
        print(f"Access Token: {token['access_token']}")

        # Store the refresh token securely if provided.
        if "refresh_token" in token:
            print("Refresh Token: Received")

    except requests.RequestException as error:
        print(f"HTTP request failed: {error}")

    except (RuntimeError, TimeoutError) as error:
        print(f"Authorization error: {error}")


if __name__ == "__main__":
    main()
```

### Run the application

Replace `YOUR_CLIENT_ID` with the identifier generated in the Elyerr administration panel.

Execute:

```bash
python device_flow.py
```

The application will:

1. Request a device code from Elyerr.
2. Display the user code and verification URL.
3. Open the browser so the user can authorize the application.
4. Poll the token endpoint while waiting for authorization.
5. Receive the Bearer access token after approval.

### Use the access token

Once obtained, the access token can authenticate requests to protected API endpoints:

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

Replace `/api/user` with an actual protected endpoint available in your application.

**Important:** This example uses a Public Client. No `client_secret` is sent or required. In production, store access and refresh tokens securely, avoid printing them to logs, and keep TLS certificate verification enabled.
