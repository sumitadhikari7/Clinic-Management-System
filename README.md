# HealthTrack Clinic Management

HealthTrack is a PHP and MySQL/MariaDB app for managing clinic visits, staff, inventory, and appointments. Sajivora Clinic is the sample public site.

## What it does

- Visitors can read clinic information and request an available appointment without an account.
- Admins and staff can manage patients, appointments, inventory, and reports. Admins also manage staff records and profile photos.
- Staff can schedule for an existing patient or enter a visitor’s name manually.
- Guests can select a 30-minute slot, Monday–Friday from 9:00 AM to 5:00 PM in the configured clinic time zone. Pending requests hold their slot. Approval creates a scheduled appointment. Staff contact the visitor to confirm.
- The optional WebSocket service refreshes booking availability, visitor receipts, and the staff review queue. It sends a change signal. The browser retrieves current data through PHP, where access checks apply.

## Local setup

You need PHP 8.2 or later, `mysqli` with `mysqlnd`, and MySQL or MariaDB. The optional live-update service needs Node.js 20 or later and npm.

1. Create an empty database and import the bundled sample schema and data.

   ```sh
   mysql -u root -p -e 'CREATE DATABASE clinic_db CHARACTER SET utf8mb4'
   mysql -u root -p clinic_db < 'database/clinic_db (1).sql'
   ```

2. Configure a database account with access to `clinic_db` and start the app from the project directory.

   ```sh
   export CLINIC_DB_USER=clinic_user
   read -rsp 'Database password: ' CLINIC_DB_PASSWORD
   export CLINIC_DB_PASSWORD
   php -S 127.0.0.1:8000 router.php
   ```

   The database defaults to `clinic_db` on `localhost:3306`. Override with `CLINIC_DB_HOST`, `CLINIC_DB_PORT`, `CLINIC_DB_NAME`, or `CLINIC_DB_SOCKET`.

3. Open [HealthTrack](http://127.0.0.1:8000/) and choose **Staff sign in**. To set a password for a sample account, generate a hash and update the corresponding `credentials` row.

   ```sh
   read -rsp 'New login password: ' CLINIC_LOGIN_PASSWORD
   printf '%s' "$CLINIC_LOGIN_PASSWORD" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
   unset CLINIC_LOGIN_PASSWORD
   ```

   ```sql
   UPDATE credentials SET Password = '<generated hash>' WHERE User = 'admin';
   ```

   Use `staff` instead of `admin` to reset the sample staff account. Existing legacy password hashes upgrade after a successful sign-in.

4. To enable WebSocket updates, run these commands in a second terminal while PHP is running.

   ```sh
   npm --prefix realtime ci
   npm --prefix realtime start
   ```

   The service listens on `127.0.0.1:8090`. The booking pages periodically refresh over HTTP when the socket is unavailable.

## Upgrade an existing database

Back up the database. Apply only the migrations missing from your installation, in the order shown. The fresh import already includes the current schema.

| Migration | Purpose |
| --- | --- |
| [optional-dates.sql](database/optional-dates.sql) | Converts legacy zero dates for optional fields to `NULL`. |
| [staff-photos.sql](database/staff-photos.sql) | Adds optional staff photos. |
| [online-bookings.sql](database/online-bookings.sql) | Adds guest requests and booking-date locks. |
| [appointment-names.sql](database/appointment-names.sql) | Allows an appointment without a linked patient record. |
| [confirmed-bookings.sql](database/confirmed-bookings.sql) | Moves previously approved guest bookings into Appointments and adds live-update tracking. |

Run each needed file with `mysql -u root -p clinic_db < database/FILE.sql`.

## Configure the public site

Edit [public_clinic.php](public_clinic.php) to set clinic information, the time zone, opening days and hours, appointment length, and approved care team profiles. The public directory uses curated profiles. Staff photos uploaded through the admin workspace are private.

Before deploying for a real clinic, replace the sample records and accounts, configure HTTPS, and keep SQL dumps and server-only files outside the web document root or deny access to them. The PHP development server is for local use.

For WebSockets behind HTTPS, proxy `/booking-live` to the local WebSocket service and enable upgrade forwarding. Set `BOOKING_WEBSOCKET_URL` in PHP to the public `wss://` URL, `BOOKING_LIVE_ORIGINS` in Node to the permitted site origins, and `BOOKING_LIVE_SOURCE` to the internal PHP URL for `booking_revision.php`. Override the service bind address and port with `BOOKING_LIVE_HOST` and `BOOKING_LIVE_PORT`.

## Verify locally

```sh
find . -maxdepth 1 -name '*.php' -exec php -l {} \;
node --check booking_live.js
node --check realtime/server.js
```

Open the public booking page and the staff review queue in separate sessions. Request a time, approve it from the queue, and verify it appears in Appointments. Cancel it and verify the time becomes available again.
