# Technical Summary — FlowState TaskManager

I built FlowState TaskManager using plain object-oriented PHP and MySQL, without any PHP or JavaScript frameworks.
The codebase is split into entity classes (`Task`, `Category`, `Priority`, `Status`, `Tag`), a shared `Database`/`Session` core with a simple autoloader, and repository classes that keep all SQL queries separate from the HTML views.
The database uses six normalized InnoDB tables, including a `task_tags` junction table for the many-to-many relationship between tasks and tags with proper foreign keys and indexes.
All database access goes through PDO with real prepared statements (`ATTR_EMULATE_PREPARES => false`) to prevent SQL injection, and multi-table writes run inside transactions so tasks and tags stay in sync.
To avoid N+1 queries on the dashboard, tags for all displayed tasks are loaded in a single batched `IN (...)` query, and dynamic sorting uses an explicit column allow-list.
Every form checks a session CSRF token, validates inputs on the server, and escapes all rendered output with `htmlspecialchars()` to block XSS.
I used PHP sessions to handle flash messages (Post-Redirect-Get), keep active filter selections across pages, track recent actions, and save the user's light/dark theme preference.
Updating a task's status directly from the table automatically updates its completion percentage and `completed_at` timestamp in MySQL.
The layout is written in semantic HTML5 and custom CSS Grid/Flexbox so the sidebar and task table adapt cleanly to mobile screens, plus there is a CSV export and a printable summary page.
On the analytics page, Chart.js displays six charts built directly from JSON data produced by filtered SQL `GROUP BY` queries, with no client-side filtering or calculations.
