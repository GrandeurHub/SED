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

## Inventory export

Inventory > Export Excel / Export PDF downloads the list with the filters and sorting currently applied.
Built in (no Composer package needed). Run `php artisan migrate` after updating: it renames Property Number to
Barcode Number and Assigned to to Accountable, and adds Co-Accountable. The old Supplier, Project and Description
columns stay in the database (their data is kept) but are no longer shown.

## Inventory conditions, accountables and sets

- Accountable is a fixed A-Z list in `config/sed.php` (`inventory.accountables`). Edit that list to add or remove people.
- Conditions: Serviceable, Unserviceable, Under Repair, For Repair. `php artisan migrate` maps old values:
  New / Good / Fair => Serviceable, Poor => For Repair.
- Status was removed from the form, table, filters and exports (the old column stays in the database).
- IT Equipment recorded with Unit = "Set" can list its parts (Power Supply, Monitor, ...) and assign each to a person.

## Service contractors and positions (Contracts / RFP)

- Contracts > Manage service contractors (Super Administrator and Administrator only) adds or removes service
  contractors (First Name, Middle Initial(s), Last Name, ID Number) and the Position list.
- The Contract and RFP upload forms pick the contractor and position from these dropdowns. Run `php artisan migrate`.
- Positions start empty: add the positions you need before using the Position dropdown.

## Project access, own contracts and profile

- Account Management > edit an account > **Project access** lets a Super Administrator choose which projects an
  Administrator or User can open. Super Administrators always see every project. `php artisan migrate` gives
  accounts that already exist access to all projects, so nothing changes until you narrow it down.
- A User only sees contracts and RFPs filed under their own account (accounts need an ID number to be chosen as a contractor).
- My Profile shows the ID number and current position from the account's latest contract.
- Contract list headers (Service Contractor, ID Number, Position, Year, Contract period, Size, Added, By) sort the list when clicked.

## Paging, map and restoring contracts

- Inventory and Contracts lists show 10 rows by default; "Rows per page" switches to 20, 50 or 100.
- Inventory has a Last updated column (after Acquired) and a Map button that shows the SED property map with a Download map button.
  The image is `public/images/sed-property-map.png`; replace the file to change the map.
- A deleted Contract or RFP keeps its file. The red Restore button under Add Contract / Add RFP lists the deleted files of that tab
  and brings them back (Super Administrator and Administrator). Run `php artisan migrate` after updating.

## Legal type, Proposal / Reports titles, account order

- Legal tab: adding a file asks for the Type of Document (MOA, LOA or MOU); the list shows it in a Type of Document column.
  Legal files added earlier have no type. Run `php artisan migrate`.
- Proposal and Reports tabs: adding a file asks for a Title (one file at a time, like PPMP).
- Account Management is listed by role by default: Super Administrator, then Administrator, then User.

## Position in the sidebar, editing the position, sharper profile photos

- Sidebar, under the name: a User sees their position (from the latest contract); a Super Administrator or Administrator sees
  the position then the role, e.g. "Computer Programmer I | Super Administrator". Run `php artisan migrate` (adds users.position).
- An account with no uploaded contract (for example an Administrator) has its position set by hand: Super Administrators and
  Administrators on My Profile (their own), Super Administrators also in Account Management. The dropdown lists the positions
  encoded under Settings > Add Position. With an uploaded contract, the latest contract's position is used.
- Profile photos are stored as a clean 512 px square (turned upright, cropped, resampled in steps and lightly sharpened) with
  96 px and 256 px copies for small and large displays. This needs PHP's GD extension (`extension=gd` in php.ini, normally
  already on in XAMPP); without it photos are stored as uploaded, like before. Photos uploaded earlier get their smaller
  copies the first time they are shown.

## Photo crop, password rule, About page

- Choosing a profile photo (My Profile camera icon, or the photo box when creating/editing an account) opens a crop window: drag to
  move, use the slider or mouse wheel to zoom, then confirm. Only the cropped square is uploaded. No library or internet needed.
- In Account Management the *Profile photo* box shows the account's current photo, with **Choose / Change photo** (opens the crop
  window above the form) and **Remove photo**. The change is saved with the account when you press Save. Super Administrators can do
  this for every account; Administrators for every account except Super Administrators.
- Passwords (new accounts and password changes): at least 8 characters with uppercase and lowercase letters, a number and a
  special symbol.
- The About page was updated to describe the current system.
