# Property Library

Custom PHP and MySQL property platform. The first development slice provides a public property catalogue and a staff CMS for managing listings.

## Requirements

- PHP 8.3+ with PDO MySQL, mbstring, and iconv enabled
- MySQL 8.0+
- Apache with `mod_rewrite`, or a web server configured to route requests to `public/index.php`

Bootstrap CSS is pinned and loaded from jsDelivr with Subresource Integrity. For deployments requiring offline or self-hosted assets, vendor the pinned release locally.

## Local setup

For Windows/WAMP setup with a virtual-host example, see [docs/WAMP-SETUP.md](docs/WAMP-SETUP.md).

1. Create a MySQL database and import `database/schema.sql`.
   For an existing installation, apply each not-yet-run SQL file in `database/migrations/` once, in numeric order. Do not re-import the full schema into an existing database.
2. Set the configuration values `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_ENV` (`development` or `production`), and a long random `APP_SECRET`. For local development, put them in the git-ignored `.env` file; deployment environments can provide them as process variables.
3. Point the web server document root at `public/` and enable HTTPS.
4. Create the first administrator from the project root:

   ```sh
   php bin/create-admin.php admin@example.com
   ```

   Set `PL_ADMIN_PASSWORD` in the current terminal environment before running this command on Windows. On POSIX systems it prompts without echoing. The command removes the variable from its process environment after reading it.

   For WAMP on Windows, use the secure prompt helper described in [docs/WAMP-SETUP.md](docs/WAMP-SETUP.md).
5. Start the built-in development server if needed:

   ```sh
   php -d upload_max_filesize=8M -d post_max_size=128M -d max_file_uploads=50 -S 127.0.0.1:8080 -t public public/index.php
   ```

The CMS is available at `/admin/login`. Public visitors can browse published properties at `/` and `/property/{slug}`.

## First module scope

- Staff login and logout, CSRF protection, secure sessions, and role checks
- Shared responsive staff sidebar with property and enquiry navigation
- Media library for uploaded property pictures with a property-linked upload flow
- Light, dark, and system appearance preferences shared between public pages and the CMS
- Create, edit, publish, draft, feature, and archive properties
- Search and paginate the staff property list while keeping status filters
- Submit listings for review, record rejection feedback, and restrict publishing actions to administrators
- Private property change history with actor, timestamp, status transitions, and changed field names
- Preview listing details privately before publishing
- Public listing catalogue with keyword, transaction, type, location, and price filters, plus count-based pagination that preserves filters
- Listing detail pages and structured property enquiries
- MySQL-backed users, listings, media metadata, and enquiries

Property listing photos can be uploaded in JPEG, PNG, or WebP, normalized to WebP, assigned individual alt text, selected as the main photo, reordered, and displayed on public pages. Floor plans accept images or PDFs and appear with published listings; PDF attachments are staff-only. Listing enquiries are stored in the CMS and can be filtered and moved through new, in-progress, resolved, and spam statuses. Property change history records who changed a listing, when, its status transition, and changed field names; it does not retain prior field values. Property video, virtual tours, packages, invoices, transaction history, agent/handyman directories, public user accounts, email delivery, and WordPress import remain follow-on work.

Property records support garage size and repeatable label/value details, shown in private previews and public listing pages.

## Operational notes

- Seed the administrator through the CLI only; do not use a public setup page.
- Configure a least-privilege MySQL account and keep credentials in deployment secrets.
- Configure HTTPS, backups, log retention, and rate limiting before production launch.
- Theme preference is stored in browser `localStorage` under `pl-theme-preference`; it is shared across public and admin pages on the same browser and is not synchronized to other devices.
- Do not import legacy listings until their authorship, field mapping, and data quality have been reviewed.
