# ZOVIO Data Model & Entity Relationships

## 1. Entity Relationship Diagram

```text
categories (1) ──────< (N) dishes (1) ──────< (N) order_items (N) >────── (1) orders
                                                                              │
                                                                              │ (1)
                                                                              ▼
                                                                     order_reviews (N)

restaurant_tables (1) ──────< (N) reservations

users (logical link via user_id / phone / email) ──> orders, reservations, order_reviews, ai_chat_logs
admins (standalone)
beverage_studio_items (standalone; referenced in cart as custom_bev_<id>)
```

## 2. Core Status Enums
- **Order Status (`orders.status`):** `pending` -> `confirmed` -> `preparing` -> `out_for_delivery` -> `delivered` | `cancelled`
- **Reservation Status (`reservations.status`):** `pending` | `confirmed` | `completed` | `cancelled` | `rejected` | `no_show` (Customer bookings in `reservations.php` are inserted directly as `confirmed`.)
- **Beverage Category (`beverage_studio_items.category`):** `coffee` | `smoothie` | `juice` | `tea`

## 3. Cart-to-Order Transformation (`checkout.php`)
- Client sends `cart_data` JSON array from `foods_inn_cart`: `{ id, name, price, qty, img }`.
- Numeric `id` or `cust_<id>_...` maps to `dishes.id` (`order_items.dish_id`).
- Non-numeric IDs (e.g., `custom_bev_<id>` from ZOVIO AI or custom drinks from `make-beverage.php`) are stored with `order_items.dish_id = NULL`.
- Delivery fee rule: `0.00` if `subtotal >= 1500`, else `150.00`.
