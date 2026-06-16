# shnepe — Social Network

Full-stack social network built with **HTML**, **CSS**, **JavaScript**, and **PHP**.

## Features

- **News Feed** — Create posts with text and images, like posts, view personalized feed
- **User Profiles** — Custom avatar (PNG, GIF, WebP, SVG), bio, country, followers/following counts
- **Direct Messages** — Real-time conversations between users
- **Search** — Find users by username, display name, or email
- **Follow System** — Subscribe to users, view followers and following lists
- **Authentication** — Register/login with username or email, password change, forgot password
- **Admin Panel** — Dashboard with statistics, user management, post management, role management

## Requirements

- PHP 7.4+ with PDO and MySQLi
- MySQL 5.7+ or MariaDB
- Apache with mod_rewrite (or Nginx with equivalent rules)
- Write permissions for `assets/uploads/` directory

## Installation

1. **Clone or copy** all files to your web server directory
2. **Create a MySQL database** named `shnepe_db` (or edit config)
3. **Edit database config** in `includes/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'shnepe_db');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');
   ```
4. **Database tables are created automatically** on first visit
5. **Default admin account**:
   - Username: `admin`
   - Password: `admin123`

## File Structure

```
shnepe/
├── index.php              # News feed (main page)
├── login.php              # Login page
├── register.php           # Registration page
├── profile.php            # User profile
├── messages.php           # Direct messages
├── search.php             # User search
├── settings.php           # Account settings
├── forgot-password.php    # Password reset
├── .htaccess              # Apache rewrite rules
├── api/                   # API endpoints
│   ├── auth.php           # Authentication API
│   ├── posts.php          # Posts API
│   ├── follows.php        # Follows API
│   ├── messages.php       # Messages API
│   ├── search.php         # Search API
│   └── admin.php          # Admin API
├── includes/              # PHP includes
│   ├── config.php         # Configuration
│   ├── db.php             # Database connection
│   ├── functions.php      # Helper functions
│   └── header.php         # Site header
├── admin/                 # Admin panel
│   └── index.php          # Admin dashboard
├── assets/                # Static assets
│   ├── css/
│   │   └── style.css      # Main stylesheet
│   ├── js/
│   │   └── app.js         # Main JavaScript
│   ├── uploads/           # User uploads
│   │   └── avatars/       # Avatar uploads
│   └── images/
│       └── default-avatar.png
└── index.html             # Landing/setup page
```

## Security

- Passwords hashed with bcrypt
- PDO prepared statements (SQL injection prevention)
- XSS protection via htmlspecialchars
- CSRF session-based authentication
- File upload validation (type, size)
- Admin role-based access control

## License

MIT License
