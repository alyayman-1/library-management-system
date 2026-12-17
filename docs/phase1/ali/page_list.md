# Page List - UI Design (Ali)

Library System - Phase 1. Role names, table names and feature names are the **shared names** from the task sheet.

## 1. Page list

| # | Page name | File | Who can open it | What is on it | Feature (shared name) |
|---|-----------|------|-----------------|---------------|-----------------------|
| 1 | Login | `login.php` | Everyone (not logged in) | Email, password, Log in button, link to Register, error message | log in |
| 2 | Register | `register.php` | Everyone (not logged in) | Full name, email, password, confirm password, Register button, link to Login | register |
| 3 | Log out | `logout.php` | Everyone (logged in) | No screen: ends the session, goes to Login. Reached from the menu and the top bar | log out |
| 4 | Admin dashboard | `dashboard.php` | admin | Cards: book titles, users, open loans, unpaid fines; quick-action buttons (Add book, Manage users, Manage fines, Reports) | manage books, manage users, reports, manage fines |
| 5 | Librarian dashboard | `dashboard.php` | librarian | Cards: books on loan, overdue, waiting reservations, pending inter-library; quick actions (Checkout, Return, Reservations, Search) | checkout and return, manage reservations |
| 6 | Member dashboard | `dashboard.php` | member | Cards: books I have, my reservations, fines to pay; unpaid-fine warning; "books due soon" table with Renew button | my account, renew, pay fines |
| 7 | Books list | `books.php` | admin | Search box, table (ID, title, author, ISBN, total, available), Edit and Delete buttons, Add book button | manage books |
| 8 | Add / Edit book | `book_form.php` | admin | Title, author, ISBN, total_copies, available_copies, Save and Cancel buttons | manage books |
| 9 | Search catalog | `search.php` | member, librarian | Search box, field filter (all/title/author/ISBN), "available only" checkbox, results table with availability badge; member gets **Reserve**, librarian gets **Check out** | search catalog (member), assist search (librarian) |
| 10 | My loans | `my_loans.php` | member | Table: book, borrowed on, due date, returned on, status, Renew button | my account |
| 11 | All loans | `all_loans.php` | admin, librarian | Status filter, table: loan, member, book, dates, status; librarian also gets a Return button per open loan | reports (admin), checkout and return (librarian) |
| 12 | Checkout | `checkout.php` | librarian | Member drop-down, book drop-down, 14-day note, Check out button | checkout and return |
| 13 | Return | `return.php` | librarian | Open-loan drop-down, late-fine note, Return book button | checkout and return |
| 14 | Renew | `renew.php` | member | Table of own open loans, "Renew +14 days" button per loan, message if overdue | renew |
| 15 | Reservations | `reservations.php` | member, librarian | **Member:** reserve form + own reservations with Cancel. **Librarian:** all reservations with Mark ready and Cancel | reserve (member), manage reservations (librarian) |
| 16 | Fines | `fines.php` | member, admin | **Member:** own fines, total owed, Pay now button. **Admin:** all fines, total unpaid, Mark paid and Waive buttons | pay fines (member), manage fines (admin) |
| 17 | Manage users | `manage_users.php` | admin | Users table (ID, name, email, role drop-down, status), Block/Unblock, Add user form | manage users |
| 18 | Reports | `reports.php` | admin | Date range, print button, cards (loans, overdue, fines collected, fines outstanding), most borrowed books, overdue loans | reports |
| 19 | Inter-library requests | `interlibrary.php` | librarian | Requests table (member, title, partner library, date, status), Approve / Reject / Mark received, new request form | inter-library loans |
| 20 | My account | `my_account.php` | member | Edit name, change password, summary (books borrowed, fines owed), links to My loans and Pay fines | my account |

(`book_form.php` stays highlighted under "Manage books" in the menu, because it is part of that feature.)

## 2. Menu per role (shown on every page after login)

| Admin | Librarian | Member |
|-------|-----------|--------|
| Dashboard | Dashboard | Dashboard |
| Manage books | Checkout | Search catalog |
| Manage users | Return | Reserve |
| Manage fines | All loans | My loans |
| Reports | Reservations | Renew |
| All loans | Search (assist) | Pay fines |
| Log out | Inter-library loans | My account |
| | Log out | Log out |

## 3. Check: every feature has a page, every page has a feature

| Role | Feature (shared name) | Page(s) |
|------|-----------------------|---------|
| Everyone | register | Register |
| Everyone | log in | Login |
| Everyone | log out | Log out |
| Admin | manage books | Books list, Add / Edit book |
| Admin | manage users | Manage users |
| Admin | reports | Reports, All loans |
| Admin | manage fines | Fines (admin view) |
| Librarian | checkout and return | Checkout, Return, All loans |
| Librarian | manage reservations | Reservations (librarian view) |
| Librarian | assist search | Search catalog (librarian view) |
| Librarian | inter-library loans | Inter-library requests |
| Member | search catalog | Search catalog (member view) |
| Member | reserve | Reservations (member view), Reserve button on Search |
| Member | my account | My account, My loans |
| Member | renew | Renew, Renew button on My loans |
| Member | pay fines | Fines (member view) |

Result: **16 features, 20 pages/views, no feature without a page and no page without a feature.**

## 4. Screens (prototype)

All screenshots are in the `screens/` folder next to this file.

| Role | Screens |
|------|---------|
| Everyone | `00_login.png`, `01_register.png` |
| Admin | `admin_01_dashboard.png`, `admin_02_books.png`, `admin_03_book_form.png`, `admin_04_manage_users.png`, `admin_05_fines.png`, `admin_06_reports.png`, `admin_07_all_loans.png` |
| Librarian | `librarian_01_dashboard.png`, `librarian_02_checkout.png`, `librarian_03_return.png`, `librarian_04_all_loans.png`, `librarian_05_reservations.png`, `librarian_06_search.png`, `librarian_07_interlibrary.png` |
| Member | `member_01_dashboard.png`, `member_02_search.png`, `member_03_reservations.png`, `member_04_my_loans.png`, `member_05_renew.png`, `member_06_fines.png`, `member_07_my_account.png` |
