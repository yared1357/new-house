# php-latest-housing

## Run locally

1. Start Apache and MySQL in XAMPP.
2. Import `rents.sql` into phpMyAdmin. The project database connection is configured in `admin/includes/db.php` for the local `rents` database.
3. Open `http://localhost/house/`.

## Company-only launch mode

The public site is configured for one real-estate company. Visitors can browse company-managed listings and contact the company. User registration and user-owned property listings are not supported.

Manage company listings through the private admin area at `http://localhost/house/admin/login.php`. The first admin account (`admins.id = 1`, phone `0926862255`) is the super admin. The super admin can create, activate/deactivate, delete, and reset passwords for regular admins at `admin/manage_admins.php`. Creating an admin requires a full name, phone number, and a password set by the super admin (minimum 4 characters); email is optional. The phone number is also the login name. New admins must replace the initial password with a new password of at least 4 characters on first login. Password resets generate a temporary password shown once, and the admin must change it at first login. Super admins can configure the public website name, uploaded logo, and header/footer colors at `admin/website_branding.php`; edit the homepage About title and description, manage up to four About images in a carousel, add arbitrary titled content cards, and manage multiple leadership profiles (CEO, co-founder, or any custom role) at `admin/about.php`. The About image carousel displays the full images without cropping; uploads accept PNG, JPEG, or WebP up to 10 MB each. The cards and profile sections expand and collapse when clicked, and titles and descriptions support Amharic and other UTF-8 text. Leadership photo uploads accept PNG, JPEG, or WebP up to 5 MB. The admin can also manage multiple footer addresses at `admin/office_addresses.php` and footer social accounts (add, edit, and delete) at `admin/social_links.php`. Social links use a platform selector (Facebook, Instagram, X, LinkedIn, YouTube, TikTok, WhatsApp, Telegram, Snapchat, and Pinterest); selecting a platform automatically displays its matching footer icon. Footer addresses display as a vertical list with separate labels. The public home page displays both the uploaded logo and site name; when no logo is uploaded, it displays the site's first letter with its name. The configured logo and site name are also shown on the admin login page and throughout the admin sidebar. The web server needs write permission to `assets/uploads/site-branding` and `assets/uploads/about` for image uploads. Company listings created by an admin are available on the public site.

For an existing database imported from a schema that does not yet include admin roles, run the applicable admin, footer, and About section migrations in `sql_updates.sql` once. The About section migration creates the custom-card, About image, and leadership tables, seeds the image gallery from the current About image, and transfers any existing Vision/Mission/Values and CEO data into the flexible tables. Skip changes already included in a fresh import of `rents.sql`. The admin migration promotes admin record 1 and sets its phone to `0926862255`; it adds unique username and phone constraints, so resolve any existing duplicate admin usernames or phone numbers before running it.

Google OAuth integration and its credentials have been removed from the current application.

Property image uploads require the web server account to be able to write to `assets/images` and `assets/images/gallery`. Keep each image under 10 MB. Upload failures are shown on the property form instead of silently publishing a listing with a missing image.
# new-house
