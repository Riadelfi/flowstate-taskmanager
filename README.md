# FlowState TaskManager — Back-End Task Manager (PHP & MySQL)

A personal task management web application built manually using **object-oriented PHP 8+ (PDO)**, **MySQL**, **semantic HTML5**, **responsive CSS3 (Grid & Flexbox with Light/Dark themes)**, and **Chart.js** for PHP/SQL-driven analytics — with zero PHP or JavaScript frameworks.

**Live Demo:** [https://riadrahimbayov.alwaysdata.net/flowstate/public/index.php](https://riadrahimbayov.alwaysdata.net/flowstate/public/index.php)

## Completed Chapters

- [x] **Chapter 1:** Design, ER Diagram, 3NF Table Justifications & Architecture ([docs/01-design-and-architecture.md](docs/01-design-and-architecture.md))
- [x] **Chapter 2:** MySQL Relational Schema (`sql/schema.sql`), Seed Data (`sql/seed.sql`) & Reference Queries (`sql/sample_queries.sql`)
- [x] **Chapter 3:** Core PHP Infrastructure (`Database`, `Session`, `Helpers`), OOP Entity Models (`Task`, `Category`, `Priority`, `Status`, `Tag`) & PDO Repositories (`TaskRepository`, `MetaRepository`, `StatsRepository`)
- [x] **Chapter 4:** Semantic HTML5 Layout, Custom Responsive Light/Dark CSS3 Design System, Task Create/Edit Form (`public/task_form.php`) & Categories/Tags CRUD (`public/manage_meta.php`)
- [x] **Chapter 5:** Task Summary Dashboard (`public/index.php`), PHP/SQL Filtering/Sorting/Search, PHP Session Filter Persistence, Theme Switcher (`public/toggle_theme.php`), Live Session Activity Log, Overdue/Upcoming Alert Cards, Direct Inline Status Updates (`public/task_action.php`), CSV Export (`public/export_csv.php`) & Printable Summary (`public/print.php`)
- [x] **Chapter 6:** Filtered SQL Analytics (including Tag M:N filter) & 6 Theme-Aware Chart.js Reports (`public/stats.php` + `public/assets/js/charts.js`)
- [x] **Chapter 7:** Verification, Alwaysdata & Docker Deployment Guide ([docs/02-deployment-guide.md](docs/02-deployment-guide.md)) & Technical Report ([docs/technical-report.md](docs/technical-report.md))

## Quick Start

### Alwaysdata Remote Hosting
See [docs/02-deployment-guide.md](docs/02-deployment-guide.md) for phpMyAdmin login/import steps, `config/config.local.php` setup, and Alwaysdata root directory configuration.

### Local Docker (PHP 8.2 + MySQL 8.0)
```bash
docker compose up -d --build
```
Then visit `http://localhost:8080/`.
