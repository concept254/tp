# TEE Properties Workspace — Laravel 13 · Inertia · Vue 3 · Tailwind 4

## 1. Install locally (needs PHP 8.3, Composer, Node 20+)

```bash
laravel new tee-portal          # or: composer create-project laravel/laravel tee-portal
cd tee-portal
# unzip this package INTO the project, overwriting files when asked
bash setup.sh                   # installs packages, migrates, seeds, builds assets
php artisan serve
```

Sign in at http://localhost:8000 with the `PORTAL_ADMIN_EMAIL` / `PORTAL_ADMIN_PASSWORD` you put in `.env`.
Want sample data first? `php artisan db:seed --class=DemoSeeder` (demo employees use the password `Password123`).

> The package replaces `routes/web.php`, `routes/console.php`, `bootstrap/app.php`, `vite.config.js`,
> `app/Models/User.php`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/app.blade.php`
> and `database/seeders/DatabaseSeeder.php`. Start from a **fresh** install so nothing of yours is overwritten.
> The default `tests/Feature/ExampleTest.php` expects `/` to return 200; delete it (or ignore `php artisan test`).

## 2. Git

```bash
git init && git add -A && git commit -m "TEE workspace"
git remote add origin <your-repo-url> && git push -u origin main
```
`setup.sh` already un-ignores `public/build`, so the compiled CSS/JS travel with the repo (the host needs no Node).
Use a **private** repository. `.env` is ignored by Laravel's default `.gitignore`; never commit it.

## 3. First deploy on the shared host (SSH)

1. **cPanel → MySQL Databases**: create a database + user, add the user to the database with all privileges.
2. **cPanel → MultiPHP Manager**: PHP 8.3 for the domain. In **MultiPHP INI Editor** set `upload_max_filesize = 30M`, `post_max_size = 40M` (files are limited to 25 MB each).
3. Over SSH, in your home folder (outside `public_html`):
   ```bash
   git clone <your-repo-url> tee-portal && cd tee-portal
   composer install --no-dev --optimize-autoloader
   cp .env.example .env && nano .env
   ```
   In `.env` set:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=cpanelprefix_dbname
   DB_USERNAME=cpanelprefix_user
   DB_PASSWORD=...
   PORTAL_ADMIN_NAME=...  PORTAL_ADMIN_EMAIL=...  PORTAL_ADMIN_PASSWORD=...
   ```
4. ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force        # creates your super admin — run BEFORE config:cache
   chmod -R ug+rw storage bootstrap/cache
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. **Point the domain at the `public` folder**: cPanel → Domains → Manage → Document Root = `tee-portal/public`.
   (If you can't change it, keep the project outside `public_html` and symlink: `ln -s ~/tee-portal/public/* ~/public_html/` after emptying `public_html`.)
6. Optional reminders cron (cPanel → Cron Jobs, every minute):
   `cd /home/USER/tee-portal && php artisan schedule:run >> /dev/null 2>&1`
   It sends the daily "due soon / overdue" notifications at 07:30.

**Every later update:** push from your laptop, then on the server run `bash deploy.sh`.

## 4. How it works

| Who | Can |
|---|---|
| **Super admin** (the employer) | Everything, including **deleting** projects, tasks, milestones and files |
| **Administrator** | Register/deactivate employees, create projects and tasks, assign work, see analytics. Cannot delete |
| **Employee** | Create/edit tasks (alone or under a project they belong to), set deadlines, add milestones, log daily notes with files, chat. Cannot delete anything |

- **Progress** is calculated from milestones (3 of 5 done = 60%). Finishing the last milestone marks the task done.
- **Notifications**: admins are alerted to everything employees do (projects, tasks, milestones, notes, uploads); employees are alerted when work is assigned to them. The bell refreshes every 15 s.
- **Messages**: a team channel plus private one-to-one chats (admin ↔ employee, or any two colleagues). Refreshes by light polling — no websocket server needed on shared hosting.
- **Analytics** (admin dashboard): completion trend, status split, workload per person, project progress, and an activity score (5 per finished task, 2 per milestone, 1 per daily note).
- **Files** are stored privately in `storage/app/private` and only served to people allowed to see the task/project.
- **Extras added**: calendar view, deadline reminders, first-login password change, online indicators, dismissible tips.

## 5. If something goes wrong
- White page / 500: `tail -n 50 storage/logs/laravel.log`
- Styles missing: `public/build` wasn't committed — rebuild locally (`npm run build`), commit, push, deploy.
- Upload fails: raise `upload_max_filesize` / `post_max_size` (step 3.2).
- Changed `.env`: run `php artisan config:cache` again.
- Admin login not created: `php artisan db:seed --force` (safe to repeat).
