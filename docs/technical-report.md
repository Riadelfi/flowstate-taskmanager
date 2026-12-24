# Technical Report — FlowState TaskManager

**Author:** Riad Rahimbayov  
**Stack:** Pure OOP PHP 8.2+, MySQL (InnoDB / UTF-8mb4), PDO, Semantic HTML5, CSS3 (Grid & Flexbox), Chart.js  

## Project Summary (15 Lines)

FlowState TaskManager is a single-user personal task manager engineered manually in object-oriented PHP 8+ and MySQL without any PHP or JavaScript frameworks.
All persistent state, relational lookups, filtering, sorting, searching, status counts, and analytics aggregations execute exclusively through server-side PHP and SQL queries.
The database follows Third Normal Form (3NF) across six InnoDB tables (`categories`, `priorities`, `statuses`, `tags`, `tasks`, and the associative `task_tags` junction table).
The `tasks` ↔ `tags` many-to-many relationship enables cross-cutting labels across categories while enforcing referential integrity through composite primary keys and `ON DELETE CASCADE`.
The codebase separates concerns into a PSR-4 autoloaded architecture with `Core` utilities (`Database`, `Session`, `Helpers`), encapsulated entity classes (`Task`, `Category`, `Priority`, `Status`, `Tag`), and `Repositories` (`TaskRepository`, `MetaRepository`, `StatsRepository`).
Database security relies on a singleton PDO connection with native prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) to prevent SQL injection, paired with transactional writes for multi-table operations.
Application security enforces strict output escaping (`htmlspecialchars` UTF-8) against XSS, per-session CSRF tokens on all POST mutations, `HttpOnly`/`SameSite=Lax` session cookies, allow-listed `ORDER BY` clauses, and server-side validation.
PHP sessions manage flash notifications across Post-Redirect-Get flows, persist user filter/sort preferences, power a Light/Dark theme switcher, and record a live session activity log.
To avoid N+1 database queries, task tags are hydrated in a single batched `IN (...)` query, and CSV exports neutralize leading formula characters against spreadsheet injection.
The semantic HTML5 interface uses custom CSS Grid and Flexbox layouts with Light/Dark theming, mobile table-to-card adaptation, and dedicated `@media print` styling.
Original features include direct inline status updates synchronized with completion percentages and timestamps (`created_at`, `updated_at`, `completed_at`), overdue/upcoming deadline alert panels, task archiving, full Category & Tag CRUD management, CSV export, printable summaries, and six filterable Chart.js reports powered by SQL `GROUP BY` aggregations.
