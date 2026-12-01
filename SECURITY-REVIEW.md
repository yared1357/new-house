# Security Review

## Google OAuth credentials in source control

- **Severity:** Medium
- **Confidence:** 9/10
- **Location:** `users/includes/google_config.php:6-7`
- **Finding:** The Google OAuth client ID and client secret are hardcoded in a tracked PHP configuration file. The client secret is used by the OAuth callback during token exchange. The GitHub push for commit `e0c87d1994893bc93623e9260191bcf7a6dbf49b` was rejected by secret scanning.

### Recommended actions

1. Revoke or rotate the exposed Google OAuth client secret in Google Cloud; treat it as compromised.
2. Load the client ID, client secret, and redirect URI from environment variables or another deployment-managed configuration source outside version control.
3. Remove the credential-bearing change from the outgoing Git history before retrying the push. A later source change alone does not remove credentials from an earlier commit.
4. Configure the OAuth redirect URI to match the deployed callback URL when OAuth is enabled.

Do not use a secret-scanning bypass as a substitute for rotating the credential and removing it from the outgoing history.
