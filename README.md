# WorldSkills Event Platform

Laravel-приложение: интерфейс организатора (Blade + Bootstrap-шаблоны из задания) и REST API для участников.

## Запуск

```bash
composer install
cp .env.example .env && php artisan key:generate   # если .env ещё нет
php artisan migrate:fresh --seed                    # схема + данные из database/dump/db-dump.sql
php artisan serve
```

- Админка: http://localhost:8000/login — `demo1@worldskills.org / demopass1`, `demo2@worldskills.org / demopass2`
- API: http://localhost:8000/api/v1/...

По умолчанию используется SQLite. Для MySQL укажите `DB_CONNECTION=mysql` и параметры в `.env` —
миграции и сидер работают на обоих драйверах.

## Устройство

| Часть | Где |
|---|---|
| Схема из дампа | `database/migrations/2026_12_12_000001_create_event_platform_tables.php` |
| Оценки мероприятий и сессий (1.1) | `database/migrations/2026_12_12_000002_create_rating_tables.php` |
| Импорт дампа + демо-пароли (1.3) | `database/seeders/DatabaseSeeder.php` |
| Админка (A1–A7) | `app/Http/Controllers/Admin`, `resources/views` |
| API (B1–B4) | `app/Http/Controllers/Api`, `routes/api.php` |

Заметки:

- Таблица `sessions` принадлежит дампу, поэтому сессии Laravel хранятся в файлах (`SESSION_DRIVER=file`).
- Изоляция тенантов: параметр маршрута `{event}` резолвится только среди мероприятий
  вошедшего организатора (`AppServiceProvider`), всё вложенное грузится через него — чужое даёт 404.
- `GET /api/v1/events` отдаёт только предстоящие мероприятия (`date >= сегодня`).
  Все мероприятия в дампе прошли (2018–2020), поэтому на этих данных список пуст.
- Для некорректного тела регистрации (чужой `ticket_id` или `session_ids`) API отвечает
  `422 {"message": "Invalid registration data"}` — в спецификации этот случай не описан.
