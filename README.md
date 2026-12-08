# TaskFlow

TaskFlow is a simple task manager I made for a university project. It showcases my understanding of PHP, CSS and interface design, connecting an application to a database, and troubleshooting a web project.

# Demo
<img width="960" height="540" alt="taskflow-demo" src="https://github.com/user-attachments/assets/e340869c-1d58-4041-b9dc-fcda18b8b822" />



https://github.com/user-attachments/assets/e6b3a2b6-3409-4cf9-a12a-3aa5c67566c0


## Features

- **Accounts** — register, sign in, and update your details or delete your account in Settings
- **Dashboard** — a greeting, a live clock, and quick notes you can add and delete without reloading the page
- **Tasks** — add, edit, delete, search, sort, and filter tasks by priority and status
- **Archive** — move finished tasks to the archive, then restore or delete them later
- **Calendar** — a year overview and a month view that shows each task on its due date
- **Notifications** — reminders for tasks due tomorrow or in 7 days
- **Timer** — a stopwatch for focused work sessions

## Tech stack

- **PHP** — page logic, forms, sessions, and database queries
- **MySQL/MariaDB** — users, tasks, notes, archives, and notifications
- **HTML and CSS** — page structure and design
- **JavaScript** — interactive controls and asynchronous actions
- **XAMPP/Apache** — local web server and PHP runtime

## How it works

1. A user registers or signs in.
2. PHP checks the account and keeps the user signed in with a session.
3. The user manages tasks, notes, calendar, notifications, and settings.
4. PHP reads or updates the data in MySQL through the shared `TaskFlowDB.php` connection.
5. The browser displays the returned page using its CSS and JavaScript.
6. A scheduled PHP script checks for tasks due in 7 days or 1 day and saves reminders to the database.

## Run the project with XAMPP

1. Install XAMPP with **Apache** and **MySQL**.
2. Copy the project folder into `xampp/htdocs` and name it `TaskFlow`.
3. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
4. Create the database:
   - Open `http://localhost/phpmyadmin`.
   - Select **Import**, choose `schema.sql`, and import it.
   - **Warning:** importing `schema.sql` drops and recreates the TaskFlow tables, deleting existing TaskFlow data.
5. In phpMyAdmin's SQL tab, create the app's database account. Replace the example password with your own:

   ```sql
   CREATE USER 'taskflow_app'@'localhost' IDENTIFIED BY 'choose-a-unique-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON taskflow.* TO 'taskflow_app'@'localhost';
   ```

6. Give Apache the database credentials:
   - Open `xampp/apache/conf/extra/httpd-xampp.conf`.
   - Add these lines inside the existing `<IfModule env_module>` section. Use the same password as in step 5.

   ```apache
   SetEnv TASKFLOW_DB_USER "taskflow_app"
   SetEnv TASKFLOW_DB_PASSWORD "choose-a-unique-password"
   SetEnv TASKFLOW_DB_HOST "localhost"
   SetEnv TASKFLOW_DB_NAME "taskflow"
   ```

   - Also add `TASKFLOW_DB_USER` and `TASKFLOW_DB_PASSWORD` to your Windows user environment variables so the scheduled PHP command can connect to MySQL. `TASKFLOW_DB_HOST` and `TASKFLOW_DB_NAME` are optional for the defaults shown above.
   - Keep real credentials out of the project files. Save the Apache config and restart Apache.
7. Open `http://localhost/TaskFlow/register.php` to create an account. After that, sign in at `http://localhost/TaskFlow/login.php`.

## Automatic reminders (optional)

Reminders are saved in the Notifications page; the app does not send email or browser push notifications. To generate them automatically on Windows, create a daily task in **Task Scheduler**:

1. Set it to run daily at 8:00 AM, and enable **Run task as soon as possible after a scheduled start is missed**.
2. Set **Program/script** to your XAMPP `php.exe` (for example, `C:\xampp\php\php.exe`).
3. Set **Add arguments** to the full path of `CheckDueDate.php` (for example, `C:\xampp\htdocs\TaskFlow\CheckDueDate.php`).
4. Set **Start in** to the TaskFlow folder. Run it as the same Windows account that has the database environment variables configured.

The checker skips completed tasks and avoids duplicate reminders. See `TaskFlowDB.php` for the environment variable names used by the database connection.

## Troubleshooting

- **Database credentials are not configured:** check the four `SetEnv` lines in Apache's `httpd-xampp.conf`, then restart Apache.
- **Access denied:** confirm the app username and password match the MySQL account from step 5.
- **Database or table not found:** import `schema.sql` into the `taskflow` database.

---

Made by Nouf for a university project.
