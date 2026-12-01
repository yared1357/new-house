# Security Review

## Google OAuth credentials in source control

- **Severity:** Medium
- **Confidence:** 9/10
- **Location:** `users/includes/google_config.php:6-7`
- **Finding:** The Google OAuth client ID and client secret were hardcoded in a tracked PHP configuration file. The secret was used by the OAuth callback during token exchange. The GitHub push for commit `e0c87d1994893bc93623e9260191bcf7a6dbf49b` was rejected by secret scanning.
- **Current status:** The OAuth UI, callback, handler, and credential config have been removed from the current application. The credential-bearing file was removed from the outgoing local Git history. The rewritten commits have not been pushed.

### Recommended actions

1. Revoke the exposed Google OAuth client secret in Google Cloud; treat it as compromised even though the current application no longer uses OAuth.
2. Push only after confirming the exposed credential has been revoked or rotated. Although the outgoing history no longer contains the credential file, the credential itself must still be treated as compromised.

Do not use a secret-scanning bypass as a substitute for revoking the credential and removing it from the outgoing history.
