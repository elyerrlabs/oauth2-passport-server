## Server Configuration

Before integrating the Device Authorization Flow, you must register your application as an OAuth client on the Oauth2 Passport server.

### 1. Register your application

Open the Oauth2 Passport server administration panel:

**Client registration URL admin:**  
https://server.domain.com/admin/clients

**Developer client registration URL:**
https://server.domain.com/oauth/clients

Create a new OAuth client and configure it as a **Public Client**.

**Security restriction:** Device Authorization Flow only supports Public Clients. Confidential clients and client secrets are disabled and cannot be used with this flow.

This restriction prevents applications running on devices with limited input capabilities, such as TVs, consoles, CLI applications, and IoT devices, from depending on credentials they cannot securely protect.

After registration, copy the generated `client_id`. Your application will need it to request device authorization.

### 2. Server domain and endpoints

The authorization server domain is:

`https://server.domain.com`

Your application will communicate with the following endpoints:

| Purpose | Method | Endpoint |
|---|---|---|
| Request a device code | POST | `https://server.domain.com/api/oauth/device/code` |
| Display the user verification page | GET | `https://server.domain.com/oauth/device` |
| Obtain the access token | POST | `https://server.domain.com/api/oauth/token` |

**Important:** The device-code endpoint and token endpoint are two separate requests. Your application must use each endpoint for its specific purpose.

### 3. Request a device code

From your application, send a POST request to:

`https://server.domain.com/api/oauth/device/code`

Include the following parameters:

| Parameter | Required | Description |
|---|---|---|
| `client_id` | Yes | The client identifier generated when you registered your application. |
| `scope` | No | The permissions your application is requesting, separated by spaces. For example: `openid profile email`. |

Example using cURL:

```bash
curl -X POST https://server.domain.com/api/oauth/device/code \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "client_id=YOUR_CLIENT_ID" \
  -d "scope=openid profile email"
```

Replace `YOUR_CLIENT_ID` with the actual identifier generated during client registration.

The server will return a response similar to:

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

Your application must:

1. Store the `device_code` securely for the token request.
2. Display the `user_code` to the user.
3. Open or display the `verification_uri` so the user can authorize the application.
4. Optionally use `verification_uri_complete` to open the verification page with the code already filled in.
5. Use `interval` to determine how frequently the application should poll the token endpoint.
6. Stop the authorization process when `expires_in` is reached.

### 4. User authorization

The user must open the verification URL in a browser, sign in to their Oauth2 Passport server account, and enter the displayed user code if it was not already provided in the URL.

The user will then review the requested permissions and approve or deny the application.

The device application does not receive the authorization result directly from the browser. It discovers the result by polling the token endpoint.

### 5. Obtain the Bearer access token

After requesting the device code, your application must periodically send a POST request to:

`https://server.domain.com/api/oauth/token`

Include these parameters:

| Parameter | Required | Description |
|---|---|---|
| `grant_type` | Yes | Must be `urn:ietf:params:oauth:grant-type:device_code`. |
| `device_code` | Yes | The `device_code` returned by the device authorization endpoint. Do not use the `user_code` here. |
| `client_id` | Yes | The identifier of your registered Public Client. |

**No `client_secret` is required or accepted for this Device Flow configuration.**

Example:

```bash
curl -X POST https://server.domain.com/api/oauth/token \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=urn:ietf:params:oauth:grant-type:device_code" \
  -d "device_code=YOUR_DEVICE_CODE" \
  -d "client_id=YOUR_CLIENT_ID"
```

If authorization is successful, the server will return an OAuth token response similar to:

```json
{
  "token_type": "Bearer",
  "expires_in": 31536000,
  "access_token": "YOUR_ACCESS_TOKEN",
  "refresh_token": "YOUR_REFRESH_TOKEN"
}
```

Your application can now use the access token to access protected API resources:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

### 6. Polling responses

While waiting for the user to authorize the application, the token endpoint may return these errors:

| Error | Description | Application behavior |
|---|---|---|
| `authorization_pending` | The user has not completed authorization. | Continue polling at the specified interval. |
| `slow_down` | The application is polling too frequently. | Increase the polling interval by at least 5 seconds. |
| `access_denied` | The user denied authorization. | Stop the authorization process. |
| `expired_token` | The device code has expired. | Stop and restart the authorization process. |
| `invalid_grant` | The submitted authorization grant is invalid. | Stop and handle the error. |

### Endpoint summary

| Step | Request destination | What your application sends |
|---|---|---|
| 1. Register client | `https://server.domain.com/admin/clients` | Register the application as a Public Client. |
| 2. Request device code | `POST /api/oauth/device/code` | `client_id` and optional `scope`. |
| 3. User authorization | `GET /oauth/device` | The user opens the verification URL and approves or denies the request. |
| 4. Obtain tokens | `POST /api/oauth/token` | `grant_type`, `device_code`, and `client_id`. |
| 5. Access protected resources | Your API endpoint | `Authorization: Bearer ACCESS_TOKEN`. |

### Security considerations

- Device Authorization Flow only supports Public Clients. Confidential clients and client secrets are disabled for this flow.
- Never expose or log the `device_code`, access token, or refresh token.
- The `user_code` is intended to be displayed to the user.
- Store tokens securely and protect them from unauthorized access.
- Use HTTPS and validate the server certificate.
- Respect the polling interval and device-code expiration.
- Only consider the application authorized after receiving a successful token response.