# Activity Diagram — Book Circulation

```mermaid
flowchart TD
    A([Start]) --> B[Member selects book and librarian selects member]
    B --> C{Member exists and is active?}
    C -- No --> X[Show validation error]
    C -- Yes --> D{Book exists and copy available?}
    D -- No --> Y[Show unavailable-book message]
    D -- Yes --> E[Create loan with loan date]
    E --> F[Calculate due date: loan date + 14 days]
    F --> G[Decrease available copies]
    G --> H[Save loan and inventory in session]
    H --> I([Checkout complete])

    J([Return request]) --> K{Loan exists and is not returned?}
    K -- No --> L[Show loan error]
    K -- Yes --> M[Set return date and returned status]
    M --> N[Increase available copies]
    N --> O{Return date after due date?}
    O -- Yes --> P[Calculate late days and fine]
    P --> Q[Create unpaid fine]
    O -- No --> R[No fine]
    Q --> S[Save loan, inventory and fine]
    R --> S
    S --> T([Return complete])
```

# Sequence Diagram — Checkout a Book

```mermaid
sequenceDiagram
    actor Librarian
    participant Page as checkout.php
    participant Service as loan_service.php
    participant Session as PHP Session

    Librarian->>Page: Submit member ID and book ID
    Page->>Page: Validate member role and account status
    alt Invalid or blocked member
        Page-->>Librarian: Display validation error
    else Valid member
        Page->>Service: circulation_checkout(books, loans, bookId, userId)
        Service->>Service: Find book and check available copies
        alt No available copy
            Service-->>Page: Return error
            Page-->>Librarian: Display unavailable message
        else Copy available
            Service->>Service: Create loan and calculate 14-day due date
            Service->>Service: Decrease available copies
            Service-->>Page: Return created loan
            Page->>Session: Save updated books and loans
            Page-->>Librarian: Display due date and success message
        end
    end
```

# Sequence Diagram — Return a Book

```mermaid
sequenceDiagram
    actor Librarian
    participant Page as return.php
    participant Service as loan_service.php
    participant Session as PHP Session

    Librarian->>Page: Submit loan ID
    Page->>Service: circulation_return(books, loans, fines, loanId)
    Service->>Service: Validate loan is open
    alt Missing or already returned
        Service-->>Page: Return error
        Page-->>Librarian: Display error
    else Valid open loan
        Service->>Service: Set return date and returned status
        Service->>Service: Restore available book copy
        Service->>Service: Calculate late days
        alt Returned after due date
            Service->>Service: Create fine (late days × 3 EGP)
        else Returned on time
            Service->>Service: No fine created
        end
        Service-->>Page: Return updated loan and fine result
        Page->>Session: Save books, loans and fines
        Page-->>Librarian: Display return result
    end
```
