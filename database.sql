-- ACTIVITY #3 - LakadLumina Database
-- RULE: Need 10000 steps to PASS a daily log
-- 10500 steps = PASS, 8200 steps = FAIL, 12000 steps = PASS

DROP TABLE IF EXISTS daily_logs;
DROP TABLE IF EXISTS challenge_participants;
DROP TABLE IF EXISTS challenges;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('organizer','participant') NOT NULL DEFAULT 'participant',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE challenges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  organizer_id INT NOT NULL,
  start_date DATE,
  end_date DATE,
  status ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE challenge_participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  challenge_id INT NOT NULL,
  user_id INT NOT NULL,
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('joined','completed','dropped') NOT NULL DEFAULT 'joined',
  UNIQUE KEY unique_join (challenge_id, user_id),
  FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE daily_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  challenge_id INT NOT NULL,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  steps INT DEFAULT 0,
  distance_km DECIMAL(6,2) DEFAULT 0,
  notes TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SAMPLE USERS
INSERT INTO users (name, email, password, role) VALUES
('Jerome Gabule', 'jeromegabule335@gmail.com', 'password123', 'organizer'),
('Jonathan Villanueva', 'jonathanvillanueva@gmail.com', 'password123', 'participant'),
('Ireneo Dagatan', 'ireneodagatan@gmail.com', 'password123', 'participant'),
('Popoy Puasan', 'popoypuasan@gmail.com', 'password123', 'participant');

-- SAMPLE CHALLENGES - 1 active (PASS rule: can still join), 1 completed
INSERT INTO challenges (title, description, organizer_id, start_date, end_date, status) VALUES
('Cagayan de Oro Lakad Challenge', 'Walk 10k steps daily around CDO!', 1, '2026-11-25', '2026-12-25', 'active'),
('Weekend Hiking Challenge', 'Hike Malasag Eco Trail every weekend', 1, '2026-11-28', '2026-12-28', 'completed');

-- SAMPLE PARTICIPANTS
INSERT INTO challenge_participants (challenge_id, user_id, status) VALUES
(1, 2, 'joined'),
(1, 3, 'joined'),
(1, 4, 'completed'),
(2, 2, 'completed'),
(2, 3, 'dropped');

-- SAMPLE DAILY LOGS
-- RULE TEST: Need 10000 steps to PASS
-- Jonathan 10500 = PASS, Ireneo 8200 = FAIL, Popoy 12000 = PASS
INSERT INTO daily_logs (challenge_id, user_id, log_date, steps, distance_km, notes) VALUES
(1, 2, '2026-11-24', 10500, 7.50, 'Walked around Divisoria - PASS'),
(1, 3, '2026-11-24', 8200, 5.80, 'Morning walk in Gaston Park - FAIL, kulang steps'),
(1, 4, '2026-11-24', 12000, 8.20, 'Walked to SM CDO - PASS');