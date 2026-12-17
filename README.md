# Library Management System

The PHP catalog, authentication, user management, loans, fines, reservations, inter-library requests, and dashboard statistics use MySQL (with session fallback where supported). Use `index.php` for the working application. The separate `index.html` demo uses sample data.

[Phase II ERD, data design and tests](docs/phase2/catalog.md)

## Run it with XAMPP + VS Code

1. Install and open **XAMPP**, then click **Start** next to **Apache** and **MySQL**. Follow the database setup below before opening the site.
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

Log out and log in with another account to see its menu.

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
    data.php           MySQL users/books/loans/fines/reservations + sample fallback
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

## MySQL setup

The default local connection uses `127.0.0.1:3306`, `library_db`, and the XAMPP `root` account with a blank password. Set `LIBRARY_DSN`, `LIBRARY_USER` and `LIBRARY_PASSWORD` (for PDO modules) or `LIBRARY_DB_HOST`, `LIBRARY_DB_PORT`, `LIBRARY_DB_USER`, `LIBRARY_DB_PASSWORD`, and `LIBRARY_DB_NAME` (for MySQLi modules) in the server environment to override these defaults. Keep demo credentials local.

On an older `library_db`, run [database/upgrade_amr_features.sql](database/upgrade_amr_features.sql) once to add the partner-library and request-date fields; it preserves existing requests.

For an existing database, run [database/migrations/20261217_add_library_director.sql](database/migrations/20261217_add_library_director.sql) in phpMyAdmin. It adds the Library Director role and demo account (`director@library.test`, password `1234`) and the `fulfilled` reservation status needed when a ready reservation is checked out.

1. Start MySQL in XAMPP and open phpMyAdmin.
2. Use a fresh instance or confirm that no existing database named `library_db` contains tables you need. The script creates tables and inserts sample rows and is intended for a first import only.
3. Select **Import**, choose [database/library_db.sql](database/library_db.sql), and run the import. This creates the database and inserts demo users, books, reservations, and inter-library requests.
4. Select `library_db` and run `SHOW TABLES;`. Expect seven tables including `menu_items`.
