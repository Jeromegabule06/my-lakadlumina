# LakadLumina — Cagayan de Oro Lakad Challenge

Walk 10,000 steps daily around CDO.

**Developer:** Jerome Gabule (BSIT-3A)  
**Stack:** React + Vite frontend, PHP (MySQLi) API, MySQL database  
**Deployment layout:** `frontend/dist/` is the built React app; `api/` contains the PHP endpoints.

## Database structure (matches `database.sql`)

- `users`: login accounts, hashed passwords, and roles (`Organizer` / `Participant`).
- `participants`: participant profile; `user_id` links it to `users`.
- `challenges`: walking challenge details, dates, creator, and status (`Active`, `Completed`, `Cancelled`).
- `challenge_participants`: join table connecting `challenges` and `participants`; unique `(challenge_id, participant_id)` prevents duplicate joins.
- `daily_logs`: one participant's steps for one challenge on one date; unique `(challenge_id, participant_id, log_date)` prevents duplicate daily logs.

## API endpoints

- `POST /api/login.php` — verify password and create PHP session.
- `GET /api/users.php?me=1` — identify the signed-in user from the PHP session.
- `/api/challenges.php` — list, create, join, edit, and delete challenges.
- `/api/daily_logs.php` — list, create, edit, and delete walking logs.
- `/api/participants.php` — organizer participant management.
- `GET /api/leaderboard.php?challenge_id=ID` — calculate rankings for one challenge.
- `GET /api/health.php` — check whether PHP can connect to the configured database.

## Local XAMPP setup

1. Put the complete project folder inside `C:\xampp\htdocs\gabule-system`.
2. Start Apache and MySQL in XAMPP.
3. Create a MySQL database named `gabule_system`, then import `database.sql`.
4. Copy `api/config.local.example.php` to `api/config.local.php` if you need custom local credentials.
5. Open `http://localhost/gabule-system/api/health.php` and confirm `"db":"ok"`.
6. In a terminal, open `frontend/`, run `npm ci`, then `npm run dev`.

## Build before deployment

From `frontend/`, run:

```bash
npm ci
npm run build
```

Commit the generated `frontend/dist/` folder with the source. The browser calls the API through relative `/api/...` paths; do not add a localhost URL to the React code.

**Sample accounts in `database.sql` are for classroom testing only. Change the organizer password and remove or replace sample accounts before using the system with real users.**
