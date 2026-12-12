# Build checklist

## Phase 1 — Foundation
- [x] Folder layout, public web root, deny rules for private directories
- [x] `database/database.sql` with the order, catalogue, auth, and RBAC tables
- [x] PDO connection, config, router, layouts, and the dark orange design system

## Phase 2 — Storefront
- [x] Homepage, categories, limited offer, popular, best sellers, new arrivals, reviews, newsletter
- [x] Menu filters: category, search, price, rating, availability, sort, pagination
- [x] Product page with size, add-ons, quantity, and live price
- [x] Desktop, tablet, and mobile layouts, including the bottom navigation

## Phase 3 — Authentication and RBAC
- [x] Register, verify email, login, remember me, forgot and reset password, logout
- [x] Password hashing, login rate limit, session regeneration, CSRF
- [x] Roles: super administrator, administrator, kitchen, cashier, delivery, customer
- [x] Server checks on every admin route

## Phase 4 — Cart, checkout, payments
- [x] Guest session cart and signed-in cart, including merge on login
- [x] Quantities, customisations, coupons, delivery fee, server-side quote
- [x] Checkout, order reference, status history, cash and manual payments
- [x] Flutterwave link and verified webhook, left off until keys are set

## Phase 5 — Customer account
- [x] Profile, password, addresses, orders, tracking, favourites, reviews, notifications, settings

## Phase 6 — Administration
- [x] Overview figures and charts
- [x] Products, options, categories, reviews
- [x] Orders, kitchen queue, delivery assignments, receipts, counter orders
- [x] Customers, staff, roles, promotions, CSV reports, business and system settings, audit log

## Phase 7 — Notifications
- [x] Email (log or SMTP) and in-app notices for registration, verification, orders, payment, and password reset

## Phase 8 — Verification
- [x] Schema imported and demo data present
- [x] Storefront, cart, coupon, and guest checkout exercised against Apache
- [x] Customer blocked from `/admin`; kitchen, cashier, and driver limited to their permissions
- [x] Reports query fixed (order status was ambiguous) and CSV export checked
- [x] Homepage, menu, product customisation, cart totals, admin overview, and a 390px layout checked in the browser
