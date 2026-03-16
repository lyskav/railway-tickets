-- Создание БД
CREATE DATABASE IF NOT EXISTS railway_tickets CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE railway_tickets;

-- Станции (20+)
CREATE TABLE stations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    code VARCHAR(10) UNIQUE NOT NULL,
    region VARCHAR(100),
    timezone VARCHAR(50) DEFAULT 'Europe/Moscow'
);

INSERT INTO stations (name, city, code, region) VALUES
('Москва-Пассажирская', 'Москва', 'MOW', 'Центральный ФО'),
('Санкт-Петербург-Главный', 'Санкт-Петербург', 'SPB', 'Северо-Западный ФО'),
('Нижний Новгород', 'Нижний Новгород', 'NNV', 'Приволжский ФО'),
('Казань-Пассажирская', 'Казань', 'KZN', 'Приволжский ФО'),
('Самара', 'Самара', 'SAM', 'Приволжский ФО'),
('Екатеринбург', 'Екатеринбург', 'EKB', 'Уральский ФО'),
('Новосибирск-Главный', 'Новосибирск', 'OVB', 'Сибирский ФО'),
('Красноярск', 'Красноярск', 'KRS', 'Сибирский ФО'),
('Иркутск', 'Иркутск', 'IRK', 'Сибирский ФО'),
('Владивосток', 'Владивосток', 'VVO', 'Дальневосточный ФО'),
('Ростов-на-Дону', 'Ростов-на-Дону', 'ROV', 'Южный ФО'),
('Краснодар', 'Краснодар', 'KRR', 'Южный ФО'),
('Сочи', 'Сочи', 'AER', 'Южный ФО'),
('Воронеж', 'Воронеж', 'VOZ', 'Центральный ФО'),
('Волгоград', 'Волгоград', 'VOG', 'Южный ФО'),
('Пермь', 'Пермь', 'PEE', 'Приволжский ФО'),
('Уфа', 'Уфа', 'UFA', 'Приволжский ФО'),
('Челябинск', 'Челябинск', 'CEK', 'Уральский ФО'),
('Омск', 'Омск', 'OMS', 'Сибирский ФО'),
('Тюмень', 'Тюмень', 'TJM', 'Уральский ФО'),
('Томск', 'Томск', 'TOF', 'Сибирский ФО'),
('Оренбург', 'Оренбург', 'REN', 'Приволжский ФО');

-- Поезда
CREATE TABLE trains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(20) NOT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('sapsan', 'firmenny', 'passenger', 'express') NOT NULL,
    carriages_count INT NOT NULL DEFAULT 10,
    seats_per_carriage INT NOT NULL DEFAULT 54,
    has_economy BOOLEAN DEFAULT TRUE,
    has_coupe BOOLEAN DEFAULT FALSE,
    has_luxury BOOLEAN DEFAULT FALSE
);

INSERT INTO trains (number, name, type, carriages_count, seats_per_carriage, has_economy, has_coupe, has_luxury) VALUES
('001А', 'Красная стрела', 'firmenny', 16, 36, TRUE, TRUE, TRUE),
('002А', 'Красная стрела', 'firmenny', 16, 36, TRUE, TRUE, TRUE),
('059А', 'Волга', 'express', 12, 54, TRUE, TRUE, FALSE),
('103А', 'Северная Пальмира', 'passenger', 14, 54, TRUE, TRUE, TRUE),
('701Н', 'Ласточка', 'sapsan', 10, 68, TRUE, FALSE, FALSE),
('702А', 'Сапсан', 'sapsan', 10, 68, TRUE, TRUE, TRUE),
('754А', 'Сапсан', 'sapsan', 10, 68, TRUE, TRUE, TRUE),
('026А', 'Мегаполис', 'firmenny', 14, 36, TRUE, TRUE, TRUE),
('004А', 'Смена', 'firmenny', 16, 36, FALSE, TRUE, TRUE),
('020У', 'Урал', 'express', 16, 54, TRUE, TRUE, TRUE),
('055Ы', 'Енисей', 'express', 14, 54, TRUE, TRUE, FALSE),
('061М', 'Владивосток', 'express', 18, 36, TRUE, TRUE, TRUE),
('097С', 'Полярная стрела', 'express', 14, 54, TRUE, TRUE, TRUE),
('109В', 'Воронеж', 'express', 12, 68, TRUE, FALSE, FALSE);

