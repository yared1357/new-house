# php-latest-housing

## Run locally

1. Start Apache and MySQL in XAMPP.
2. Import `rents.sql` into phpMyAdmin. The project database connection is configured in `admin/includes/db.php` for the local `rents` database.
3. Open `http://localhost/house/`.

## Company-only launch mode

The public site is currently configured for one real-estate company. Visitors can browse company-managed listings and contact the company. Public user registration, user login, Google sign-in, and user property submissions are paused; direct requests to the old user portal routes return to the homepage. User records and user-owned listings are retained, but user-owned listings are hidden from the public catalog.

Manage company listings through the private admin area at `http://localhost/house/admin/login.php`. The first admin account (`admins.id = 1`, phone `0926862255`) is the super admin. The super admin can create, activate/deactivate, delete, and reset passwords for regular admins at `admin/manage_admins.php`. Creating an admin requires a full name, phone number, and a password set by the super admin (minimum 4 characters); email is optional. The phone number is also the login name. New admins must replace the initial password with a new password of at least 4 characters on first login. Password resets generate a temporary password shown once, and the admin must change it at first login. Super admins can configure the public website name, uploaded logo, and header/footer colors at `admin/website_branding.php`; manage multiple footer addresses at `admin/office_addresses.php`; and manage footer social accounts (add, edit, and delete) at `admin/social_links.php`. Social links use a platform selector (Facebook, Instagram, X, LinkedIn, YouTube, TikTok, WhatsApp, Telegram, Snapchat, and Pinterest); selecting a platform automatically displays its matching footer icon. Footer addresses display as a vertical list with separate labels. The public home page displays both the uploaded logo and site name; when no logo is uploaded, it displays the site's first letter with its name. The configured logo and site name are also shown on the admin login page and throughout the admin sidebar. The web server needs write permission to `assets/uploads/site-branding` for logo uploads. The admin dashboard and inventory only show listings with no user owner; actions there cannot alter user-owned records. Public user management is paused, and its route redirects to the admin dashboard. Company listings created by an admin are available on the public site.

For an existing database imported from a schema that does not yet include admin roles, run the applicable migrations in `sql_updates.sql` once. Skip schema migrations already included in a fresh import of the updated `rents.sql`. The admin migration promotes admin record 1 and sets its phone to `0926862255`; it adds unique username and phone constraints, so resolve any existing duplicate admin usernames or phone numbers before running it. The footer address and social profile columns are also added there for existing installations.

The existing user accounts and authentication implementation are retained for a future multi-user version. Re-enable the user portal and configure OAuth only when that platform mode is intentionally restored.

Property image uploads require the web server account to be able to write to `assets/images` and `assets/images/gallery`. Keep each image under 10 MB. Upload failures are shown on the property form instead of silently publishing a listing with a missing image.
# new-house
