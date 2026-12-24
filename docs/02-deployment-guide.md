# Chapter 7 — Testing, Deployment (Alwaysdata) & Submission Guide

## 1. Connecting to Alwaysdata phpMyAdmin & Importing SQL

1. Log in to the **Alwaysdata Admin Panel** (`https://admin.alwaysdata.com`).
2. Go to **Databases → MySQL** in the left menu:
   - Note your **MySQL Host** displayed at the top: `mysql-<youraccount>.alwaysdata.net`.
   - Under the **Databases** tab, note your full database name: `<youraccount>_<dbname>`.
   - Under the **Users** tab, note your **MySQL Username** (usually `<youraccount>` or a custom user like `<youraccount>_user`).
   - Click the **Edit (pencil)** icon on that MySQL user to set/confirm its **password** and verify it has **All permissions** on your database.
3. Click the **phpMyAdmin** button from **Databases → MySQL**:
   - **Username:** Your MySQL username from the **Users** tab.
   - **Password:** That MySQL user's password (not necessarily your Alwaysdata panel password unless they match).
4. Inside phpMyAdmin:
   - Click your database (`<youraccount>_<dbname>`) in the left sidebar.
   - Open the **Import** tab, choose `sql/schema.sql`, and click **Import**.
   - Repeat with `sql/seed.sql` to load the starter categories, priorities, statuses, and tags (the tasks table starts clean at zero tasks).
   - *(If you already imported sample tasks earlier, run `sql/clear_tasks.sql` in phpMyAdmin to wipe all tasks while preserving your lookup tables.)*

---

## 2. Uploading & Configuring FlowState TaskManager on Alwaysdata

1. **Upload Project Files (SFTP / SSH / Alwaysdata Web File Manager):**
   - Upload the `Backend_Project` contents to `/home/<youraccount>/www/flowstate`.
2. **Create `config/config.local.php` on Alwaysdata:**
   - Copy `config/config.local.example.php` to `config/config.local.php` and fill in your exact Alwaysdata credentials:
     ```php
     <?php
     return [
         'timezone' => 'Asia/Baku',
         'db' => [
             'host' => 'mysql-<youraccount>.alwaysdata.net',
             'port' => 3306,
             'name' => '<youraccount>_<dbname>',
             'user' => '<youraccount>',
             'pass' => 'YOUR_MYSQL_PASSWORD',
             'charset' => 'utf8mb4',
         ],
     ];
     ```
3. **Configure the Site Root & PHP Version:**
   - Go to **Web → Sites**, edit your site (or create a subfolder route).
   - Set **Type** to `PHP` (PHP 8.2 or 8.3 recommended).
   - Set **Root directory** to `/www/flowstate/public` (keeps `config/` and `src/` safely outside the public web root).
   - Save and visit your Alwaysdata URL!

---

## 3. Local Testing with Docker (Optional)

1. Start **Docker Desktop**, then run:
   ```powershell
   docker compose up -d --build
   ```
2. Visit `http://localhost:8080/` (Dashboard), `http://localhost:8080/task_form.php`, `http://localhost:8080/stats.php`, and `http://localhost:8080/manage_meta.php`.

---

## 4. Packaging the Deliverable Archive

Before creating your `.zip` archive for submission:
- **Exclude** `config/config.local.php` so you never leak your live Alwaysdata password (keep `config/config.local.example.php`).
- Include: `public/`, `src/`, `templates/`, `config/config.php`, `config/config.local.example.php`, `sql/`, `docs/`, `index.php`, `docker-compose.yml`, `docker/`, and `README.md`.
