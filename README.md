# ✈️ Travel Agency Booking System

A web-based Travel Agency Booking System built with **PHP** and **MySQL** as a Database Systems Lab project. Users can book travel packages (transport + hotel rooms), check live availability, get a receipt and printable voucher, and look up old bookings by a unique Booking ID.

> **Database Systems Lab Project** · Course Code: CSE 208
> Department of Computer Science and Engineering, Bangladesh University of Business and Technology (BUBT)

| | |
|---|---|
| **Presented by** | Sadika Tabassum (ID: 20255103068), Refat Tasnim (ID: 20255103075), Mst. Maria Akter (ID: 20255103138) |
| **Submitted to** | Md. Shakil Ahmed, Lecturer, Department of CSE, BUBT |

🌐 **Live website:** https://travelagency.lovestoblog.com

---

## 📌 Project Overview

The system has two main features:

1. **Book Travel:** enter customer details, choose trip details, confirm the booking, and get a receipt with a printable voucher.
2. **View Booking:** find a previous booking by its Booking ID and print the voucher again.

## ✨ Features

- Dashboard with the number of destinations, partner hotels and bookings made
- Five travel destinations, each with five hotels (25 hotels in total)
- Three transport options (Bus, Train, Plane) and three room types (Single, Double, Family)
- 3-step booking form: Customer → Trip → Confirmation
- Mobile number, email and date validation (wrong input shows a message)
- Live seat and room availability, counted per date and destination
- Overbooking prevention: availability is checked again inside the transaction, just before saving
- 10% transport discount for 7 or more seats
- Automatic live price calculation
- Confirmation screen with edit customer, edit trip and cancel options
- Unique Booking ID (`BK` + 5 digits, example: `BK63022`)
- Safe saving with a database transaction (commit / rollback)
- Receipt on screen and printable voucher
- All SQL queries use prepared statements (PDO), so the input is safe

## 🛠️ Technologies Used

- PHP 8 (PDO)
- MySQL
- HTML, CSS and JavaScript (live seat / room counters)
- XAMPP (Apache + MySQL, local server)
- phpMyAdmin (database administration)
- Draw.io (ER diagram)
- InfinityFree (free web hosting)
- Git and GitHub (version control)

## 📍 Available Destinations

Cox Bazar · Sundarban · Saint Martin · Sajek · Sylhet

## 💰 Pricing

| Transport | Price per Seat |
|-----------|---------------:|
| Bus       | 500 BDT |
| Train     | 800 BDT |
| Plane     | 3000 BDT |

| Room Type | Price per Room |
|-----------|---------------:|
| Single    | 2000 BDT |
| Double    | 3500 BDT |
| Family    | 5000 BDT |

**Discount policy:** booking 7 or more seats gives a 10% discount on the transport cost only (rooms get no discount).

**Total Price = Room Cost + Transport Cost − Discount**

**Example:** 10 train seats + 1 Double room + 2 Family rooms

```
Train x 10 @ 800             8000 BDT
Transport discount (10%)    - 800 BDT
Double room x 1 @ 3500       3500 BDT
Family room x 2 @ 5000      10000 BDT
TOTAL                       20700 BDT
```

## 📂 Project Structure

```
Database-Systems-Project/
│
├── index.php                # starting file, joins the other files together
├── layout.php               # header, footer, icons, small form helpers
├── config.php               # database connection (default XAMPP settings)
├── functions.php            # prices, validation, availability queries, calculations
├── steps.php                # what happens on each button press (validate, edit, save)
├── views.php                # what the user sees in each booking step
├── receipt.php              # booking receipt and printable voucher
├── style.css                # design and colour theme
├── schema.sql               # database + tables + 25 hotels (local MySQL / XAMPP)
├── schema_for_hosting.sql   # same, without CREATE DATABASE (for web hosting)
│
├── Project Proposal.pdf                      # project proposal
├── Project Report.pdf                        # project report 
├── Travel Agency Booking System.pptx         # presentation (PowerPoint)
├── Travel Agency Booking System.pdf          # presentation (PDF)
├── Travel Agency Booking System Script.pdf   # presentation script
│
└── README.md
```

## 🚀 How to Run

**Requirements:** XAMPP (Apache + MySQL) or any server with PHP 8 and MySQL.

```bash
# 1. Clone the repository
git clone https://github.com/refattasnim/Database-Systems-Project.git

# 2. Copy the folder into XAMPP
#    C:\xampp\htdocs\Database-Systems-Project
```

**3. Create the database**

Start **Apache** and **MySQL** in the XAMPP Control Panel. Open `http://localhost/phpmyadmin`, click **Import**, choose `schema.sql` and click **Import**. The `travel_agency` database is created automatically.

