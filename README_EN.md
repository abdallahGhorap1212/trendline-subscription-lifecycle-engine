# Subscription Management API

A subscription management API project supporting multiple plans, currencies, trial periods, and subscription lifecycle states.

## What Has Been Implemented

- `Plan` system supporting:
  - Multiple billing cycles: `monthly` and `yearly`
  - Multiple currencies: `AED`, `USD`, `EGP`
  - Trial period: `trial_days`
- `Subscription` structure supporting states:
  - `trialing`
  - `active`
  - `past_due`
  - `canceled`
- Grace Period logic for 3 days after payment failure
- Daily scheduling to run the `app:process-subscriptions` command
  - Expires trial subscriptions
  - Cancels subscriptions that have exceeded their grace period
- Ready Seeder to create sample data for plans and a trial subscription

## Overall Architecture

- `app/Services/PlanService.php`:
  - CRUD management for plans and their prices within a single transaction
- `app/Services/SubscriptionService.php`:
  - Creates subscriptions, updates status, and cancels them
- `app/Services/SubscriptionPaymentService.php`:
  - Records payment attempts and links them to lifecycle logic
- `app/Models/Plan.php`:
  - Defines the plan and price relationships
- `app/Models/PlanPrice.php`:
  - Defines pricing per plan based on cycle and currency
- `app/Models/Subscription.php`:
  - Tracks subscription status and expiration dates/trial periods
- `app/Models/SubscriptionPaymentAttempt.php`:
  - Stores successful and failed payment attempts
- `app/Services/SubscriptionLifecycleService.php`:
  - Logic for transitioning subscription states and renewing after payment
- `app/Http/Controllers/Api/*Controller.php`:
  - Lightweight HTTP layer that calls services without direct business logic
  - Uses `ResponseHandler` trait to standardize response formats
- `app/Traits/Api/Response/ResponseHandler.php`:
  - Trait to standardize API response format with success/message/data
- `routes/api.php`:
  - API routes under `/api/v1`
- `bootstrap/app.php`:
  - Registers the daily processing command

## Data Generated in Seeder

The Seeder creates:

- 3 plans:
  1. Starter
  2. Growth
  3. Enterprise
- Each plan contains prices:
  - Monthly and yearly
  - AED, USD, EGP
- Test user:
  - `test@example.com`
  - Password: `password`
- Trial subscription linked to the user and Starter plan

## Setup Steps

1. Clone the project and open the folder
2. Configure `.env` to your MySQL settings:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_management
DB_USERNAME=root
DB_PASSWORD=
```

3. Install packages if not installed:

```bash
composer install
```

4. Create the database in phpMyAdmin or MySQL:

```sql
CREATE DATABASE subscription_management;
```

5. Run migrations:

```bash
php artisan migrate:fresh --force
```

6. Run the Seeder:

```bash
php artisan db:seed
```

7. Run the local server:

```bash
php artisan serve
```

## API Endpoints

- `GET /api/v1/plans`
- `POST /api/v1/plans`
- `GET /api/v1/plans/{plan}`
- `PUT/PATCH /api/v1/plans/{plan}`
- `DELETE /api/v1/plans/{plan}`

- `GET /api/v1/subscriptions`
- `POST /api/v1/subscriptions`
- `GET /api/v1/subscriptions/{subscription}`
- `PUT/PATCH /api/v1/subscriptions/{subscription}`
- `DELETE /api/v1/subscriptions/{subscription}`

- `POST /api/v1/subscriptions/{subscription}/payments`

## API Response Format

All API responses follow the unified format:

```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

- `success`: boolean indicating operation success
- `message`: descriptive message
- `data`: returned data (can be object, array, or null)

## Subscription Status Details

- `trialing`: During trial period
- `active`: Successfully paid
- `past_due`: Payment failed with 3-day grace period
- `canceled`: Subscription canceled after grace period expires or manual cancellation

## How Grace Period System Works

- On payment failure, status changes to `past_due`
- User retains access during grace period
- After 3 days without successful payment, status changes to `canceled`

## Daily Scheduling Command

The following command has been added to `bootstrap/app.php`:

```php
$schedule->command('app:process-subscriptions')->daily();
```

This command achieves:

- Expires ended trial subscriptions
- Cancels `past_due` subscriptions after grace period expires

## Usage Commands and Queue

### Run Processing Command Manually

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan app:process-subscriptions
```

### Run Queue Worker

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan queue:work --queue=default --sleep=3 --tries=3 --timeout=60
```

### Run Scheduler Manually

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan schedule:run
```

## Cron Job

To add a Cron job that runs the scheduler every minute, open `crontab -e` and add the following line:

```cron
* * * * * cd /home/aloha-abdallah/Documents/Subscription\ Management\ API && php artisan schedule:run >> /dev/null 2>&1
```

## Notes

- Definitions and data were added manually in the project and can be easily modified
- Direct Laravel approach adopted: `Form Requests + Services + Eloquent`
- If desired, a ready Postman collection can be added with usage data