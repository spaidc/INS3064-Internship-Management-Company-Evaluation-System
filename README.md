# INS3064-Internship-Management-Company-Evaluation-System
This is Group 10's project for the Course INS3064 - Multimedia Design &amp; Web Development.


## Install (Windows, XAMPP)

You need XAMPP with **PHP 8.2** and MariaDB 10.4, Git, and [Composer](https://getcomposer.org/download/).

1. Add `C:\xampp\php` to the Windows `PATH`, then open a new terminal. `php -v` must show 8.2.
2. In `C:\xampp\php\php.ini`, remove the `;` in front of `extension=gd` and `extension=zip`. Restart Apache.
3. Download the project into `htdocs` and install the libraries:

   ```text
   cd C:\xampp\htdocs
   git clone https://github.com/spaidc/INS3064-Internship-Management-Company-Evaluation-System.git internship
   cd internship
   composer install
   copy config\.env.example config\.env
   ```

4. Fill in the database values in `config\.env`. Never commit this file.
5. Start Apache and MySQL in XAMPP, then run `php bin/reset-demo.php`. It creates the tables and the demo data. **It deletes everything already in that database.**
6. Open <http://localhost/internship/>. You must see the login page. Log in with a demo account from the top of `database/seed.sql`, for example `admin@ins3064.edu.vn`; the password is `Demo@1234`.

Use Apache, not `php -S`: the built-in server handles one request at a time and hides quota race problems.

Run the tests with `composer test`. MySQL must be running and `config\.env` filled in.

## Structure

| Folder | Contents |
| --- | --- |
| `app/` | Controllers, services, repositories (all SQL), policies, views |
| `routes/` | `web.php` for pages, `api.php` for JSON. One marked block per member |
| `public/` | The only folder the browser can open |
| `config/` | Settings, read from `config/.env` |
| `database/` | Schema and demo data |
| `directives/` | Spec, plan, task status and exam files |
| `tests/`, `docs/` | PHPUnit tests; ERD, wireframes and test results |
| `storage/` | Logs and exported files, not in Git |
