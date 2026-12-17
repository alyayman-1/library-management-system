# Library System - Phase 1 UI Prototype (Ali)

A PHP prototype of all pages, with a different menu for admin, librarian and member.
It uses sample data and session-only registered accounts (no live database connection yet), so every page works right away.

## Run it with XAMPP + VS Code

1. Install and open **XAMPP**, then click **Start** next to **Apache** (MySQL is not needed yet).
2. Copy the whole `library-management-system` folder into `C:\xampp\htdocs\`
   (result: `C:\xampp\htdocs\library-management-system\login.php`).
3. Open VS Code: **File > Open Folder...** and choose `C:\xampp\htdocs\library-management-system`.
4. In the browser go to: <http://localhost/library-management-system/>

> If port 80 is busy, change Apache's port in XAMPP (Config > httpd.conf) and use `http://localhost:8080/library-management-system/`.

## Demo accounts (password: `1234`)

| Role | Email |
|------|-------|
| admin | admin@library.test |
| librarian | librarian@library.test |
| member | member@library.test |
| library director | director@library.test |

Log out and log in with another account to see its menu. Accounts created through Register remain available only in the same browser session and disappear when that session expires or is cleared.

## Folder structure

```
library-management-system/
  index.php            starts here, goes to login
  login.php register.php logout.php
  dashboard.php        one file, 3 versions by role
  books.php book_form.php manage_users.php fines.php reports.php   (admin)
  checkout.php return.php reservations.php search.php interlibrary.php all_loans.php (librarian)
  my_loans.php renew.php my_account.php                            (member)
  includes/
    init.php           session, helpers, the 3 role menus
    data.php           sample data (replace with MySQL in phase 2)
    header.php footer.php   top bar + side menu, same on every page
  assets/style.css     all colors, fonts, buttons
  docs/phase1/ali/     page list, UI design note, screenshots  <-- hand in
```

## What to hand in (GitHub)

Put this in your branch, then open a Pull Request:

- `docs/phase1/ali/page_list.md`
- `docs/phase1/ali/ui_design_note.md`
- `docs/phase1/ali/screens/` (all PNGs)

The PHP files can go in the repo root or a `src/` folder; agree on this with the group.

## Optional MySQL setup

The PHP pages still use sample arrays. Importing the schema alone will not make changes persist.

1. Start MySQL in XAMPP and open phpMyAdmin.
2. Use a fresh instance or confirm that no existing database named `library_db` contains tables you need. The script creates tables and inserts sample rows and is intended for a first import only.
3. Select **Import**, choose [database/library_db.sql](database/library_db.sql), and run the import.
4. Select `library_db` and run `SHOW TABLES;`. Expect seven tables including `menu_items`.

For a database created before the Library Director role was added, run [database/migrations/20261217_add_library_director.sql](database/migrations/20261217_add_library_director.sql) in phpMyAdmin. It adds the role and demo account (`director@library.test`, password `1234`) without duplicating an account with that email.

## How it will connect in phase 2

- `data.php` arrays become MySQL tables: `users`, `books`, `loans`, `fines`, `reservations`, `interlibrary_requests`.
- Forms already post to the right pages; the lines marked `real version:` in the code show what to INSERT/UPDATE.
- Demo account passwords are plain text in the sample file. Newly registered prototype accounts are kept in the PHP session with a password hash. Session-only accounts are temporary; use a database for persistent accounts.
