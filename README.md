# Online Voting System
DEVOTHA CHARLES KABATILA
 14320039/T.24
   ICTM_02
## Files

- `index.php` - redirects the user to `login.php`
- `register.php` - voter account creation page
- `login.php` - voter login page
- `ballot.php` - voting page for registered users
- `welcome.php` - protected dashboard after login
- `logout.php` - logs out the voter
- `db.php` - database connection settings
- `style.css` - site styles
- `install.sql` - SQL script to create the database and tables

## Setup

1. Place this folder under your PHP web server root, or run a built-in PHP server from this folder.
2. Import `install.sql` into MySQL to create the database and tables.
3. Update the database connection values inside `index.php` if your MySQL username or password are different.
4. Open the app in your browser at one of these paths:
   - If using Apache/XAMPP or WAMP: `http://localhost/online%20voting%20system/index.php`
   - If using PHP built-in server from this folder:
     - Open a terminal and run `php -S localhost:8000`
     - Navigate to `http://localhost:8000/index.php`

## Usage

- Register a new voter account.
- Log in.
- Use the dashboard button to go to the ballot.
- Vote and then log out.

## Notes

- Passwords are stored securely using PHP `password_hash()`.
- The app is now combined into a single `index.php` file with routing for login, register, welcome, ballot, and logout.
