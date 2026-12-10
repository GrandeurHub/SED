# SED Management System — setup

Laravel 12 app (no Node build step needed — the UI uses plain CSS/JS in `public/`).

```bash
composer install            # already done if you kept vendor/
php artisan key:generate    # APP_KEY is empty in .env
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000

## Starter accounts (change these passwords right away)

| Role                | Email                  | Password       |
|---------------------|------------------------|----------------|
| Super Administrator | superadmin@sed.local   | ChangeMe123!   |
| Administrator       | admin@sed.local        | ChangeMe123!   |
| User                | user@sed.local         | ChangeMe123!   |

## Contract period

Contracts and RFPs now store a From and To date inside the entered year. Run `php artisan migrate` after updating.

## Inactive List

Deleting an account moves it to Account Management > Inactive List (soft delete). Administrators and Super Administrators can restore it. Run `php artisan migrate` after updating.

## Where things are

- Project codes, categories, contract types, inventory lists: `config/sed.php`
- Routes: `routes/web.php`
- Uploaded files are stored privately in `storage/app/private/documents` and are only served through logged-in routes.
- Large uploads: raise `upload_max_filesize` and `post_max_size` in php.ini (app limit is 20 MB per file, see `config/sed.php`).
- Word/Excel preview uses mammoth.js and SheetJS loaded from cdnjs (internet needed for those two). PDF preview is built into the browser. Old `.doc` files can be downloaded but not previewed.

Run tests: `php artisan test`
