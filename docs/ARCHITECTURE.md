# Architecture

Requests enter `public/index.php`, which loads `bootstrap.php` and `App\Core\Kernel`. The kernel starts the session, checks the install lock, verifies CSRF on every POST except `/webhooks`, and dispatches `routes/web.php`.

`App\` classes autoload from `app/`. Views live in `resources/views` and are escaped with `e()` at output. Money is stored as `DECIMAL` and calculated in integer cents inside `PricingService`, so totals do not use floats.

## Request path

`public/.htaccess` fronts the app. The folder `.htaccess` files deny direct access to `app`, `config`, `database`, `resources`, `routes`, `storage`, and `bin`. Uploaded files cannot be executed as PHP.

The base path is taken from the script location, so the same code works at `http://localhost/foodieLovers/` and at the built-in server root.

## Main relationships

- A user has many roles through `user_roles`. A role has many permissions through `role_permissions`.
- A user has many addresses, orders, reviews, notifications, and at most one persistent cart.
- A product belongs to one category and has images plus option groups. Each group has priced values (size, cheese, extra patty, bacon, and the same pattern for other foods).
- A cart item stores the chosen option values. `options_hash` keeps two customisations of the same dish as separate lines.
- An order copies the customer, address, item names, and option prices at purchase time. Later catalogue edits do not change old receipts.
- An order has payments, status history, an optional delivery assignment, and coupon usage.
- `login_attempts`, `email_verifications`, `password_resets`, and `remember_tokens` support authentication. Reset and remember secrets are stored as SHA-256 hashes.

## Authorisation

`requireAuth`, `requireGuest`, `requireRole`, `hasPermission`, and `authorize` are the checks used by middleware and controllers. Hiding a link is not the check. Drivers can open an order only when `delivery_assignments.driver_id` is their user id. Customers can open only their own orders, or a guest order whose tracking token matches.

Status changes are a fixed sequence. Kitchen may confirm, prepare, and mark ready. A driver may mark an assigned delivery out for delivery and then delivered. Cancelling restores stock and reverses a coupon.

## Payments and mail

`PaymentService` creates a pending row with the order. Staff confirmation and the Flutterwave verify call are the only ways that row becomes paid. The webhook checks the `verif-hash` header, then asks Flutterwave for the transaction and compares amount and currency.

`MailService` sends through SMTP or appends to `storage/logs/mail.log`. `NotificationService` writes the in-app row at the same time. The same service is the place to add SMS or WhatsApp later.

## Sessions

The session name is `fl_session`. The cookie is HttpOnly and SameSite=Lax. The id regenerates on login and about every 30 minutes. Idle sessions expire after 120 minutes. Remember-me uses a selector and a hashed validator and rotates on each use.
