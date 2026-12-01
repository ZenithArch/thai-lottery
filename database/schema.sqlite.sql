-- Thai Lottery Statistics & Randomizer Schema (SQLite)
-- Mirrors schema.mysql.sql for zero-config local execution when MySQL is stopped.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS draws (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  draw_date TEXT NOT NULL UNIQUE,
  draw_year INTEGER NOT NULL,
  draw_month INTEGER NOT NULL,
  draw_day INTEGER NOT NULL,
  first_prize TEXT NOT NULL,
  is_sample INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_draws_year ON draws (draw_year);
CREATE INDEX IF NOT EXISTS idx_draws_month_day ON draws (draw_month, draw_day);

CREATE TABLE IF NOT EXISTS draw_numbers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  draw_id INTEGER NOT NULL,
  draw_date TEXT NOT NULL,
  digit_length INTEGER NOT NULL,
  prize_type TEXT NOT NULL CHECK (prize_type IN ('top_2', 'bottom_2', 'top_3', 'front_3', 'bottom_3')),
  prize_slot INTEGER NOT NULL DEFAULT 1,
  number_value TEXT NOT NULL,
  sorted_digits TEXT NOT NULL,
  UNIQUE (draw_id, prize_type, prize_slot),
  FOREIGN KEY (draw_id) REFERENCES draws (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_stats_exact ON draw_numbers (digit_length, prize_type, draw_date, number_value);
CREATE INDEX IF NOT EXISTS idx_stats_sorted ON draw_numbers (digit_length, prize_type, draw_date, sorted_digits);
CREATE INDEX IF NOT EXISTS idx_stats_all_exact ON draw_numbers (digit_length, draw_date, number_value);
CREATE INDEX IF NOT EXISTS idx_stats_all_sorted ON draw_numbers (digit_length, draw_date, sorted_digits);
