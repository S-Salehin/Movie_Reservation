-- Create database schema for Film Club Seat Reservation
-- Use this to initialize your MySQL/MariaDB database

-- Movies list (managed by manager portal)
CREATE TABLE IF NOT EXISTS movies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reservations table: one row per booking
-- seats_csv stores comma-separated seat labels (e.g., 'A4,A5')
CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  movie_id INT NOT NULL,
  student_id VARCHAR(100) NOT NULL,
  seats_csv VARCHAR(255) NOT NULL,
  group_size TINYINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movie FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  CONSTRAINT uq_student_movie UNIQUE (student_id, movie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Helpful seed data
INSERT INTO movies (name) VALUES
  ('Spider-Man: No Way Home'),
  ('Your Name'),
  ('The Batman'),
  ('A Silent Voice')
ON DUPLICATE KEY UPDATE name = VALUES(name);