Or from the command line:

```bash
mysql -u root -p < schema.sql
```

For a hosted database, import `schema_for_hosting.sql` instead (select your database first).

**4. Set the connection**

Open `config.php` and check the values (the defaults work with XAMPP):

```php
$DB_HOST = 'localhost';
$DB_NAME = 'travel_agency';
$DB_USER = 'root';
$DB_PASS = '';          // XAMPP default is an empty password
```

> If you use your own hosting, change these values to your host's database details. Never upload a real password to GitHub.

**5. Open the website**

```
http://localhost/Database-Systems-Project/
```

If you can see the Dashboard, everything is working.

**Troubleshooting**
- *Database error* → check that MySQL is started and `schema.sql` is imported.
- If your MySQL root user has a password, put it in `$DB_PASS` in `config.php`.

## 🖥️ Application Screens

1. **Dashboard:** counts of destinations, partner hotels and bookings, plus **Book Travel**, **View Booking** and **Exit** options.
2. **Book Travel:** the 3-step booking form with a step indicator.
3. **Receipt:** the final receipt with the Booking ID and a printable voucher.
4. **View Booking:** type a Booking ID to see the same receipt again. A wrong ID shows `Booking ID not found`.

## 📸 Application Workflow

1. Enter customer information (name, mobile, email, address).
2. Select travel date and destination.
3. Choose transport and number of seats.
4. Select a hotel and room types.
5. Review the booking summary, then choose:
   - **Confirm booking** to save
   - **Edit** customer details
   - **Edit** trip details
   - **Cancel booking**
6. Receive a Booking ID and receipt.
7. Print the voucher.

To see an old booking, open **View Booking** and type the ID.

## ✅ Input Validation

| Field | Rule |
|-------|------|
| Name / Address | Cannot be empty |
| Mobile | Bangladesh format, `+880` label shown, 10 digits after it. First digit 1, second digit 3 to 9 (operator code 013 to 019). Pasted `+8801712345678` or `01712345678` is cleaned automatically |
| Email | Small letters and numbers only, must end with `@gmail.com` |
| Date | `dd-mm-yyyy`, must be a real date (for example 31-02-2026 is rejected), past days cannot be chosen |
| Seats / Rooms | Limited to what is still available on the selected date |

## 🗂️ Database

Database name: `travel_agency`

| Table | Purpose |
|-------|---------|
| `hotels` | One row per hotel: single / double / family rooms and bus / train / plane seats. The seats of a destination are the sum of its hotels' rows |
| `bookings` | One row per booking: Booking ID, travel date, customer details, destination, vehicle, seats, hotel, total price, `created_at` |
| `booking_rooms` | Room type and quantity for each booking. Primary key is (`booking_id`, `room_type`) |

### Relationships and constraints

| Rule | Where | What it does |
|------|-------|--------------|
| 1 hotel → many bookings | `bookings.hotel_id` (FOREIGN KEY) | Only a real hotel can be booked |
| 1 booking → many room rows | `booking_rooms.booking_id` (FOREIGN KEY, `ON DELETE CASCADE`) | Deleting a booking deletes its rooms |
| `UNIQUE (destination, hotel)` | `hotels` | No duplicate hotel in a destination |
| `ENUM` | `vehicle`, `room_type` | Only the allowed values can be saved |
| `INDEX` | `bookings.created_at` | Faster searching by booking time |

To add a hotel or destination, insert a new row in the `hotels` table.

### Availability query

Rooms already booked in a hotel on a date (`JOIN` + `SUM` + `GROUP BY`):

```sql
SELECT r.room_type, SUM(r.qty)
FROM booking_rooms r
JOIN bookings b ON b.booking_id = r.booking_id
WHERE b.booking_date = ? AND b.hotel_id = ?
GROUP BY r.room_type;
```

**Rooms left** = hotel capacity − rooms booked on that date.
**Seats left** = destination capacity − seats booked on that date.

### Saving a booking (transaction)

```php
$pdo->beginTransaction();                       // START
// lock the hotels of this destination so two users cannot take the same seat
SELECT id FROM hotels WHERE destination = ? FOR UPDATE
// random Booking ID like BK45821; repeat if it already exists
// INSERT INTO bookings ... and INSERT INTO booking_rooms ...
$pdo->commit();                                 // everything worked → permanent
$pdo->rollBack();                               // something failed → undo everything
```

Either the whole booking is saved or nothing is saved.

## 🧠 How the Code Works

