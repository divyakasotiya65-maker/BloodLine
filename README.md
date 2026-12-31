# BloodLine - Voluntary Blood Donor & Emergency Request Portal

BloodLine is a PHP 8.2 and MySQL (mysqli) MVC application for donor registration and search, hospital blood requests, donor, hospital and admin dashboards, password recovery, and voluntary money contributions through Razorpay. It uses no Composer packages.

Blood is never sold. Donor search, donor contacts, and blood requests are always free.

## Project structure

- `index.php` is the front controller. It loads the configuration, checks page access, and routes to a controller.
- `app/Controllers/`, `app/Models/`, `app/Views/` hold the application layers.
- `app/Views/auth.php` is the shared login and sign-up page for donors, hospitals, and administrators.
- `app/Views/Ui.php` holds the shared page parts: messages, badges, banners, icons, and page numbers. `assets/css/layout.css` holds the shared styles.
- `app/Views/layouts/header.php` holds the header and the side menu. `$mainMenu` is the list of pages for guests, donors, hospitals, and administrators. On desktop the closed menu is a rail of icons; on phones and tablets it is hidden until the menu button is pressed.
- The donor dashboard keeps its menu in a dropdown next to the donor's name. Any `<details data-dropdown>` gets the same behaviour from `assets/js/app.js`: it closes on an outside click, on Escape, and after a choice.
- **Light and dark theme:** every colour is a variable at the top of `assets/css/layout.css`; the dark theme changes only the values. Use these variables in new pages instead of fixed colours. `app/Views/layouts/theme_head.php` sets the theme before the page is drawn: the saved choice, or the device setting on a first visit. Emails and printed pages are always light.
- `app/Models/BloodCompatibility.php` holds the red cell matching rules.
- `app/Services/BrevoMailer.php` sends email. `app/Services/RazorpayClient.php` calls the Razorpay API.
- `assets/` and `images/` hold styles, scripts, and photos.
- `config/*.example.php` are templates. The real `config/*.php` files are never committed.
- `bloodline_db.sql` and `app/*_migration.sql` create the database.

## Roles

| Role | Can do |
| --- | --- |
| Guest | Log in, sign up, view the registered hospital directory, blood compatibility help, About, Contact, and Privacy pages, contribute money |
| Donor | Search donors with phone numbers, post blood requests, change the status of their own requests, manage profile and donation history |
| Hospital | Straight after sign-up: search donors, create requests, change the status of its own requests, edit its profile |
| Admin | Manage donors and requests, mark hospitals as verified, block and unblock hospitals, approve PIN requests, review inquiries, view contributions |

### Registered, verified, and blocked hospitals

- **Registered:** every hospital, from the moment it signs up. It can log in and appears under Registered Hospitals.
- **Verified by admin:** a badge that appears only after an administrator checks the hospital and presses **Mark verified** in Admin > Hospitals. Nothing else adds it.
- **Blocked:** an administrator pressed **Block**. The hospital is logged out, cannot log in, and disappears from the directory together with its requests. Its data is kept, and **Unblock** brings everything back.

### Request status

| Status | Meaning | On the request board |
| --- | --- | --- |
| Open | Looking for donors | Yes |
| In Progress | A donor was found, the donation is still to come | Yes |
| Fulfilled | The patient received the blood | No |
| Cancelled | The blood is no longer needed | No |

## Local setup (XAMPP)

