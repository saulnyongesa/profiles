# Staff Profiles Website

An open-source WordPress system for managing staff and faculty profiles in universities, colleges, schools, and other institutions.

**Live Demo:** [https://profiles.softzqualabs.co.ke](https://profiles.softzqualabs.co.ke)

It ships as a ready-to-run WordPress installation with a custom theme (`staff-profiles-theme`), a custom plugin (`staff-profiles`), and standalone frontend pages so staff members can update their own profiles without ever touching the WordPress admin dashboard.

---

## What It Does

- **Configurable per institution:** Right after activating the plugin, you set your institution name, accepted email domain(s) (for example `@school.ac.ke`), mailing address, IT/support office name, brand colors, and optional social or portal links from WP Admin.
- **Email domain enforcement:** Staff profile registration checks that the email belongs to your institution's configured domain(s) (you can allow multiple domains or disable the check if needed).
- **Clean profile URLs:** Each staff member gets a short URL built from the prefix of their institutional email address (for example, `john.doe@school.ac.ke` becomes `yoursite.edu/john.doe/`).
- **Two-step onboarding & 8-tab editor:**
  - Step 1 (`/register-profile/`): Captures basic details and a required headshot photo (auto-cropped to 180x180).
  - Step 2 (`/edit-profile/`): Lets staff or admins manage Bio, Qualifications, Research Interests, Publications, Classes, Other Relevant Links, Public Contacts, and Basic Details & Photo.
- **BibTeX (`.bib`) to APA 7th publications:** Staff can upload a `.bib` file exported from Google Scholar, Zotero, Mendeley, or Scopus and have their papers parsed and formatted into APA 7th citations automatically, with links to Google Scholar and DOI. Manual entry is also supported.
- **Role-based access:**
  - **Administrator:** Full WordPress access, Institution Setup, user credential provisioning, profile deletion, and global/per-profile self-editing locks.
  - **Profile Creator:** Departmental or IT staff who can register new profiles and edit any profile from the frontend.
  - **Profile Editor:** Individual staff members who can sign in and edit only their own profile (unless locked by an administrator).
- **Built-in security hardening:** Brute-force login lockout (5 failed attempts triggers a 15-minute lockout per account + IP), disabled XML-RPC, blocked REST/author user enumeration, optional online password-reset lockdown, security response headers, and script-execution blocking inside `wp-content/uploads/`.

---

## Requirements

- PHP 7.4 or higher (PHP 8.1+ recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache (with `mod_rewrite` enabled) or Nginx
- An SMTP plugin (such as WP Mail SMTP) if you want the system to email generated login credentials to staff

---

## Installation & Setup

### 1. Get the Files

Clone or download this repository into your web server's document root (for example `/var/www/html/profiles` or your local `htdocs/profiles` folder):

```bash
git clone <your-repo-url> staff-profiles-website
cd staff-profiles-website
```

### 2. Create a Database

Create an empty MySQL/MariaDB database and a database user with privileges on it:

```sql
CREATE DATABASE staff_profiles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'profiles_user'@'localhost' IDENTIFIED BY 'change_this_password';
GRANT ALL PRIVILEGES ON staff_profiles.* TO 'profiles_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Configure `wp-config.php`

Open `wp-config.php` in the root folder and update:

1. Your database connection details (`DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST`).
2. Fresh WordPress authentication keys and salts generated from [https://api.wordpress.org/secret-key/1.1/salt/](https://api.wordpress.org/secret-key/1.1/salt/).

`wp-config.php` already detects your domain and subdirectory automatically (so it works on `http://localhost/profiles/` and on live domains like `https://profiles.school.ac.ke/` without hardcoding URLs). It also sets `WP_DEFAULT_THEME` to `staff-profiles-theme`.

### 4. Run the WordPress Installer

Open the site URL in your browser and complete the standard WordPress setup screen (site title, admin username, password, and admin email).

### 5. Activate the Plugin & Run Institution Setup

1. Log in to `/wp-admin/`.
2. Go to **Plugins** and activate **Staff Profiles Website**.
3. You will be redirected automatically to **Staff Directory -> Institution Setup** (you can always come back here later).
4. Fill in your institution details:
   - **Institution Name** (defaults to `Staff Profiles Website`)
   - **Accepted Email Domain(s)** (for example `@school.ac.ke`; separate multiple domains with commas)
   - **Default Address, Contact Email, Phone, and Support Office Name**
   - **Primary & Accent Colors** (optional)
   - **External Website, Portal, and Social Links** (optional — any blank field stays hidden)
5. Click **Save Institution Settings**.

### 6. Replace the Placeholder Logo

A dummy logo and favicon are included out of the box so the site looks clean immediately. To replace them with your own:

- Go to **Appearance -> Customize -> Site Identity** in WP Admin and upload your institution logo and site icon.

### 7. Permalinks & Production Indexes

- In WP Admin, go to **Settings -> Permalinks**, select **Post name**, and click **Save Changes**.
- For larger directories (hundreds or thousands of staff profiles), run the included non-blocking index script from the command line:

```bash
php apply_production_db_indexes.php
```

You can also inspect or run `add_production_indexes.sql` directly if you prefer managing MySQL manually.

---

## How the System Works

### Frontend Routes

Physical gateway folders are included at the root so these routes work even on servers where `.htaccess` overrides are restricted:

| Route | Purpose |
| :--- | :--- |
| `/` | Homepage with hero banner (or News slider when posts in category `news` exist), search bar, and 6 featured profiles |
| `/profiles/` | Full searchable staff directory with 12 profiles per page and pagination |
| `/<email-prefix>/` | Public profile page for a staff member (e.g. `/john.doe/` for `john.doe@school.ac.ke`) |
| `/login/` | Standalone staff login page with lockout alerts |
| `/register-profile/` | Step 1 profile registration form (Administrators & Profile Creators only) |
| `/edit-profile/` | Step 2 tabbed profile editor and Administrator governance panel |

### Adding & Managing Staff Profiles

1. Sign in at `/login/` as an Administrator or Profile Creator.
2. Open `/register-profile/` and enter the staff member's name, position, institutional email, department, and headshot photo.
3. Submit to move to `/edit-profile/`, where you can fill in the remaining tabs (Bio, Qualifications, Research Interests, Publications, Classes, Links, Public Contacts).
4. **Granting staff login access:** On `/edit-profile/`, Administrators see a control box at the bottom of the page. Clicking **Grant Profile Owner Login & Generate Credentials** creates (or resets) a `profile_editor` WordPress user for that staff member, emails them the password, and shows a one-time copyable credentials card.
5. **Locking self-editing:** Administrators can disable self-editing for a single profile or across the entire institution with one click.

### Importing Publications from BibTeX

In the **Publications** tab of `/edit-profile/`, upload a `.bib` file (up to 2MB) exported from Google Scholar, Zotero, Mendeley, or Scopus. The parser extracts authors, title, year, journal/book, volume, issue, pages, DOI, and URL, stores them in the `wp_staff_publications` table, and renders them in APA 7th format sorted by year (newest first).

---

## Project Structure

```text
.
├── wp-config.php                         # Config template (replace DB details & salts)
├── wp-config-sample.php                  # Reference sample config
├── .htaccess                             # Rewrite rules and sensitive-file protection
├── add_production_indexes.sql            # Optional MySQL indexes for large directories
├── apply_production_db_indexes.php       # CLI runner for the SQL indexes above
├── login/index.php                       # Gateway for /login/
├── profiles/index.php                    # Gateway for /profiles/
├── register-profile/index.php            # Gateway for /register-profile/
├── edit-profile/index.php                # Gateway for /edit-profile/
└── wp-content/
    ├── uploads/.htaccess                 # Prevents PHP/script execution in uploads
    ├── plugins/staff-profiles/
    │   ├── staff-profiles.php            # CPT, routing, roles, BibTeX parser, POST handlers
    │   ├── includes/
    │   │   ├── institution-settings.php  # Setup wizard, settings page, email domain check
    │   │   └── frontend-forms.php        # Step 1 & Step 2 frontend forms and TinyMCE setup
    │   ├── templates/                    # Fallback templates if another theme is used
    │   └── assets/css/staff-profiles.css # Fallback plugin stylesheet
    └── themes/staff-profiles-theme/
        ├── style.css                     # Main theme stylesheet
        ├── functions.php                 # Security headers, rate limiting, menus, helpers
        ├── header.php / footer.php       # Site chrome driven by Institution Setup settings
        ├── front-page.php                # Homepage & news slider
        ├── page-profiles.php             # Paginated searchable directory
        ├── single-staff_profile.php      # Public tabbed staff profile page
        ├── page-login.php                # Standalone login template
        ├── page-register-profile.php     # Step 1 wrapper template
        ├── page-edit-profile.php         # Step 2 wrapper template
        └── assets/
            ├── images/                   # Dummy logo (SVG/PNG) and default hero SVG
            └── js/theme.js               # Mobile drawer, slider, live filter, toolbar JS
```

---

## Production Checklist

Before exposing a deployment to the public internet:

- Replace all `put your unique phrase here` salts in `wp-config.php`.
- Keep `WP_DEBUG` and `WP_DEBUG_DISPLAY` set to `false` and `DISALLOW_FILE_EDIT` set to `true`.
- Serve the site over HTTPS.
- Configure SMTP so credential emails do not land in spam or fail to send.
- Make sure `wp-content/uploads/.htaccess` stays in place (see the Nginx rules below if you do not run Apache).
- Do not commit live `wp-config.php` credentials or user-uploaded files back to a public Git repository.

---

## Hosting Notes & Recommendations

A few practical things to keep in mind when hosting or customizing this system for your institution:

### 1. Nginx Server Configuration
Apache reads `.htaccess` automatically, but Nginx ignores `.htaccess` files. If you host on Nginx, add rules inside your `server {}` block to keep sensitive files locked down and block PHP execution inside `wp-content/uploads/`:

```nginx
# Block PHP execution in uploads
location ~* ^/wp-content/uploads/.*\.(php|phtml|php3|php4|php5|php7|phps|phar)$ {
    deny all;
}

# Protect sensitive files
location ~* ^/(wp-config\.php|xmlrpc\.php|readme\.html|license\.txt|apply_production_db_indexes\.php|\.env|.*\.sql|.*\.bak)$ {
    deny all;
}

# Standard WordPress routing
location / {
    try_files $uri $uri/ /index.php?$args;
}
```

### 2. Rich Text Editor (TinyMCE CDN vs. Self-Hosted)
The Step 2 editor loads TinyMCE 5.10.9 from `cdnjs.cloudflare.com` (with a built-in fallback formatting toolbar if the browser is offline). TinyMCE 5 is end-of-life, so if you are hosting on a strict intranet or want to remove third-party CDN dependencies, consider switching `sp_render_rich_editor()` in `wp-content/plugins/staff-profiles/includes/frontend-forms.php` to WordPress's bundled `wp_editor()` or a self-hosted editor build.

### 3. Scaling Above 500 Staff Profiles
- Run `php apply_production_db_indexes.php` so directory search and email-slug lookups stay fast as the directory grows.
- In `/edit-profile/`, the admin profile-switcher dropdown currently loads up to 500 profiles. If your institution has more than 500 staff, switch that dropdown to a searchable AJAX lookup (or open profiles directly from `/profiles/` using the edit icon on each card).

### 4. Consistent Department Names
Department names are stored as free-text post meta (`_staff_department`). Encourage Profile Creators to follow a standard naming convention (for example, `Faculty of Science, Department of Computer Science`), or register a custom WordPress taxonomy if you want dropdown department filtering across the directory.

### 5. Watch Out for Page Slug Collisions
Because profile URLs resolve directly at the root (`/<email-prefix>/`), a staff email prefix takes precedence if it matches the slug of a regular WordPress page (for example, `info@school.ac.ke` would conflict with a page at `/info/`). Avoid creating regular pages with slugs that match staff email prefixes, or add reserved slugs to `$reserved` in `sp_staff_resolve_profile_post_id()`.

### 6. Password Delivery Policy
When an administrator grants or resets a staff login account, the system generates a 14-character password, emails it to the staff member, and displays it once on screen for copying. If your organization's security policy does not allow emailing generated passwords, consider enabling WordPress password resets in **Institution Setup** (uncheck *Disable online self-service password resets*) and letting staff set their own passwords through reset links instead.

---

## Author & Contact

Built and open-sourced by **Saul N. Mupalia**.

- **Website:** [https://softzqualabs.co.ke](https://softzqualabs.co.ke)
- **Email:** [saulnyongesa4@gmail.com](mailto:saulnyongesa4@gmail.com)
- **Phone / WhatsApp:** +254 708 560 861 (`0708560861`)

### Appreciate / Support This Work

This project is free and open source. If it saved you time or helped your institution get a staff directory online, you can send a token of appreciation via M-Pesa:

- **M-Pesa Number:** `0708560861` (Saul N. Mupalia)

---

## License

This project is licensed under the [GNU General Public License v2.0 or later](license.txt), matching WordPress core.
