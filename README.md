# HumanOS Exam Prep Lab

Laravel backend with Admin / Professor / Student UI, timed web exams, analytics, Excel question import, 3D asset hosting, and mobile REST APIs.

## Quick start

```bash
composer install
cp .env.example .env   # if needed
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000)

### Demo logins

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@humanos.test` | `password` |
| Professor | `professor@humanos.test` | `password` |
| Student | `student@humanos.test` | `password` |

## What’s included

- **Admin:** users (including students), system settings, full content + analytics
- **Professor:** questions CRUD, Excel upsert by `question_id`, quizzes, results
- **Student:** timed web exams, marks + analysis, history
- **APIs:** `/api/login`, bootstrap, questions, quizzes, pack manifest, attempt sync
- **Settings:** business config in Admin → System Settings (not `.env`)

Mobile requirements for the app team: [`docs/Mobile_Team_Requirements.md`](docs/Mobile_Team_Requirements.md)
