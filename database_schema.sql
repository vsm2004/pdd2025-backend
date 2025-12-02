-- StayGenie Database Schema (MySQL)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  auth_type ENUM('manual','google') DEFAULT 'manual',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS hotels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  location VARCHAR(200),
  address VARCHAR(255),
  rating DECIMAL(3,2),
  price DECIMAL(10,2),
  amenities TEXT,
  image_url VARCHAR(255),
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS resorts LIKE hotels;
CREATE TABLE IF NOT EXISTS tour_agencies LIKE hotels;
CREATE TABLE IF NOT EXISTS business_stays LIKE hotels;

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  place_id INT,
  room_name VARCHAR(200),
  place_type ENUM('hotel','resort','vacation','business') DEFAULT 'hotel',
  price DECIMAL(10,2) NOT NULL,
  check_in DATE,
  check_out DATE,
  location VARCHAR(200),
  features TEXT,
  booking_id VARCHAR(40) UNIQUE,
  status ENUM('pending','paid','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id VARCHAR(40) NOT NULL,
  method ENUM('upi','credit_card','visa') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('initiated','success','failed') DEFAULT 'initiated',
  transaction_ref VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  feedback_text TEXT NOT NULL,
  sentiment VARCHAR(20),
  sentiment_confidence DECIMAL(4,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS ai_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  channel ENUM('chat','voice') NOT NULL,
  input_text TEXT,
  ai_response TEXT,
  meta JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


