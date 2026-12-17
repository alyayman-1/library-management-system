# Library data design | Phase II

**Mahmoud Arafat** · [MySQL schema](../../database/library_db.sql) · [Catalog implementation](../../includes/Catalog.php)

## Entity relationship diagram

Each line connects a parent to its children. A circle allows zero, a bar means one and a crow's foot allows many.

```mermaid
erDiagram
    users ||--o{ loans : borrows
    books ||--o{ loans : records
    loans ||--o| fines : incurs
    users ||--o{ fines : owes
    users ||--o{ reservations : places
    books ||--o{ reservations : receives
    users ||--o{ interlibrary_requests : requests
    menu_items |o--o{ menu_items : contains
    users {
        int id PK
        string name
        string email UK
        string password_hash
        enum role
        enum status
    }
    books {
        int id PK
        string title
        string author
        string isbn UK
        string category
        int total_copies
        int available_copies
    }
    loans {
        int id PK
        int book_id FK
        int user_id FK
        date loan_date
        date due_date
        date return_date "nullable"
        enum status
    }
    fines {
        int id PK
        int loan_id FK, UK
        int user_id FK
        decimal amount
        enum status
    }
    reservations {
        int id PK
        int book_id FK
        int user_id FK
        date reserved_on
        enum status
    }
    interlibrary_requests {
        int id PK
        int user_id FK
        string title
        string partner_library
        date requested_on
        enum status
    }
    menu_items {
        int id PK
        int parent_id FK "nullable"
        enum role
        string label
        string url "nullable"
        int sort_order
    }
```

## Storage and relationships

The supplied schema uses InnoDB and utf8mb4. Every row has an auto-increment integer key. Users have unique emails. Role values select menus without a foreign key between users and menu items. A root item has no parent. Deleting a parent cascades to its children.

Loans and reservations resolve the many-to-many relationship between users and books. Each event has its own dates and status, allowing repeat loans. A null return date denotes an open loan. A unique loan ID limits each loan to one fine. Amounts use DECIMAL(8,2). External requests store a title and partner because the item may be absent from the local catalog.

## Book dictionary

| Column | SQL type | Rule |
| --- | --- | --- |
| id | INT | Stable key used in links, loans and reservations |
| title | VARCHAR(200) | Required after trimming |
| author | VARCHAR(150) | Required display name |
| category | VARCHAR(100) | Required searchable label |
| isbn | CHAR(13) | Unique text preserving leading zeros. ISBN-10 permits a final X. ISBN-13 starts with 978 or 979 |
| total_copies | INT UNSIGNED | At least one |
| available_copies | INT UNSIGNED | Zero through total copies |

One row represents an edition with pooled copies. Individual physical copies have no barcode in this design. The PHP validator checks lengths, whole numbers and ISBN checksums (modulo 11 or modulo 10). MySQL enforces unique ISBN even on concurrent inserts. ISBN-10 and ISBN-13 equivalents remain distinct strings.

## Integrity and normalization

Book details live once per edition. Loans reference keys instead of copying titles and author names. Author and category are single display fields. Separate lookup tables would be useful for multi-author metadata or controlled categories.

Two stored values require care. The fine owner repeats the borrower from the loan, so the fines module must derive it from that loan. Availability is a stored counter. When circulation is implemented, checkout and return should update it in the same transaction as the loan. The current prototype does not synchronize these counters. The schema alone does not enforce the cross-column copy limit.

## Access and operations

Admins add, edit or delete through the PHP forms. Prepared statements bind values. Session tokens protect form submissions. Linked books cannot be deleted, including books with historical loans. Successful writes redirect to the list. Members and librarians can filter by title, author, ISBN or category and combine that filter with availability. Matching is case-insensitive and literal. The PHP pages load the small catalog once per request. Larger collections will need paginated database searches.

## Verification

Run from the repository root with PHP 8, mbstring, PDO MySQL and cURL.

```powershell
C:\xampp\php\php.exe tests/catalog_unit.php
C:\xampp\php\php.exe tests/catalog_http.php
```

The unit suite needs no database. The HTTP suite includes it, creates a randomly named local MySQL database, imports the table definitions and fixtures, and starts a loopback PHP server. It removes its own database in the cleanup block. Use a local test account with database creation and removal rights.

| Coverage | Expected result |
| --- | --- |
| Valid ISBN-10, final X, ISBN-13 | Accept and retain leading zeros |
| Bad checksum, missing text, invalid copy counts | Reject before saving |
| Partial, mixed-case, empty and unavailable searches | Return exactly the matching rows |
| Admin create, update, reload and delete | Persist changes and return 404 after deletion |
| Duplicate ISBN or referenced book | Explain conflict and preserve existing records |
| Missing token, guest or member writes | Reject or redirect |
| Member and librarian search | Read the newly edited book across sessions |
