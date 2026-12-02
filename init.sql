CREATE DATABASE IF NOT EXISTS AirlineReservationDB;
USE AirlineReservationDB;

CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Airport (
    airport_id INT PRIMARY KEY,
    airport_code CHAR(3) NOT NULL UNIQUE,
    airport_name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL
);

CREATE TABLE Aircraft (
    aircraft_id INT PRIMARY KEY,
    model VARCHAR(50) NOT NULL,
    manufacturer VARCHAR(50) NOT NULL,
    seating_capacity INT NOT NULL CHECK (seating_capacity > 0)
);

CREATE TABLE Flight (
    flight_id INT AUTO_INCREMENT PRIMARY KEY,
    flight_number VARCHAR(10) NOT NULL,
    departure_airport_id INT NOT NULL,
    arrival_airport_id INT NOT NULL,
    aircraft_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    flight_status VARCHAR(20) DEFAULT 'Scheduled',
    FOREIGN KEY (departure_airport_id) REFERENCES Airport(airport_id) ON DELETE RESTRICT,
    FOREIGN KEY (arrival_airport_id) REFERENCES Airport(airport_id) ON DELETE RESTRICT,
    FOREIGN KEY (aircraft_id) REFERENCES Aircraft(aircraft_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_flight_airports CHECK (departure_airport_id <> arrival_airport_id),
    CONSTRAINT chk_flight_times CHECK (arrival_time > departure_time)
);

-- Seed Airports & Aircraft
INSERT INTO Airport VALUES
(1, 'DAC', 'Hazrat Shahjalal International Airport', 'Dhaka', 'Bangladesh'),
(2, 'CXB', 'Cox''s Bazar Airport', 'Cox''s Bazar', 'Bangladesh'),
(3, 'CGP', 'Shah Amanat International Airport', 'Chittagong', 'Bangladesh'),
(4, 'DXB', 'Dubai International Airport', 'Dubai', 'United Arab Emirates'),
(5, 'LHR', 'Heathrow Airport', 'London', 'United Kingdom'),
(6, 'SIN', 'Singapore Changi Airport', 'Singapore', 'Singapore');

INSERT INTO Aircraft VALUES
(1, 'Boeing 787-9 Dreamliner', 'Boeing', 298),
(2, 'Boeing 777-300ER', 'Boeing', 396),
(3, 'Airbus A350-900', 'Airbus', 315),
(4, 'Airbus A320neo', 'Airbus', 180),
(5, 'Boeing 737-800', 'Boeing', 162),
(6, 'Dash 8-Q400', 'De Havilland Canada', 74);

-- Seed Initial Flights
INSERT INTO Flight (flight_number, departure_airport_id, arrival_airport_id, aircraft_id, departure_time, arrival_time, flight_status) VALUES
('BG101', 1, 4, 2, '2026-12-10 08:30:00', '2026-12-10 12:45:00', 'Scheduled'),
('BG201', 1, 5, 1, '2026-12-11 09:15:00', '2026-12-11 15:45:00', 'Boarding'),
('BG301', 1, 6, 3, '2026-12-12 23:55:00', '2026-12-13 06:10:00', 'Delayed'),
('BG061', 1, 2, 6, '2026-12-14 10:00:00', '2026-12-14 11:05:00', 'Scheduled');