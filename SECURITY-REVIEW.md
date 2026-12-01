# Security Review

## Google OAuth credentials in source control

- **Severity:** Medium
- **Confidence:** 9/10
- **Location:** `users/includes/google_config.php:6-7`
- **Finding:** The Google OAuth client ID and client secret were hardcoded in a tracked PHP configuration file. The secret was used by the OAuth callback during token exchange. The GitHub push for commit `e0c87d1994893bc93623e9260191bcf7a6dbf49b` was rejected by secret scanning.
- **Current status:** The OAuth UI, callback, handler, and credential config have been removed from the current application. The earlier commit still contains the credentials in Git history, so GitHub push protection will continue to reject a push that includes it.

### Recommended actions

1. Revoke the exposed Google OAuth client secret in Google Cloud; treat it as compromised even though the current application no longer uses OAuth.
2. Remove the credential-bearing change from the outgoing Git history before retrying the push. Removing the integration from the working tree does not remove credentials from an earlier commit.

Do not use a secret-scanning bypass as a substitute for revoking the credential and removing it from the outgoing history.
