# Overdrive - Car Culture Clothing Storefront

A responsive, automotive-themed clothing storefront and admin dashboard running on XAMPP (Apache + PHP + MySQL).

## Features

- **Storefront**: Home, Shop (with category filters), Cart, Checkout, Contact.
- **Admin Dashboard**: Secure login, Product CRUD, Media Library (upload images/videos).
- **Support**: Floating support widget on all pages.
- **Tech Stack**: PHP (Vanilla), MySQL, HTML5, CSS3, JavaScript.

## Installation Steps

1. **Setup XAMPP**:
   - Ensure XAMPP is installed and Apache/MySQL services are running.
   - Clone or move this project folder to `C:\xampp\htdocs\Overdrive`.

2. **Database Setup**:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Create a new database named `overdrive`.
   - Import the `overdrive.sql` file located in the project root.

3. **Configuration**:
   - Open `config.php` and verify the database settings match your environment (default: root/empty password).
   - Update SMTP settings in `config.php` if you want to test email functionality (optional).

4. **Access the Site**:
   - **Storefront**: [http://localhost/Overdrive/](http://localhost/Overdrive/)
   - **Admin Panel**: [http://localhost/Overdrive/admin/](http://localhost/Overdrive/admin/)

## Default Credentials

- **Admin Username**: `admin`
- **Admin Password**: `admin123`

## File Structure

- `admin/`: Admin dashboard files.
- `assets/`: CSS, JS, and Images.
- `inc/`: Reusable PHP includes (header, footer, db, auth).
- `uploads/`: Directory for uploaded media.
- `config.php`: Global configuration.
- `index.php`, `shop.php`, etc.: Frontend pages.

## Deployment Notes

- Change the `BASE_URL` in `config.php` when deploying to a live server.
- Change the default admin password immediately.
- Ensure the `uploads/` directory is writable.
