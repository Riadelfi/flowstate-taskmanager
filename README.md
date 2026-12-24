# FlowState TaskManager

A personal task manager web application built with PHP, MySQL, HTML5, CSS3, and Chart.js.

**Live Demo:** https://riadrahimbayov.alwaysdata.net/flowstate/public/index.php

## Features
- Create, edit, archive, and delete tasks with categories, priorities, statuses, due dates, progress, and tags
- Update task statuses directly from the dashboard
- Search, filter, and sort tasks with PHP & MySQL
- Manage custom categories and tags
- Analytics dashboard with Chart.js charts
- CSV export, printable summary, and light/dark mode

## Setup
1. Import `sql/schema.sql` and `sql/seed.sql` into your MySQL database.
2. Copy `config/config.local.example.php` to `config/config.local.php` and fill in your database credentials.
3. Point your web server root to `public/` (or run locally with `docker compose up -d`).
