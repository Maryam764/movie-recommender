# movie-recommender
CineVerse is a PHP + SQL Server movie catalog and watchlist platform with role-based access (user/admin), a TMDB-powered live discovery page, and a cinematic dark-luxury UI — built with secure authentication, CSRF protection, and prepared statements throughout.
# 🎬 CineVerse

**CineVerse** is a full-stack movie catalog and watchlist web application built with PHP and SQL Server (LAMP-style stack, adapted for MSSQL). It combines an internally managed movie database with live data from **The Movie Database (TMDB) API**, wrapped in a cinematic dark-luxury UI.

---

## ✨ Features

### Authentication & Access Control
- Secure registration and login with `password_hash` / `password_verify` (bcrypt, cost 12)
- CSRF token protection on all state-changing forms and links
- Login rate-limiting with a 15-minute lockout after 5 failed attempts
- Role-based access (`user` / `admin`), re-validated from the database on every request
- Session regeneration on login to prevent session fixation

### Internal Movie Catalog (Dashboard)
- Admins can publish new films (title, genre, director, year, rating, poster, synopsis) and delete existing ones
- Regular users can browse the catalog, view movie details, and manage a personal **watchlist** (add/remove)
- Live client-side search/filter by title, genre, or director (`script.js`)
- Genre chips for quick filtering

### Live Discovery (TMDB Integration)
- `movies.php` pulls **Popular**, **Top Rated**, **Upcoming**, and **Now Playing** films directly from TMDB
- Search and genre-based discovery across the live TMDB catalog
- Paginated results with a details page (`tmdb-detail.php`) showing runtime, budget, box office, status, and director (via TMDB credits)

### Support / Contact
- A contact form (`contact.php`) that stores support messages in the database with validation and a success confirmation screen

### UI/UX
- Custom dark, "cinematic luxury" theme (`style.css`) with gold/teal accents, card-based layouts, and responsive grids
- Shared partials for the navbar and footer (`navbar.php`, `footer.php`)

---

## 🗂 Project Structure

```
├── db_connect.php       # Central PDO/SQL Server connection
├── login.php            # Login with CSRF + rate limiting
├── register.php         # User registration
├── logout.php           # Session teardown
├── dashboard.php        # Main authenticated view (catalog + watchlist + admin form)
├── movie-detail.php     # Detail page for internally catalogued films
├── movies.php           # Live TMDB discovery page (search/browse/paginate)
├── tmdb-detail.php      # Detail page for a live TMDB film
├── contact.php          # Support/contact form
├── navbar.php           # Shared navigation partial
├── footer.php           # Shared footer partial
├── style.css            # Global stylesheet (theme, layout, components)
├── script.js            # Client-side interactivity (search filter, password match)
└── moviedb.sql          # Database schema (users, movies, watchlist, contact_messages)
```

---

## 🗄 Database Schema

| Table               | Purpose                                             |
|----------------------|-----------------------------------------------------|
| `users`              | Accounts with `role` (`user`/`admin`)                |
| `movies`             | Internally catalogued films                          |
| `watchlist`          | Join table linking users to saved movies             |
| `contact_messages`   | Submitted support/contact requests                    |

See `moviedb.sql` for full column definitions and constraints.

---

## ⚙️ Setup

1. **Create the database** — run `moviedb.sql` against your SQL Server instance.
2. **Configure the connection** — update the credentials in `db_connect.php`:
   ```php
   $serverName = "YOUR_SERVER\\INSTANCE";
   $database   = "movie_db";
   $uid        = "";   // leave blank for Windows Auth
   $pwd        = "";
   ```
3. **Add your TMDB API key** — set it in `movies.php` and `tmdb-detail.php`:
   ```php
   define('TMDB_API_KEY', 'your_tmdb_key_here');
   ```
   Get a free key at [themoviedb.org/settings/api](https://www.themoviedb.org/settings/api).
4. **Seed an admin account** — insert a user with `role = 'admin'` and a properly bcrypt-hashed password (the placeholder row in `moviedb.sql` needs a real hash, not the plain string `admin123`).
5. Serve the project through PHP with the `sqlsrv`/`pdo_sqlsrv` extensions enabled, and open `login.php` in a browser.

---

## 🔒 Security Notes

- All queries use prepared statements (PDO) to prevent SQL injection.
- Output is escaped with `htmlspecialchars()` to prevent XSS.
- CSRF tokens guard every POST form and destructive GET action (delete, watchlist toggle).
- Database errors are logged server-side only; users see a generic error page.
- Before deploying, move DB credentials and the TMDB API key out of source code and into environment variables or a `.env` file.

---

## 📦 Tech Stack

- **Backend:** PHP (PDO for SQL Server)
- **Database:** Microsoft SQL Server
- **Frontend:** HTML, CSS (custom, no framework), vanilla JavaScript
- **External API:** TMDB (The Movie Database)

---

## 📄 License / Attribution

This product uses the TMDB API but is not endorsed or certified by TMDB.
