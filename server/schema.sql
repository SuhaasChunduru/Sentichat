CREATE DATABASE IF NOT EXISTS login CHARACTER SET utf8mb4;
USE login;

CREATE TABLE IF NOT EXISTS users (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  firstName VARCHAR(50)  NOT NULL,
  lastName  VARCHAR(50)  NOT NULL,
  email     VARCHAR(100) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL          -- password_hash() output, never the password
);
