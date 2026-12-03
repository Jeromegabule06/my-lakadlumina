-- =====================================================
-- DATABASE SCHEMA — imported by the hosting platform into its selected DB.
-- Do not add CREATE DATABASE or USE: the host chooses the database name.
--
-- HOW THE TABLES CONNECT:
-- users stores login identity and hashed passwords.
-- participants links a walking participant profile to a users row.
-- challenges stores the walking challenge and its date/status rules.
-- challenge_participants records which participant joined which challenge.
-- daily_logs stores that participant's step count for one challenge/date.
--
-- PHP endpoints read/write these exact table and column names. If you rename
-- a column here, update every SQL query that uses it in api/*.php as well.
-- =====================================================
-- Lakad Lumina: Step Challenge Log - FIXED
-- Developer: Jerome Gabule (BSIT-3A)
-- Organizer: Jerome Gabule
-- Participants: Ireneo, Jonathan, Popoy, Lord
-- Database: gabule_system
-- =====================================================

-- NOTE (FIXED for staging): No CREATE DATABASE / USE lines.
-- The server picks your database. Do NOT add them back.

DROP TABLE IF EXISTS daily_logs;
DROP TABLE IF EXISTS challenge_participants;
DROP TABLE IF EXISTS challenges;
DROP TABLE IF EXISTS participants;
DROP TABLE IF EXISTS users;

-- =====================================================
-- TABLE 1: USERS for login
-- =====================================================
CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('Organizer','Participant') NOT NULL DEFAULT 'Participant',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- PARTICIPANTS
-- =====================================================
CREATE TABLE participants (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NULL,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  student_id VARCHAR(30) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- CHALLENGES - FIXED DATES: 2026-01-01 to 2026-12-31
-- =====================================================
CREATE TABLE challenges (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description TEXT NULL,
  location    VARCHAR(150) NULL,
  distance_km DECIMAL(5,2) DEFAULT 0,
  points      INT DEFAULT 0,
  start_date  DATE NOT NULL,
  end_date    DATE NOT NULL,
  status      ENUM('Active','Completed','Cancelled') NOT NULL DEFAULT 'Active',
  created_by  INT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE 4: CHALLENGE_PARTICIPANTS
-- =====================================================
CREATE TABLE challenge_participants (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  challenge_id   INT NOT NULL,
  participant_id INT NOT NULL,
  joined_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_join (challenge_id, participant_id),
  FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
);

-- =====================================================
-- TABLE 5: DAILY_LOGS - 10000 = PASS, 1 log per day
-- =====================================================
CREATE TABLE daily_logs (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  challenge_id   INT NOT NULL,
  participant_id INT NOT NULL,
  user_id        INT NULL,
  log_date       DATE NOT NULL,
  steps          INT NOT NULL,
  distance_km    DECIMAL(5,2) NOT NULL,
  notes          VARCHAR(255) NULL,
  status         ENUM('PASS','FAIL') NOT NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_one_log_per_day (challenge_id, participant_id, log_date),
  FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- SAMPLE DATA - USERS - FIXED: 5 users na tanan
-- Passwords: admin@123 / student@123 (hashed)
-- =====================================================
INSERT INTO users (name, email, password, role) VALUES
  ('Jerome Gabule', 'admin@admin.com', '$2y$12$lUUxQ/nH34q4bpZ.5uNY8.rDDEu2ycAzXFl/NJCp9ygyny2ZpMMRu', 'Organizer'),
  ('Ireneo Dagatan', 'ireneodagatan@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant'),
  ('Jonathan Villanueva', 'jonathanvillanueva@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant'),
  ('Popoy Puasan', 'popoypuasan@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant'),
  ('Lord Bernales', 'lordbernales@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant');

-- =====================================================
-- SAMPLE DATA - PARTICIPANTS - FIXED: naa nay user_id
-- =====================================================
INSERT INTO participants (id, user_id, name, email, student_id) VALUES
  (1, 2, 'Ireneo Dagatan', 'ireneodagatan@gmail.com', '2026-0001'),
  (2, 3, 'Jonathan Villanueva', 'jonathanvillanueva@gmail.com', '2026-0002'),
  (3, 4, 'Popoy Puasan', 'popoypuasan@gmail.com', '2026-0003'),
  (4, 5, 'Lord Bernales', 'lordbernales@gmail.com', '2026-0004');

-- =====================================================
-- SAMPLE DATA - CHALLENGES - FIXED: Tibuok tuig na!
-- =====================================================
INSERT INTO challenges (title, description, location, distance_km, points, start_date, end_date, status, created_by) VALUES
  ('Divisoria to Gaston Park Walk', 'Historic heart of CDO.', 'Downtown CDO', 2.50, 500, '2026-01-01', '2026-12-31', 'Active', 1),
  ('Rio de Oro Boulevard Sunset Walk', 'Golden-hour walk along river.', 'Rio de Oro Blvd', 5.00, 800, '2026-01-01', '2026-12-31', 'Active', 1),
  ('Uptown to Downtown Challenge', 'Ultimate CDO endurance walk.', 'Uptown - Downtown', 12.00, 1200, '2026-01-01', '2026-12-31', 'Active', 1);

-- =====================================================
-- SAMPLE DATA - JOINS
-- =====================================================
INSERT INTO challenge_participants (challenge_id, participant_id) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 1), (2, 3);

-- =====================================================
-- SAMPLE DATA - DAILY LOGS - FIXED user_id
-- =====================================================
INSERT INTO daily_logs (challenge_id, participant_id, user_id, log_date, steps, distance_km, notes, status) VALUES
  (1, 1, 2, '2026-09-01', 4743, 3.00, 'Morning walk Divisoria', 'FAIL'),
  (1, 2, 3, '2026-09-01', 12340, 8.50, 'Rio de Oro Sunset', 'PASS'),
  (1, 3, 4, '2026-09-02', 10980, 7.20, 'Gaston Park', 'PASS'),
  (1, 4, 5, '2026-09-03', 10450, 7.00, 'Divisoria', 'PASS');