-- Маршруты
CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_id INT NOT NULL,
    departure_station_id INT NOT NULL,
    arrival_station_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    price_economy DECIMAL(10,2) NOT NULL,
    price_coupe DECIMAL(10,2) DEFAULT 0,
    price_luxury DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (train_id) REFERENCES trains(id),
    FOREIGN KEY (departure_station_id) REFERENCES stations(id),
    FOREIGN KEY (arrival_station_id) REFERENCES stations(id)
);

-- Генерация маршрутов на ближайшие 30 дней
INSERT INTO routes (train_id, departure_station_id, arrival_station_id, departure_time, arrival_time, price_economy, price_coupe, price_luxury)
SELECT 
    FLOOR(1 + RAND() * 14) as train_id,
    FLOOR(1 + RAND() * 22) as from_id,
    FLOOR(1 + RAND() * 22) as to_id,
    DATE_ADD(CURDATE(), INTERVAL FLOOR(RAND() * 30) DAY) + INTERVAL FLOOR(6 + RAND() * 18) HOUR as dep,
    DATE_ADD(CURDATE(), INTERVAL FLOOR(RAND() * 30) DAY) + INTERVAL FLOOR(10 + RAND() * 20) HOUR as arr,
    FLOOR(1500 + RAND() * 4000) as econ,
    FLOOR(3000 + RAND() * 6000) as coup,
    FLOOR(7000 + RAND() * 8000) as lux
FROM information_schema.tables LIMIT 50;

-- Пользователи
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    passport VARCHAR(20),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Админ (пароль: admin123)
INSERT INTO users (login, password, email, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@railway.ru', 'Администратор', 'admin');

-- Тестовые пользователи
INSERT INTO users (login, password, email, full_name, phone) VALUES
('ivanov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ivan@mail.ru', 'Иванов Иван Иванович', '+79001234567'),
('petrov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petr@mail.ru', 'Петров Петр Петрович', '+79007654321'),
('sidorova', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sidorova@mail.ru', 'Сидорова Анна Михайловна', '+79112223344');

-- Билеты (100+ записей)
CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    route_id INT NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_passport VARCHAR(20) NOT NULL,
    seat_type ENUM('economy', 'coupe', 'luxury') NOT NULL,
    seat_number VARCHAR(10),
    carriage_number INT,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('booked', 'paid', 'cancelled', 'completed') DEFAULT 'booked',
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    payment_date TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (route_id) REFERENCES routes(id)
);

-- Генерация 100 билетов
INSERT INTO tickets (user_id, route_id, passenger_name, passenger_passport, seat_type, seat_number, carriage_number, price, status, booking_date)
SELECT 
    FLOOR(1 + RAND() * 4) as user_id,
    FLOOR(1 + RAND() * 50) as route_id,
    ELT(FLOOR(1 + RAND() * 3), 'Иванов Иван Иванович', 'Петров Петр Петрович', 'Сидорова Анна Михайловна') as name,
    ELT(FLOOR(1 + RAND() * 3), '4515 123456', '4515 654321', '4515 789012') as passport,
    ELT(FLOOR(1 + RAND() * 3), 'economy', 'coupe', 'luxury') as type,
    CONCAT(FLOOR(1 + RAND() * 10), FLOOR(1 + RAND() * 4)) as seat,
    FLOOR(1 + RAND() * 10) as wagon,
    FLOOR(1500 + RAND() * 10000) as price,
    ELT(FLOOR(1 + RAND() * 4), 'booked', 'paid', 'completed', 'cancelled') as status,
    DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 30) DAY) as date
FROM information_schema.tables LIMIT 100;