-- WAYFARER Travel Management System - MySQL / MariaDB
-- Import this file in phpMyAdmin. It creates the database and sample data.
CREATE DATABASE IF NOT EXISTS travel_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travel_management;

CREATE TABLE Users(
 UserID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 Name VARCHAR(120) NOT NULL,
 Email VARCHAR(150) NOT NULL UNIQUE,
 Phone VARCHAR(30) NULL,
 PasswordHash VARCHAR(255) NOT NULL,
 Role VARCHAR(20) NOT NULL DEFAULT 'Customer' CHECK(Role IN('Customer','Admin')),
 IsActive TINYINT(1) NOT NULL DEFAULT 1,
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE Destinations(
 DestinationID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 Name VARCHAR(120) NOT NULL,
 Country VARCHAR(100) NOT NULL,
 Description TEXT NULL,
 ImageURL VARCHAR(500) NULL,
 IsActive TINYINT(1) NOT NULL DEFAULT 1,
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE TravelPackages(
 PackageID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 DestinationID INT NOT NULL REFERENCES Destinations(DestinationID),
 Name VARCHAR(120) NOT NULL,
 Description TEXT NULL,
 DurationDays INT NOT NULL CHECK(DurationDays>0),
 Price DECIMAL(12,2) NOT NULL CHECK(Price>=0),
 ImageURL VARCHAR(500) NULL,
 IsActive TINYINT(1) NOT NULL DEFAULT 1,
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE PackageServices(
 ServiceID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 PackageID INT NOT NULL REFERENCES TravelPackages(PackageID),
 ServiceName VARCHAR(120) NOT NULL,
 Description VARCHAR(500) NULL
);
CREATE TABLE Bookings(
 BookingID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 UserID INT NOT NULL REFERENCES Users(UserID),
 PackageID INT NULL REFERENCES TravelPackages(PackageID),
 BookingDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 TravelDate DATE NOT NULL,
 NumberOfTravelers INT NOT NULL CHECK(NumberOfTravelers>0),
 TotalAmount DECIMAL(12,2) NOT NULL CHECK(TotalAmount>=0),
 Status VARCHAR(20) NOT NULL DEFAULT 'Pending' CHECK(Status IN('Pending','Confirmed','Cancelled','Completed'))
);
CREATE TABLE BookingDetails(
 BookingDetailID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 BookingID INT NOT NULL REFERENCES Bookings(BookingID),
 TravelerName VARCHAR(120) NOT NULL,
 TravelerAge INT NULL CHECK(TravelerAge IS NULL OR TravelerAge>=0),
 PassportNumber VARCHAR(50) NULL
);
CREATE TABLE Hotels(
 HotelID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 DestinationID INT NOT NULL REFERENCES Destinations(DestinationID),
 HotelName VARCHAR(150) NOT NULL,
 Address VARCHAR(300) NULL,
 Description TEXT NULL,
 PricePerNight DECIMAL(12,2) NOT NULL CHECK(PricePerNight>=0),
 IsActive TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE Rooms(
 RoomID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 HotelID INT NOT NULL REFERENCES Hotels(HotelID),
 RoomType VARCHAR(80) NOT NULL,
 Capacity INT NOT NULL CHECK(Capacity>0),
 PricePerNight DECIMAL(12,2) NOT NULL CHECK(PricePerNight>=0),
 IsAvailable TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE HotelReservations(
 ReservationID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 BookingID INT NOT NULL REFERENCES Bookings(BookingID),
 RoomID INT NOT NULL REFERENCES Rooms(RoomID),
 CheckIn DATE NOT NULL,
 CheckOut DATE NOT NULL,
 Guests INT NOT NULL CHECK(Guests>0),
 Status VARCHAR(20) NOT NULL DEFAULT 'Pending',
 CHECK(CheckOut>CheckIn)
);
CREATE TABLE Transport(
 TransportID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 TransportType VARCHAR(80) NOT NULL,
 ProviderName VARCHAR(120) NULL,
 Description VARCHAR(500) NULL,
 Price DECIMAL(12,2) NOT NULL CHECK(Price>=0),
 IsActive TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE Payments(
 PaymentID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 BookingID INT NOT NULL REFERENCES Bookings(BookingID),
 Amount DECIMAL(12,2) NOT NULL CHECK(Amount>0),
 PaymentMethod VARCHAR(40) NOT NULL,
 PaymentStatus VARCHAR(255) NOT NULL DEFAULT 'Pending' CHECK(PaymentStatus IN('Pending','Paid','Failed','Refunded')),
 TransactionReference VARCHAR(100) NULL,
 PaymentDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE Reviews(
 ReviewID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 UserID INT NOT NULL REFERENCES Users(UserID),
 DestinationID INT NOT NULL REFERENCES Destinations(DestinationID),
 Rating INT NOT NULL CHECK(Rating BETWEEN 1 AND 5),
 Comment VARCHAR(1000) NULL,
 ReviewDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE Coupons(
 CouponID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 Code VARCHAR(30) NOT NULL UNIQUE,
 DiscountPercent DECIMAL(5,2) NOT NULL CHECK(DiscountPercent BETWEEN 0 AND 100),
 ValidFrom DATE NOT NULL,
 ValidTo DATE NOT NULL,
 IsActive TINYINT(1) NOT NULL DEFAULT 1,
 CHECK(ValidTo>=ValidFrom)
);
CREATE TABLE BookingHistory(
 HistoryID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 BookingID INT NOT NULL REFERENCES Bookings(BookingID),
 OldStatus VARCHAR(20) NULL,
 NewStatus VARCHAR(20) NOT NULL,
 ChangedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ChangedBy VARCHAR(128) NOT NULL DEFAULT CURRENT_USER
);


-- Trigger: automatically preserve booking status history.
DELIMITER $$
CREATE TRIGGER trg_Booking_StatusHistory
AFTER UPDATE ON Bookings
FOR EACH ROW
BEGIN
  IF NOT (OLD.Status <=> NEW.Status) THEN
    INSERT INTO BookingHistory(BookingID, OldStatus, NewStatus)
    VALUES(NEW.BookingID, OLD.Status, NEW.Status);
  END IF;
END$$

-- Function: calculate package cost for number of travelers.
CREATE FUNCTION fn_BookingCost(p_PackageID INT, p_Travelers INT)
RETURNS DECIMAL(12,2)
DETERMINISTIC
READS SQL DATA
BEGIN
  DECLARE v_Cost DECIMAL(12,2) DEFAULT 0;
  SELECT IFNULL(Price * p_Travelers, 0) INTO v_Cost
  FROM TravelPackages WHERE PackageID = p_PackageID;
  RETURN IFNULL(v_Cost, 0);
END$$

-- Stored procedure: create a booking with validation and transaction handling.
CREATE PROCEDURE usp_CreateBooking(
  IN p_UserID INT, IN p_PackageID INT, IN p_TravelDate DATE,
  IN p_Travelers INT, OUT p_BookingID INT
)
BEGIN
  DECLARE v_Price DECIMAL(12,2);
  IF p_TravelDate <= CURDATE() THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Travel date must be in the future'; END IF;
  IF p_Travelers <= 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Traveler count must be positive'; END IF;
  IF NOT EXISTS(SELECT 1 FROM Users WHERE UserID=p_UserID AND IsActive=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer does not exist'; END IF;
  SELECT Price INTO v_Price FROM TravelPackages WHERE PackageID=p_PackageID AND IsActive=1;
  IF v_Price IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Package is unavailable'; END IF;
  START TRANSACTION;
  INSERT INTO Bookings(UserID,PackageID,TravelDate,NumberOfTravelers,TotalAmount,Status)
  VALUES(p_UserID,p_PackageID,p_TravelDate,p_Travelers,v_Price*p_Travelers,'Pending');
  SET p_BookingID=LAST_INSERT_ID();
  COMMIT;
END$$
DELIMITER ;

-- Views: customer booking summary and admin payment report.
CREATE OR REPLACE VIEW vw_CustomerBookingSummary AS
SELECT u.UserID,u.Name AS CustomerName,u.Email,b.BookingID,b.TravelDate,
       b.NumberOfTravelers,b.TotalAmount,b.Status,p.Name AS PackageName
FROM Users u JOIN Bookings b ON b.UserID=u.UserID
LEFT JOIN TravelPackages p ON p.PackageID=b.PackageID;

CREATE OR REPLACE VIEW vw_PaymentReport AS
SELECT p.PaymentID,p.BookingID,u.Name AS CustomerName,p.Amount,
       p.PaymentMethod,p.PaymentStatus,p.PaymentDate
FROM Payments p JOIN Bookings b ON b.BookingID=p.BookingID
JOIN Users u ON u.UserID=b.UserID;

-- Indexes
CREATE INDEX IX_TravelPackages_Destination ON TravelPackages(DestinationID,IsActive);
CREATE INDEX IX_Bookings_User_Date ON Bookings(UserID,BookingDate);
CREATE INDEX IX_Bookings_Status ON Bookings(Status);
CREATE INDEX IX_Payments_Booking_Status ON Payments(BookingID,PaymentStatus);
CREATE INDEX IX_Hotels_Destination ON Hotels(DestinationID,IsActive);

/* Sample data */
INSERT INTO Destinations(Name,Country,Description,ImageURL) VALUES
('Hunza Valley','Pakistan','Mountain scenery, lakes and rich local culture.','https://images.unsplash.com/photo-1589308078059-be1415eab4c3?w=1000'),
('Skardu','Pakistan','A dramatic landscape of mountains, lakes and valleys.','https://images.unsplash.com/photo-1597074866923-dc0589150358?w=1000'),
('Istanbul','Türkiye','A historic city connecting Europe and Asia.','https://images.unsplash.com/photo-1524231757912-21f4fe3a7200?w=1000'),
('Bali','Indonesia','Tropical beaches, temples and lush landscapes.','https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1000');
INSERT INTO TravelPackages(DestinationID,Name,Description,DurationDays,Price,ImageURL) VALUES
(1,'Hunza Discovery','Explore Karimabad, Attabad Lake and the mountain views.',5,65000,'https://images.unsplash.com/photo-1589308078059-be1415eab4c3?w=1000'),
(2,'Skardu Escape','Discover lakes, forts and unforgettable mountain scenery.',6,85000,'https://images.unsplash.com/photo-1597074866923-dc0589150358?w=1000'),
(3,'Istanbul Heritage','A city break through history, food and culture.',4,120000,'https://images.unsplash.com/photo-1524231757912-21f4fe3a7200?w=1000'),
(4,'Bali Retreat','A relaxing tropical escape with curated experiences.',7,195000,'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1000');
INSERT INTO PackageServices(PackageID,ServiceName,Description) VALUES
(1,'Accommodation','Hotel stay during the tour'),(1,'Transport','Local transport'),(2,'Guided tour','Local guided sightseeing');
INSERT INTO Hotels(DestinationID,HotelName,Address,Description,PricePerNight) VALUES
(1,'Hunza View Hotel','Karimabad, Hunza','Comfortable stay with mountain views.',12000),
(2,'Skardu Mountain Lodge','Skardu city','A peaceful base for exploring Skardu.',15000),
(3,'Bosphorus City Hotel','Istanbul','City accommodation close to historic attractions.',22000);
INSERT INTO Rooms(HotelID,RoomType,Capacity,PricePerNight) VALUES
(1,'Deluxe Double',2,14000),(1,'Family Suite',4,22000),(2,'Mountain View',2,16000),(3,'Standard Double',2,22000);
INSERT INTO Transport(TransportType,ProviderName,Description,Price) VALUES
('Private Car','Wayfarer Fleet','Private intercity transfer.',18000),
('Tourist Van','Northern Routes','Shared group transport.',7500),
('Airport Transfer','City Connect','Airport pickup and drop-off.',5000);
INSERT INTO Coupons(Code,DiscountPercent,ValidFrom,ValidTo) VALUES
('WELCOME10',10,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 90 DAY));

-- Admin account: register normally, then promote the user:
-- UPDATE Users SET Role='Admin' WHERE Email='your-admin-email@example.com';
