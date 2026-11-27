-- =====================================================
-- Lakad Lumina: Step Challenge Log
-- Developer: Jerome Gabule (BSIT-3A)
-- Organizer: Jerome Gabule
-- Participants: Ireneo, Jonathan, Popoy, Lord
-- Database: gabule_system
-- =====================================================

CREATE DATABASE IF NOT EXISTS gabule_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gabule_system;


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
--  PARTICIPANTS - 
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
--  CHALLENGES 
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
  status      ENUM('Active','Upcoming','Ended') DEFAULT 'Active',
  created_by  INT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- TABLE 4: CHALLENGE_PARTICIPANTS - Kinsa ni-join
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
-- TABLE 5: DAILY_LOGS - KEY FEATURE
-- Rule: 10000 = PASS, 1 log per day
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
-- SAMPLE DATA - USERS
-- Passwords: admin@123 / student@123 (hashed)
-- =====================================================
INSERT INTO users (name, email, password, role) VALUES
  ('Jerome Gabule', 'admin@admin.com', '$2y$12$lUUxQ/nH34q4bpZ.5uNY8.rDDEu2ycAzXFl/NJCp9ygyny2ZpMMRu', 'Organizer'),
  ('Ireneo Dagatan', 'ireneodagatan@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant'),
  ('Jonathan Villanueva', 'jonathanvillanueva@gmail.com', '$2y$12$fcBzzesZzsV7yMd7osRm8.UBeWyqzmZin8.PwakTm7a7topkAz87O', 'Participant');

-- =====================================================
-- SAMPLE DATA - PARTICIPANTS
-- =====================================================
INSERT INTO participants (name, email, student_id) VALUES
  ('Ireneo Dagatan', 'ireneodagatan@gmail.com', '2026-0001'),
  ('Jonathan Villanueva', 'jonathanvillanueva@gmail.com', '2026-0002'),
  ('Popoy Puasan', 'popoypuasan@gmail.com', '2026-0003'),
  ('Lord Bernales', 'lordbernales@gmail.com', '2026-0004');

-- =====================================================
-- SAMPLE DATA - CHALLENGES
-- =====================================================
INSERT INTO challenges (title, description, location, distance_km, points, start_date, end_date, status, created_by) VALUES
  ('Divisoria to Gaston Park Walk', 'Historic heart of CDO.', 'Downtown CDO', 2.50, 500, '2026-09-01', '2026-09-07', 'Active', 1),
  ('Rio de Oro Boulevard Sunset Walk', 'Golden-hour walk along river.', 'Rio de Oro Blvd', 5.00, 800, '2026-09-01', '2026-09-14', 'Active', 1),
  ('Uptown to Downtown Challenge', 'Ultimate CDO endurance walk.', 'Uptown - Downtown', 12.00, 1200, '2026-09-08', '2026-09-15', 'Upcoming', 1);

-- =====================================================
-- SAMPLE DATA - JOINS
-- =====================================================
INSERT INTO challenge_participants (challenge_id, participant_id) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 1), (2, 3);

-- =====================================================
-- SAMPLE DATA - DAILY LOGS
-- 4743 = FAIL, 12340 = PASS, 10980 = PASS, 10450 = PASS
-- =====================================================
INSERT INTO daily_logs (challenge_id, participant_id, user_id, log_date, steps, distance_km, notes, status) VALUES
  (1, 1, 2, '2026-09-01', 4743, 3.00, 'Morning walk Divisoria', 'FAIL'),
  (1, 2, 3, '2026-09-01', 12340, 8.50, 'Rio de Oro Sunset', 'PASS'),
  (1, 3, 2, '2026-09-02', 10980, 7.20, 'Gaston Park', 'PASS'),
  (1, 4, 2, '2026-09-03', 10450, 7.00, 'Divisoria', 'PASS');