1. Put the project in `htdocs` and start Apache and MySQL.
2. In phpMyAdmin, create a database named `bloodline_db` (collation `utf8mb4_unicode_ci`).
3. Import the SQL files as described in [Database](#database).
4. Create the configuration files as described in [Configuration](#configuration).
5. Create an administrator as described in [First administrator](#first-administrator).
6. Open the project folder in a browser, for example `http://localhost/BloodLine/`.

InfinityFree databases only accept connections from InfinityFree, so a `config/database.php` with InfinityFree credentials does not work on your own computer. Put the XAMPP connection in `config/database.local.php` instead, in the same format. It is used only when the site is opened on your own computer, it is ignored by git, and it is never uploaded.

## Database

Import in this order:

1. `bloodline_db.sql`: base tables. Skip it if the site already has a database.
2. `app/hospital_management_migration.sql`: hospitals and hospital-owned requests.
3. `app/security_payments_migration.sql`: attempt limits, PIN approvals, payments, donor-owned requests, and any older table or column that is missing.
4. `app/utf8mb4_migration.sql`: converts older `latin1` tables to `utf8mb4_unicode_ci`, so names can be saved in Gujarati, Hindi, and other scripts. Tables that are already converted are skipped.
5. `app/hospital_access_request_status_migration.sql`: hospital blocking and the In Progress and Cancelled request statuses. Hospitals that were rejected under the old rules become blocked, once, so that they do not gain access.
6. `app/hospital_password_reset_migration.sql`: the table for hospital password reset codes.

Migrations 2 and 3 only add tables, columns, and indexes. Migration 4 changes how text is stored, not what it says. Migration 5 adds columns and status values and blocks the rejected hospitals. Migration 6 adds one table. None of them delete rows, and running them twice is safe. Always export a backup before changing a live database.

The PHP code never creates or changes tables. Run the migrations before uploading new code, or pages that need the new tables show an error.

Requests created before the third migration have no recorded owner, so only an administrator can change their status.

## Configuration

Copy each template, remove `.example` from the name, and fill in the values:

| File | Purpose | Required |
| --- | --- | --- |
| `config/database.php` | Database host, user, password, name | Yes |
| `config/database.local.php` | The same for XAMPP. Used only on your own computer | Only if `config/database.php` holds the live credentials |
| `config/brevo.php` | Brevo API key and verified sender for email codes | Yes; email stays off until a real key is entered |
| `config/app.php` | `APP_URL` (used in emailed links) and `APP_DEBUG` | Recommended |
| `config/razorpay.php` | Razorpay mode and keys | Only for contributions |

These files are listed in `.gitignore` and are skipped by the deployment workflow. If a key is ever committed, shared, or included in a ZIP, replace it at the provider.

### First administrator

There is no public admin sign-up. Generate a password hash on your computer:

```
C:\xampp\php\php.exe -r "echo password_hash('your-long-password', PASSWORD_DEFAULT);"
```

Then run this in phpMyAdmin with the generated hash:

```sql
INSERT INTO admins (username, password_hash) VALUES ('admin', 'PASTE_THE_HASH_HERE');
```

## Security behaviour

- **Login limits:** 5 attempts per account and 50 per IP address in 15 minutes. A successful login resets the account's count.
- **Sign-up limits:** 5 new accounts per hour and 15 per day from one internet connection, donors and hospitals together. Sign-ups with mistakes do not count, up to 40 tries per hour. The numbers are at the top of `app/Models/RateLimiter.php`.
- **After sign-up:** donors and hospitals are logged in with a new session ID. Mobile numbers and emails are not checked at sign-up.
- **Other limits per hour:** 10 contact messages per IP address, 20 blood requests per donor, 40 per hospital.
- **Changing a login:** the current PIN or password is needed to change the PIN, password, mobile number, or email.
- **Forgot password:** donors and hospitals get a 6-digit code and a link by email. Both are valid for 15 minutes and work once. Limits: 5 wrong codes per account in 15 minutes, 5 emails per account per hour. The page gives the same answer whether or not the account exists. Blocked hospitals get no email.
- **Administrators** have no email reset. Replace the hash in the `admins` table as described in [First administrator](#first-administrator).
- **Donors without a PIN:** use "Set up your PIN". If an email is saved, the code goes there. If not, the request appears under Admin > PIN Approvals. Call the registered number before approving.
- **Changing a request's status:** only the donor or hospital that created a request, or an administrator.
- **Donor phone numbers:** read from the database only for signed-in users.
- **Errors:** visitors see a plain message. Details go to the PHP error log, or to the screen when `APP_DEBUG` is `true`.

## Razorpay contributions

### Test mode

1. In the Razorpay Dashboard, switch to Test Mode and create API keys.
2. Copy `config/razorpay.example.php` to `config/razorpay.php` and enter the `rzp_test_` key and its secret. Leave `RAZORPAY_MODE` as `test`.
3. Open **Support BloodLine** and pay with one of the test cards or test UPI IDs from the Razorpay documentation.
4. Check the success page, the receipt, a failed payment, and Admin > Contributions.

### How a payment is confirmed

1. The server validates the amount (₹10 to ₹50,000, whole rupees), stores the payment, and creates the Razorpay order.
2. Razorpay Checkout collects the payment. Card and UPI details never reach BloodLine.
3. The server verifies the payment signature with the Key Secret.
4. The server asks the Razorpay API about the order. The payment becomes `Paid` only if the order, amount, and currency match and the payment is captured.

InfinityFree's browser check blocks requests from other servers, so Razorpay webhooks cannot reach the site. Step 4 replaces them. If someone pays and closes the browser too early, use **Check Status** in Admin > Contributions.

### Going live

Finish every test first. Then replace the keys with `rzp_live_` keys and set `RAZORPAY_MODE` to `live`. Keys that do not match the mode are refused. Refunds are made in the Razorpay Dashboard.

## Deployment to InfinityFree

1. Back up the live database in phpMyAdmin (Export).
2. Run the migrations in phpMyAdmin (see [Database](#database)).
3. In the InfinityFree file manager, create or update the files in `config/`. Set `APP_URL` to the site address and `APP_DEBUG` to `false`.
4. Push to `mvc-project`. This only runs the PHP checks in `.github/workflows/deploy-infinityfree.yml`; it uploads nothing. To upload, open GitHub > Actions > Deploy BloodLine to InfinityFree (FTP) > Run workflow, choose the `mvc-project` branch, untick the connection test, and type `DEPLOY`.
5. If the host already has its own `.htaccess` in the target folder, compare it with the one in this repository before deploying, because the upload replaces it.

The workflow needs these GitHub Actions secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_PORT`, and `FTP_TARGET_DIR` (must begin and end with `/`). It does not upload configuration, SQL files, archives, or the older nested `bloodline/` folder.

## Checks after deployment

1. The login page, images, and styles load. `https://your-site/README.md` returns 403 or 404.
2. Donor, hospital, and admin logins open the right pages, and logout returns to the login page.
3. A new hospital reaches its dashboard straight after sign-up and appears in the directory as Registered. After **Block** it cannot log in and disappears; after **Unblock** it is back.
4. A donor can change the status of only their own request.
5. "Forgot password" on the donor and hospital login forms sends an email whose link points to your site.
6. A Razorpay test payment reaches the success page and appears in Admin > Contributions.
