# Google OAuth connection

The corporate CMS candidate already included Google Search Console and GA4
read-only report adapters. Those adapters formerly depended on the server-only
`GOOGLE_REPORT_TOKEN`. The admin-managed OAuth connection now supplies their
access token and refreshes it server-side. The legacy token remains available as
a compatibility fallback. YouTube's existing `YOUTUBE_API_KEY` remains preferred
and unchanged; when it is unset, the collector can use this connection's
YouTube read-only token.

## Authorized callback URLs

Register the selected environment's exact callback URI in the confidential
Google OAuth client:

- Production: `https://api.meritlives.com/auth/google/callback`
- Local: `http://127.0.0.1:8000/auth/google/callback`

The production URI is listed for Google Cloud configuration only. This change
does not configure, access, or deploy production.

## Local configuration

Set the following in the candidate backend's untracked `.env` file:

```env
GOOGLE_OAUTH_CLIENT_ID=your-client-id
GOOGLE_OAUTH_CLIENT_SECRET=your-client-secret
GOOGLE_OAUTH_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
GOOGLE_OAUTH_ENABLED=true
```

Run the backend migrations locally, then sign in to the Filament admin as a user
with the `admin` or `super_admin` role and `manage_settings` permission. Open
SEO & Analytics and select **Connect Google**. The connection requests these
scopes:

- `https://www.googleapis.com/auth/webmasters.readonly`
- `https://www.googleapis.com/auth/analytics.readonly`

These two reporting scopes are the only scopes required for an SEO connection.
YouTube authorization is optional: use **Connect YouTube read-only (optional)**
to add `https://www.googleapis.com/auth/youtube.readonly`. Without it, YouTube
collection continues to use `YOUTUBE_API_KEY`; a reporting-only connection is
never used as a YouTube credential.

OAuth state is one-use and expires after ten minutes. Authorization uses PKCE
S256 and asks Google for offline consent. Access and refresh tokens are stored
only in the backend database using Laravel encrypted casts; `APP_KEY` must be
kept private and stable. Refresh token rotation is saved when Google returns a
replacement. The status endpoint omits all token values:
`GET /auth/google/status`. Connection, status and disconnect routes require the
same administrator authorization as SEO & Analytics.

Use **Revoke Google connection** to ask Google to revoke the refresh grant and
delete local credentials. Local credentials are deleted even if Google's
revocation endpoint cannot be reached. Search Console sitemap submission still
uses its separately configured write-capable `GSC_SUBMIT_TOKEN`; this OAuth
connection does not request or grant sitemap write access.