| Area | Files | What they do |
|------|-------|--------------|
| Start | `index.php` | Starts the session, loads all files and shows the correct step |
| Connection | `config.php` | Connects PHP to MySQL with PDO, shows a friendly error page if it fails |
| Prices and checks | `functions.php` | Price tables, `calc_cost`, mobile / email / date validation, availability counts |
| Booking logic | `steps.php` | Handles each button press: `submit_customer`, `submit_trip`, `submit_confirm`, `save_booking` |
| Pages | `views.php` | HTML of the customer, trip, confirmation and view-booking steps with live counters |
| Receipt | `receipt.php` | Receipt and printable voucher |
| Layout and design | `layout.php`, `style.css` | Same header, footer and icons on every page, blue and orange theme |
| Database | `schema.sql`, `schema_for_hosting.sql` | Tables, constraints and 25 hotels |

The page address never changes: the current step is remembered in the PHP **session**, and the matching step is drawn.

**Concepts practiced:** database design, primary / foreign / unique keys, ENUM and ON DELETE CASCADE, SQL joins and `GROUP BY`, database transactions with row locking, prepared statements (PDO), input validation, PHP sessions, web hosting.

## 🧾 Sample Output

**Receipt (shown on screen after confirming, and by View Booking):**

```
================================================
    TRAVEL AGENCY  -  Booking Confirmation
             BOOKING ID : BK63022
================================================
  CUSTOMER
  Name        : Refat Tasnim
  Mobile      : 01401609554
  Email       : refat@gmail.com
  Address     : Mirpur, Dhaka
------------------------------------------------
  TRIP DETAILS
  Travel date : 13-12-2026
  Destination : Cox Bazar
  Vehicle     : Train (10 seats)
  Hotel       : Sayeman Beach Resort
  Rooms       : Double x 1, Family x 2
------------------------------------------------
  PAYMENT
  Train x 10 @ 800                     8000 BDT
  Transport discount (10%)            - 800 BDT
  Double room x 1 @ 3500               3500 BDT
  Family room x 2 @ 5000              10000 BDT
------------------------------------------------
  TOTAL                               20700 BDT
================================================
  Booked on 11-12-2026 03:42 PM
  Please keep this voucher and show your Booking ID at check-in.
================================================
```

**Printable voucher:**

```
Travel Agency
Booking Voucher
Booking ID: BK63022
------------------------------------------------
CUSTOMER
  Name          Refat Tasnim
  Mobile        01401609554
  Email         refat@gmail.com
  Address       Mirpur, Dhaka

TRIP
  Travel date   13-12-2026
  Destination   Cox Bazar
  Vehicle       Train (10 seats)
  Hotel         Sayeman Beach Resort
  Rooms         Double x 1, Family x 2

PAYMENT
  Transport     8000 BDT
  Discount (10%)  - 800 BDT
  Rooms         13500 BDT
------------------------------------------------
  TOTAL         20700 BDT

Booked on 11-12-2026 03:42 PM. Please show your Booking ID at check-in.
```

## 👥 Team Contribution

| Member | Area | Responsibilities | Main Files |
|--------|------|------------------|------------|
| **Refat Tasnim** | Database and Backend | Database design (3 tables, keys, constraints), availability queries, booking save with transaction (commit / rollback), unique Booking ID, hotel data, database connection | `schema.sql`, `schema_for_hosting.sql`, `config.php`, `functions.php` (availability), `steps.php` (`save_booking`) |
| **Sadika Tabassum** | Booking Flow | 3-step booking form (customer details, trip details, confirmation), input validation, live seat and room availability, live total price and discount, edit and cancel options | `steps.php`, `functions.php` (validation, price), `views.php`, `index.php` |
| **Mst. Maria Akter** | User Interface and Design | Main window, header, footer, icons, colour theme, step indicator, reusable components, receipt and printable voucher | `layout.php`, `style.css`, `receipt.php` |

## 🔮 Possible Future Improvements

- Cancel or edit a booking after it is saved
- Search bookings by name or mobile number
- Support more email providers (not only `@gmail.com`)
- Admin login to add hotels and change prices without editing the database
- Online payment

## 📚 Academic Information

- **Project Title:** Travel Agency Booking System
- **Project Type:** Database Systems Lab Project
- **Course:** Database Systems Lab (Course Code: CSE 208)
- **Department:** Computer Science and Engineering
- **Institution:** Bangladesh University of Business and Technology (BUBT)

## 👨‍💻 Authors

Sadika Tabassum · Refat Tasnim · Mst. Maria Akter
Department of Computer Science and Engineering, BUBT

GitHub: [@refattasnim](https://github.com/refattasnim)

⭐ If you find this project useful, feel free to explore the source code.
