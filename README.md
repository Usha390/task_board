# TaskBoard

A web-based project and task management system for a company with a Director, Department Heads and Employees. The Director sets up departments and projects, each Department Head splits projects into tasks and reviews the work, and employees update and submit their tasks on a Kanban board. A Burnout Detector warns employees and alerts Heads and the Director when workloads become too heavy.

## Roles

| Role | What they can do |
|---|---|
| **Director** | Create, edit and delete departments and projects; add employees, activate/deactivate them and appoint Department Heads; see company-wide dashboard and reports. |
| **Department Head** | See the department dashboard and projects; create, edit, assign, reassign and delete tasks; review submissions (approve or request corrections); see overdue tasks and burnout alerts. |
| **Employee** | See own tasks on a list and Kanban board; move tasks between To Do and In Progress; submit work (note, optional file and link); receive notifications and burnout warnings. |

There is no public registration. The first Director is created by a seeder; the Director creates all other accounts.

## Main features

- Role-based login with automatic logout of deactivated users and login throttling.
- Departments, employees, Department Head appointment (one Head per department).
- Projects with deadlines and progress; a project becomes Completed automatically when all its tasks are approved.
- Tasks with priority and deadline, one assignee at a time, assignment only inside the same department.
- Kanban board: To Do, In Progress, Review, Done (drag and drop for employees).
- Submission with note, file (PDF, Word, Excel, PowerPoint, text, CSV, JPG, PNG, ZIP up to 2 MB) or link; file download is permission-checked.
- Head review: approve, or return with feedback.
- In-app notifications (task assigned, corrections requested, work submitted).
- Overdue highlighting everywhere until a task is approved.
- Burnout Detector: 5 or more pending tasks with at least 3 due within the next 3 days (configurable in `config/taskboard.php`), checked on every task change and every hour.
- Simple reports with counts and charts (Director).
- Light and dark mode, saved per user.

## Business rules

- **Pending task:** status To Do or In Progress. Review and Done are not pending.
- **Overdue task:** deadline has passed and the task is not Done (Review still counts as overdue).
- **Done tasks** cannot be edited or deleted. A project with approved tasks cannot be deleted.
- A department with projects cannot be deleted. Deleting an empty department leaves its people without a department and turns its Head into a regular employee.
- Tasks can only be created in active projects of a department that has a Head.

## Technology

Laravel 12, PHP 8.2+, MySQL, Blade, Tailwind CSS v4, Vite, SortableJS (Kanban), Chart.js (reports).

## Installation (Windows, WAMP)

1. Install WAMP (PHP 8.2+), Composer, Node.js and Git.
2. Create an empty MySQL database named `task_board` (collation `utf8mb4_unicode_ci`).
3. Install dependencies:

   ```bash
   composer install
   npm install
   ```

4. Copy `.env.example` to `.env`, then set the database values and the first Director:

   ```env
   DB_DATABASE=task_board
   DB_USERNAME=root
   DB_PASSWORD=

   DIRECTOR_NAME="Your Name"
   DIRECTOR_EMAIL=you@example.com
   DIRECTOR_PASSWORD="a-strong-password"
   ```

5. Set the application timezone in `config/app.php` (`'timezone' => 'Asia/Dhaka'` or your own), then:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```

6. Start the app (two terminals):

   ```bash
   php artisan serve
   npm run dev
   ```

7. Open `http://127.0.0.1:8000` and log in as the Director.

## Scheduled workload check

The Burnout Detector also runs every hour. During development use `php artisan schedule:work`. On a server, run `php artisan schedule:run` every minute (Windows Task Scheduler or cron).

## Tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database and never touch the real database.

## Production checklist

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS and `SESSION_SECURE_COOKIE=true`.
- `npm run build`, then `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
- Back up the `task_board` database and `storage/app/private/submissions`.
- Check `upload_max_filesize` and `post_max_size` in `php.ini`.

## Out of scope

Email and SMS notifications, task comments, a full activity log, advanced reports and external integrations.