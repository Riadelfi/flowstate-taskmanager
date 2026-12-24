# Technical Summary — FlowState TaskManager

FlowState TaskManager is a personal to-do list web app built with plain PHP and MySQL, without any frameworks.
I organized the PHP code cleanly using classes for tasks, categories, priorities, statuses, and tags, keeping the database logic separate from the HTML pages.
The MySQL database has six linked tables, including a `task_tags` table so each task can have multiple tags at the same time.
All database queries use PDO prepared statements to protect against SQL injection, and user input is checked and escaped to prevent XSS.
Every form also verifies a session token before making changes, and updates run cleanly so tasks and their tags always stay in sync.
PHP sessions are used to show feedback messages, remember active filters, keep a short list of recent actions, and save the light/dark theme choice.
From the main dashboard, users can search, filter, sort, archive, delete, and change a task's status directly from the table.
When a task is marked as completed, its progress automatically jumps to 100% and records the completion time.
The interface is built with HTML5 and custom CSS Grid/Flexbox so it works well on both phones and desktops, and includes CSV export and a printable summary page.
The analytics page displays charts with Chart.js using stats calculated directly by PHP and SQL queries.
