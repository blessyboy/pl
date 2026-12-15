# Property Library

Custom PHP and MySQL property platform. The first development slice provides a public property catalogue and a staff CMS for managing listings.

## Requirements

- PHP 8.3+ with PDO MySQL, mbstring, and iconv enabled
- MySQL 8.0+
- Apache with `mod_rewrite`, or a web server configured to route requests to `public/index.php`

Bootstrap CSS is pinned and loaded from jsDelivr with Subresource Integrity. For deployments requiring offline or self-hosted assets, vendor the pinned release locally.

## Local setup

1. Create a MySQL database and import `database/schema.sql`.
2. Set environment variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_ENV` (`development` or `production`), and a long random `APP_SECRET` in every environment.
3. Point the web server document root at `public/` and enable HTTPS.
4. Create the first administrator from the project root:

   ```sh
   php bin/create-admin.php admin@example.com
   ```

   Set `PL_ADMIN_PASSWORD` in the current terminal environment before running this command on Windows. On POSIX systems it prompts without echoing. The command removes the variable from its process environment after reading it.
5. Start the built-in development server if needed:

   ```sh
   php -S 127.0.0.1:8080 -t public public/index.php
   ```

The CMS is available at `/admin/login`. Public visitors can browse published properties at `/` and `/property/{slug}`.

## First module scope

- Staff login and logout, CSRF protection, secure sessions, and role checks
- Create, edit, publish, draft, feature, and archive properties
- Public listing catalogue with keyword, transaction, type, location, and price filters
- Listing detail pages and structured property enquiries
- MySQL-backed users, listings, media metadata, and enquiries

Property images, floor plans, video, virtual tours, packages, invoices, transaction history, agent/handyman directories, public user accounts, email delivery, and WordPress import are follow-on work. The schema reserves property-media and enquiry entities; upload and notification workflows are not implemented in this slice.

## Operational notes

- Seed the administrator through the CLI only; do not use a public setup page.
- Configure a least-privilege MySQL account and keep credentials in deployment secrets.
- Configure HTTPS, backups, log retention, and rate limiting before production launch.
- Do not import legacy listings until their authorship, field mapping, and data quality have been reviewed.
