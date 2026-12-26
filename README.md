# Non-Profit Organization Management System

A web application for managing a non-profit's donors, donations, projects, volunteers and beneficiaries. Built for a Web Engineering course.

## Features
- Secure login with hashed passwords
- **Admin:** adds and manages records and creates staff accounts
- **Staff:** view records
- Dashboard with profile photo and account menu
- Donors: add, search, edit and delete
- Donations: record amount, purpose and date
- Projects: created from donation purposes, with status Planned, Ongoing or Completed
- Volunteers and beneficiaries linked to projects
- Completed projects are locked against changes

## Built With
HTML, CSS, JavaScript, PHP and MySQL/MariaDB (XAMPP)

## Setup
1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy the project into `C:\xampp\htdocs\npo`.
3. In phpMyAdmin, create a database named `npo_db`, select it and import `npo_db.sql`.
4. Create `setup.php` in the project folder with this code, choosing your own password:

```php
<?php
require "db.php";
$hash = password_hash("ChangeThisPassword", PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role) VALUES ('System Admin', 'admin', ?, 'admin')");
$stmt->bind_param("s", $hash);
$stmt->execute();
echo "Admin created";
```

5. Visit `http://localhost/npo/setup.php` once, then **delete the file**.
6. Log in at `http://localhost/npo/login.php` as `admin`.

## Planned Improvements
Expenses, reports, password change and staff management.