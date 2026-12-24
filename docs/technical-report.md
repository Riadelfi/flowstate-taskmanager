# Technical Summary — FlowState TaskManager

FlowState TaskManager is a personal task management web application developed manually in object-oriented PHP 8+ and MySQL without relying on PHP or front-end JavaScript frameworks.
Its architecture separates responsibilities cleanly across a custom PSR-4 autoloader, `Core` services (`Database`, `Session`, `Helpers`), encapsulated entity classes (`Task`, `Category`, `Priority`, `Status`, `Tag`), and dedicated SQL `Repositories` (`TaskRepository`, `MetaRepository`, `StatsRepository`).
The relational MySQL database follows Third Normal Form (3NF) across six InnoDB tables, resolving the many-to-many relationship between tasks and tags through the `task_tags` junction table with composite primary keys and cascading foreign keys.
All CRUD actions, status counts, multi-criteria filtering, keyword searching, sorting, and analytics aggregations execute exclusively in PHP and MySQL using native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) to eliminate SQL injection.
Multi-table writes run inside database transactions to preserve consistency, while task tags are hydrated in a single batched `IN (...)` query to avoid N+1 database queries.
Security is reinforced with strict UTF-8 HTML escaping against XSS, per-session CSRF tokens on every POST action, allow-listed `ORDER BY` clauses, server-side input validation, `HttpOnly`/`SameSite=Lax` session cookies, and CSV formula-injection sanitization.
PHP sessions power Post-Redirect-Get flash feedback, persistent filter states, a recent activity feed, and a zero-reload Light/Dark theme switcher backed by asynchronous session persistence.
Business rules keep task data consistent automatically by syncing completion percentages and timestamps (`created_at`, `updated_at`, `completed_at`) whenever statuses change directly from the dashboard.
The responsive, W3C-compliant HTML5 interface uses custom CSS Grid and Flexbox layouts with a persistent desktop sidebar, mobile card-adapted tables, CSV export, and a print-optimized report view.
Finally, Chart.js renders six theme-aware statistical charts strictly from JSON datasets generated server-side by filtered MySQL `GROUP BY` queries.
