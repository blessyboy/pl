# Local setup with WAMP Server

Use WAMP for local development only. It is not the production deployment target.

## 1. Check the WAMP PHP version and extensions

Use a PHP 8.3 or later build in WAMP. Enable `pdo_mysql`, `mbstring`, `iconv`, `fileinfo`, `gd` with WebP support, and `exif` for the selected PHP version. Check both the WAMP Apache PHP configuration and the PHP CLI configuration; the CLI is used to create the first CMS administrator.

For media uploads, set `upload_max_filesize=8M`, `post_max_size=128M`, and `max_file_uploads=50` in the active PHP configuration. Restart the PHP/Apache service after changing `php.ini`. For the built-in server, start PHP with `-d upload_max_filesize=8M -d post_max_size=128M -d max_file_uploads=50` before the `-S` option.

Enable Apache `mod_rewrite` from the WAMP menu. Restart Apache after changing modules or virtual hosts.

## 2. Create and import the database

Once WAMP's tray icon is green, open phpMyAdmin from the WAMP homepage and import `database/schema.sql`. It creates the `property_library` database and its initial tables.

When updating an existing local database, import any not-yet-applied SQL files from `database/migrations/` in numeric order. Each migration is intended to run once; do not re-import `database/schema.sql` into an existing database.

Create a local user named `pl_local` with host `127.0.0.1` and a strong local password. Grant only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on the `property_library` database. The administrator setup script uses this same account to add the first staff user. Avoid using the production database account, and keep the local database password out of Git.

## 3. Add a local Apache virtual host

Add a virtual host in WAMP's Apache `httpd-vhosts.conf`. Replace the project path if your checkout is elsewhere. Database credentials and `APP_SECRET` are loaded from the ignored `.env` file.

```apache
<VirtualHost *:80>
    ServerName propertylibrary.local
    DocumentRoot "C:/Users/User/Desktop/My Projects/pl/public"

    <Directory "C:/Users/User/Desktop/My Projects/pl/public">
        Options FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Add `127.0.0.1 propertylibrary.local` to the Windows hosts file, then restart WAMP. Browse to `http://propertylibrary.local/`. Keep the virtual host local only; production must use HTTPS.

Create the project-root `.env` file from `.env.example`. Use `APP_ENV=development`, generate a unique `APP_SECRET` (at least 32 random characters), and set `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=property_library`, `DB_USER=pl_local`, and your local database password.

## 4. Create a CMS administrator

Open PowerShell in the project directory and run the setup helper. It finds the newest WAMP PHP 8.3+ CLI, prompts for both passwords without echoing them, and removes the temporary environment variables when it finishes:

```powershell
.\bin\create-admin.ps1 -Email 'you@example.com'
```

If WAMP is installed outside `C:\wamp64`, pass its root with `-WampRoot`. If auto-detection selects the wrong PHP build, pass the desired executable with `-PhpExePath`. Set other local database values using `-DatabaseHost`, `-DatabasePort`, `-DatabaseName`, and `-DatabaseUser` as needed. Apache is configured to use PHP 8.5.13; the CLI helper selects the newest installed PHP 8.3+ version by default. Both versions need PDO MySQL enabled.

Then sign in at `http://propertylibrary.local/admin/login`.

## Troubleshooting

- **Database connection error:** Confirm the MySQL service is running and the CLI and Apache environment variables match the database user and schema.
- **404 on property URLs:** Confirm `mod_rewrite` is enabled and the virtual host allows `.htaccess` overrides.
- **Missing PHP functions:** Enable `pdo_mysql`, `mbstring`, `iconv`, `fileinfo`, `gd`, and `exif` for the active WAMP PHP version, then restart Apache. Confirm the CLI PHP configuration also has them enabled.
- **Apache returns 403:** Confirm the `<Directory>` path exactly matches the `public/` directory and `Require local` is used only for this local environment.
