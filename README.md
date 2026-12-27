# Learnova – Backend

Learnova is a multi-tenant educational platform: one application serves many academies, and each academy (tenant) has its own PostgreSQL database, domain, and admin panel. Students use it to register for courses, take online exams, and follow their results.

This was a **team graduation project** at Helwan University (B.Sc. in Computer Science and Artificial Intelligence, 2025).

> This is a cleaned public copy of the team's private repository. Passwords, keys, and server addresses were replaced with placeholders throughout the commit history.

## Features

- **Multi-tenancy** – a separate PostgreSQL database per tenant, plus tenant-aware cache, files, and queues
- **Admin panels** – a central panel for managing tenants and a tenant panel for users, academics, education, and exams (Filament)
- **Online exams** – multiple-choice, true/false, and keyword-based essay questions with automatic marking
- **Course registration** – checks prerequisites, student level, and semester availability
- **Authentication** – token-based API login with Laravel Sanctum, with roles and permissions
- **AI student insights** – a separate Python service for weakness analysis and quiz recommendations
- **Arabic and English** language files

## Tech stack

| Area | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 12, Filament 3, Laravel Sanctum |
| Multi-tenancy | stancl/tenancy |
| Data | PostgreSQL, Redis, MinIO (S3-compatible storage) |
| AI service | Python, Neo4j, Kafka, Spark |
| Infrastructure | Docker Compose, Prometheus, Grafana |

## Project structure

```text
app/                          Laravel application (API, services, models, Filament panels)
routes/Tenant/                Tenant API routes: users, courses, examination, materials, AI
database/migrations/tenant/   Schema created for every tenant database
ai_student_insights_service/  Python service for student insights
Docs/                         API documentation, ERDs, and architecture diagrams
```

## Running it locally

Requires Docker with Docker Compose.

1. In `docker-compose.yml`, replace every `CHANGE_ME` value. For `APP_KEY`, use a key generated with `php artisan key:generate --show`.
2. Start the services:

   ```bash
   docker compose up -d --build
   ```

3. Create the tables and sample tenants:

   ```bash
   docker compose exec app php artisan migrate --seed
   ```

The application is served on `http://localhost:8002`.

## Documentation

- [Online exam API](Docs/API_DOCUMENTATION.md)
- [Use cases](Docs/learnova_use_case_diagram.md)
- [Central database ERD](Docs/central-erd.svg) and [tenant database ERD](Docs/tenant-erd.svg)
- [System architecture](Docs/system-architecture-diagram.mermaid)

## Team

| Contributor | Area | GitHub |
|---|---|---|
| Abdelrahman Mostafa | Backend | [@Eng-Abdelrahman-Mostafa](https://github.com/Eng-Abdelrahman-Mostafa) |
| Yomna Ezzat | Backend | [@yomnaezzat](https://github.com/yomnaezzat) |
| Abdulrahman Yasser | Backend | [@abdofahd](https://github.com/abdofahd) |
| Ahmed Hamada | Backend | [@AhmedHamada47](https://github.com/AhmedHamada47) |
| Nada | Frontend (student portal) | [@NadaA58](https://github.com/NadaA58) |
| Mai Hany | Frontend (student portal) | [@mai104](https://github.com/mai104) |

The student portal (React) is in a separate repository: [GP4-Team/front-user](https://github.com/GP4-Team/front-user).

### My contribution (Ahmed Hamada)

- Online exam submission with automatic marking, plus student exam results and statistics
- Course registration service: prerequisites, student level, semester availability, and duplicate checks
- Registration and login API, and student profile endpoints
- Admin management of students, instructors, moderators, branches, and classrooms, with access policies
- Database models, migrations, and seeders for branches, classrooms, questions, and choices

See the commits: `git log --author=AhmedHamada47`
