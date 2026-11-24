# LakadLumina - Cagayan de Oro Lakad Challenge

Walk 10k steps daily around CDO!

## Resources
- users
- challenges
- challenge_participants
- daily_logs

## Rules
1. Need 10000 steps to PASS a daily log - else 409 FAIL
2. Cannot join completed/cancelled challenge - 409
3. Cannot join twice - UNIQUE(challenge_id, user_id) - 409

## API
- GET /api/challenges.php
- PUT /api/challenges.php (join)
- GET /api/daily_logs.php
- POST /api/daily_logs.php (log steps)
- GET /api/users.php

## Test
- Demo: admin / admin@123
- Students: 2026-0001 to 2026-0005 / student@123

## Run
- XAMPP > Apache + MySQL Start
- Import database.sql
- http://localhost/gabule-system/api/challenges.php