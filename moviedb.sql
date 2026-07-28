-- Create Database
CREATE DATABASE movie_db;
GO

USE movie_db;
GO

-- Users Table
CREATE TABLE users (
    id INT IDENTITY(1,1) PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'user', -- SSMS doesn't support ENUM naturally
    created_at DATETIME DEFAULT GETDATE(),
    CONSTRAINT chk_role CHECK (role IN ('user', 'admin'))
);

-- Movies Table
CREATE TABLE movies (
    id INT IDENTITY(1,1) PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    genre VARCHAR(100),
    director VARCHAR(100),
    release_year INT,
    description VARCHAR(MAX), -- Changed from TEXT
    poster_url VARCHAR(255),
    rating DECIMAL(3,1),
    added_at DATETIME DEFAULT GETDATE()
);

-- Watchlist Table
CREATE TABLE watchlist (
    id INT IDENTITY(1,1) PRIMARY KEY,
    user_id INT,
    movie_id INT,
    added_at DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- Contact Messages Table
CREATE TABLE contact_messages (
    id INT IDENTITY(1,1) PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    message VARCHAR(MAX),
    sent_at DATETIME DEFAULT GETDATE()
);

-- Seed admin user (password: admin123)
INSERT INTO users (username, email, password, role)
VALUES ('admin', 'admin@movies.com', admin123, 'admin');
GO
-- DROP TABLE users
-- DROP TABLE movies
-- DROP TABLE watchlist
-- DROP TABLE contact_messages