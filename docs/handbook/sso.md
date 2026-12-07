# Single sign-on (OpenID Connect)

The `moothold/auth-oidc` extension lets members log in with an existing account from an identity provider (IdP) that
speaks OpenID Connect: Keycloak, Authentik, Authelia, Zitadel, Microsoft Entra ID (Azure AD), Google Workspace,
GitLab and many others. Local accounts keep working, so an administrator can always log in even if the IdP is down.

!!! note "Existing accounts are never taken over"
    A login through the identity provider is never attached to an existing Moothold account just because the email
    address matches. If the address already belongs to a local account, or the IdP does not mark it as verified,
    the new account is created without an email address. Linking an existing local account to SSO from the
    member's profile is planned.

## How it works

Moothold uses the Authorization Code flow with PKCE (S256), a random `state` and `nonce`, and checks the ID token's
signature against the IdP's published keys (RS256), as well as its issuer, audience and expiry. Tokens signed with
`alg=none`, a wrong key, for another client or after their expiry are rejected.

## 1. Install the extension

```bash
curl -sO https://syntax-xxx.github.io/moothold-extensions/registry.pub
php bin/moothold ext install moothold/auth-oidc \
    --registry https://syntax-xxx.github.io/moothold-extensions/index.json --registry-key registry.pub
```

## 2. Register Moothold at your identity provider

Create a new OIDC client (sometimes called "application" or "relying party") with these values:

| Setting | Value |
|---|---|
| Client type | Confidential (with client secret) |
| Grant type / flow | Authorization Code |
| Redirect URI | `https://forum.example.org/auth/oidc/<slug>/callback` |
| Scopes | `openid profile email` |
| PKCE | S256 (allowed or required) |

`<slug>` is a short name you choose for this provider, for example `keycloak` or `company`. It appears in the URLs.

## 3. Add the provider to Moothold

```bash
php bin/moothold oidc add --slug company \
    --issuer https://login.example.org/realms/company \
    --client-id moothold-forum \
    --client-secret 'the-secret-from-your-idp' \
    --auto-create
```

| Option | Meaning |
|---|---|
| `--slug` | Short name used in the URLs (`/auth/oidc/company`) |
| `--issuer` | The issuer URL. Moothold reads `<issuer>/.well-known/openid-configuration` |
| `--client-id`, `--client-secret` | From the client you created in step 2 |
| `--auto-create` | Create an Moothold account on the first login |
| `--sso-only` | Stored with the provider; meant to hide the password form for members. Hides the password form on `/login` for members and rejects local password login for non-admins; admins sign in at `/login?local=1` |

The login page now shows a **Log in with company** button.

## Usernames

On the first login Moothold takes the username from the `preferred_username` claim, then the name, and otherwise
generates one. Characters other than letters, digits, `-` and `_` are replaced, and a number is appended if the name
is taken.

## Troubleshooting

- **"Invalid redirect URI" at the IdP**: the redirect URI must match exactly, including `https` and the slug.
- **Login loops back to the login page**: the forum must be reached over the same host name it uses in the redirect
  URI, otherwise the session cookie is not sent back.
- **"Invalid token"**: check that the server's clock is correct; expired tokens are refused.
