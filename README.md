# LakadLumina - Cagayan de Oro Lakad Challenge
Walk 10k steps daily around CDO!

Developer: Jerome Gabule (BSIT-3A)
Stack: React (Vite) + PHP API + MySQL (gabule_system)
Branch: dev

## Problem
The municipal wellness program holds walking challenges for employees, but participants report steps through screenshots in a group chat, and totals are counted manually. It is slow, easy to cheat, and hard to rank.

LakadLumina fixes this: participants log steps daily in the system, and the leaderboard updates automatically by total steps per challenge.

## Roles

**Organizer (Jerome Gabule)**
- Create, edit, delete challenges
- View all participants and all logs
- Remove suspicious logs
- View leaderboard

**Participant (Ireneo, Jonathan, Popoy, Lord)**
- Join a challenge (only if active, not completed/cancelled)
- Add or edit ONLY their own logs
- Only for days within the challenge dates
- View leaderboard and their own ranking

## Resources

**users**
- id, name, email, password (hashed), role (organizer / participant)

**challenges**
- id, title, description, start_date, end_date, status (active / completed / cancelled)

**participants**
- id, user_id, challenge_id, joined_at
- UNIQUE(challenge_id, user_id) - cannot join twice

**daily_logs**
- id, challenge_id, participant_id, user_id, log_date, steps, distance_km, notes, status (PASS / FAIL)
- UNIQUE(challenge_id, user_id, log_date) - one log per participant per day

**challenge_participants**
- id, challenge_id, user_id

## Rules (Enforced in PHP, not only in React)

1. Need 10000 steps to PASS a daily log - else FAIL. Steps < 10000 = FAIL, steps >= 10000 = PASS.
2. One log per participant per day per challenge - duplicate = 409 Already logged for this day.
3. Cannot join completed / cancelled challenge - 409.
4. Cannot join twice - UNIQUE(challenge_id, user_id) - 409.
5. Participants can add / edit ONLY their own logs - else 403 Forbidden.
6. Log date must be within challenge start_date and end_date - else 422.
7. Login requires hashed password - every PHP endpoint checks role on server.

## Key Feature: Leaderboard by Total Steps per Challenge
The leaderboard sums total steps per participant per challenge and ranks them highest to lowest.

Why in PHP? Because React can be bypassed. If the rule is only in React, a user can send a direct POST to api/daily_logs.php and cheat. So the PHP checks:
- One log per day (UNIQUE + 409 check)
- Steps >= 10000 for PASS
- Role check (participant only for own logs)
- Date within challenge

## API
- GET /api/challenges.php - list challenges
- POST /api/challenges.php - create challenge (organizer only)
- PUT /api/challenges.php - join challenge (participant)
- GET /api/daily_logs.php - list logs + leaderboard
- POST /api/daily_logs.php - log steps (participant, own only)
- GET /api/participants.php - list participants
- GET /api/users.php - list users (organizer only)

## Test Accounts (Sample Data Only)
- Organizer: admin@admin.com / admin@123
- Participant: ireneodagatan@gmail.com / student@123
- Participant: jonathanvillanueva@gmail.com / student@123
- Participant: popoypuasan@gmail.com / student@123
- Participant: lordbernales@gmail.com / student@123

## Run
1. XAMPP > Start Apache + MySQL
2. Import database.sql into phpMyAdmin (database: gabule_system)
3. Backend: api/ folder in C:\xampp\htdocs\gabule-system\api\
4. Frontend: cd frontend -> npm install -> npm run dev -> http://localhost:5173
