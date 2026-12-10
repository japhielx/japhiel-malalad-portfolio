# Japhiel Malalad — Portfolio

Personal portfolio website featuring project and lab showcases, resume download, and a PHP/PHPMailer contact form protected with Google reCAPTCHA v2 and server-side credential isolation.

## Project Structure

- `index.html` — Main portfolio page and contact form markup
- `send-mail.php` — Server-side form validation, reCAPTCHA v2 verification, and PHPMailer SMTP sender
- `src/` — PHPMailer library files (`Exception.php`, `PHPMailer.php`, `SMTP.php`)
- `assets/` — Stylesheets (`css/`), scripts (`js/`), images (`img/`), and resume PDF (`pdf/`)
- `.htaccess` — Apache/LiteSpeed rule blocking direct web access to `secrets.php`
- `.gitignore` — Excludes `secrets.php` and local/untracked files from version control
- `secrets.php` — Created locally or on the server (ignored by Git); stores SMTP password and reCAPTCHA secret key

## Contact Form & Security Setup

1. **Create `secrets.php`** in the project root (or outside the public web root and update the path in `send-mail.php`):

   ```php
   <?php
   declare(strict_types=1);

   return [
       'smtp_password'    => 'your-smtp-password',
       'recaptcha_secret' => 'your-recaptcha-secret-key',
   ];
   ```
