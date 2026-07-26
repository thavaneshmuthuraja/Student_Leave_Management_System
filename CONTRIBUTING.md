# 🤝 Contributing to Student Leave Management System

Thank you for your interest in contributing! Here's how to get started.

## 📋 Prerequisites

- PHP 8.1+
- MySQL 5.7+ or MariaDB 10.4+
- Composer
- Apache/Nginx (XAMPP, Laragon, or similar)

## 🚀 Setting Up Locally

1. **Fork** this repository and clone your fork:
   ```bash
   git clone https://github.com/YOUR_USERNAME/Student_Leave_Management_System.git
   cd Student_Leave_Management_System
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Configure the application:**
   ```bash
   cp config.example.php config.php
   # Edit config.php with your local credentials
   ```

4. **Import the database schema:**
   - Open phpMyAdmin
   - Create a new database: `leave_system_db`
   - Import `database/schema.sql`

5. **Start your local server** and visit:
   ```
   http://localhost/Student_Leave_Management_System/
   ```

## 📝 How to Contribute

1. Create a new branch from `main`:
   ```bash
   git checkout -b feature/your-feature-name
   ```

2. Make your changes — **do not commit `config.php`** or any files in `uploads/`.

3. Commit with a clear, descriptive message:
   ```bash
   git commit -m "feat: add email notification for leave cancellation"
   ```

4. Push and open a Pull Request against `main`.

## 🔐 Security Policy

Please read [SECURITY.md](SECURITY.md) before reporting security issues.

## 📌 Coding Guidelines

- Follow PSR-12 coding standards for PHP.
- Use `snake_case` for file names and variables.
- Keep business logic in PHP; keep presentation in HTML/CSS.
- Always sanitize user input using `sanitize_input()` from `config.php`.

## 🚫 What NOT to Commit

- `config.php` (credentials)
- `vendor/` folder (use `composer install`)
- Anything inside `uploads/` (user data)
- Debug files like `diagnose.php`
