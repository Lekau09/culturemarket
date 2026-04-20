# Vendor Dashboard Guide

## 🎯 Overview

The **Professional Vendor Dashboard** (`/dashboard/vendor.php`) is the heart of vendor operations in CultureMarket LS. It provides comprehensive insights into product performance, customer engagement, and sales metrics.

---

## 📍 Access

**URL:** `http://localhost/culturemarket/dashboard/vendor.php`

**Requirements:**
- Must be logged in as **admin**
- Uses session-based authentication
- Professional dashboard with sidebar navigation

---

## 📊 Dashboard Statistics

### Main Stat Cards (6 Metrics)

1. **Total Products** 📦
   - Count of all products in catalog
   - Shows "Active items in catalog"
   - Quick link to manage products

2. **Pending Orders** ⏱️
   - Orders awaiting confirmation
   - Color: Red gradient
   - Indicates immediate action needed

3. **Total Revenue** 💰
   - Sum of completed orders (confirmed, shipped, delivered)
   - Shows this month's breakdown
   - Formatted as currency

4. **Product Likes** ❤️
   - Total engagement metric
   - Counts all product likes across storefront
   - Shows customer interest level

5. **Wishlist Saves** 📌
   - Total products saved by customers
   - Indicates purchase intent
   - Customer preference metric

6. **Average Rating** ⭐
   - Aggregated from all customer reviews
   - 5-star system with decimal precision
   - Shows product/vendor credibility

---

## 🚀 Quick Actions

4 prominent action buttons for rapid access:

| Button | Function | Icon |
|--------|----------|------|
| **Add Product** | Navigate to create new product | Plus icon |
| **Manage Products** | View & edit all products | Grid icon |
| **View Orders** | See all orders | Document icon |
| **Promotions** | Manage discount codes | Tag icon |

---

## 📋 Recent Orders Table

Displays the 8 most recent orders with:

| Column | Details |
|--------|---------|
| **Order ID** | Clickable link to order details (e.g., #1234) |
| **Customer** | Customer name from user profile |
| **Items** | Number of line items in order |
| **Amount** | Total order value (formatted currency) |
| **Status** | Color-coded badge |
| **Date** | Order creation date (e.g., "Jan 15, 2024") |

### Status Colors

- 🟨 **Pending** (Yellow) - Awaiting confirmation
- 🔵 **Confirmed** (Blue) - Order confirmed
- 🔷 **Shipped** (Cyan) - In transit
- 🟢 **Delivered** (Green) - Successfully delivered
- 🔴 **Cancelled** (Red) - Order cancelled

---

## 🛍️ Top Products Grid

Displays 12 product cards with comprehensive metrics and interactive features.

### Product Card Components

```
┌──────────────────────────────────────┐
│  [Product Image with Overlay]        │
│  ┌────────────────────────────────┐  │
│  │  ❤️ Like Button  📌 Wishlist   │  │ (Appears on hover)
│  └────────────────────────────────┘  │
├──────────────────────────────────────┤
│  Product Name                        │
│  ┌────────────────┬────────────────┐ │
│  │ Price: $XX.XX  │ Stock: 45      │ │
│  │ Sold: 123      │ Revenue: $XXXX │ │
│  └────────────────┴────────────────┘ │
│  ┌──┬──────┬──────┬──────┬────────┐  │
│  │❤️│👤    │📝    │⭐    │Rating  │  │
│  │45│Likes │120   │78    │4.5 ★   │  │
│  │  │Saved │Reviews       │      │  │
│  └──┴──────┴──────┴──────┴────────┘  │
└──────────────────────────────────────┘
```

### Product Metrics

| Metric | Description | Example |
|--------|-------------|---------|
| **Price** | Product selling price | $49.99 |
| **Stock** | Current inventory | 45 units |
| **Sold** | Lifetime sales count | 123 units |
| **Revenue** | Total revenue from this product | $5,999.00 |
| **Likes** | Total product likes | 45 ❤️ |
| **Saved** | Total wishlist saves | 120 📌 |
| **Reviews** | Number of customer reviews | 78 reviews |
| **Rating** | Average star rating | 4.5 ⭐ |

---

## 🎨 Interactive Features

### ❤️ Like Button (Fully Functional)

**Location:** Appears when hovering over product image

**Features:**
- Click to toggle like/unlike
- Updates like count in real-time
- Stored in `product_likes` table
- AJAX call to `/api/likes.php`
- Success notification popup

**API Endpoint:**
```php
POST /api/likes.php
- action: 'toggle' | 'like' | 'unlike'
- product_id: integer
```

**Response:**
```json
{
  "success": true,
  "message": "Like updated",
  "total_likes": 45
}
```

### 📌 Wishlist Button (Fully Functional)

**Location:** Appears when hovering over product image

**Features:**
- Click to save/remove from wishlist
- Toggles wishlist state
- Button styling changes on active state
- Updates wishlist count in real-time
- Stored in `wishlist` table
- AJAX call to `/api/wishlist.php`
- Success notification popup

**API Endpoint:**
```php
POST /api/wishlist.php
- action: 'toggle' | 'add' | 'remove'
- product_id: integer
```

**Response:**
```json
{
  "success": true,
  "message": "Added to wishlist",
  "action": "added",
  "is_saved": true
}
```

---

## 🎯 Key Features

### 1. Real-Time Statistics
- Dashboard stats update based on current database state
- No caching - always shows live data
- Automatic calculations for averages and totals

### 2. Responsive Design
- Works on desktop (1920px+), tablet (768px+), and mobile
- Grid layouts adapt to screen size
- Sidebar collapses on mobile (hamburger menu)

### 3. Professional Styling
- Matches admin dashboard design system
- Gradient backgrounds on stat cards
- Hover effects and animations
- Color-coded status indicators
- SVG icons throughout

### 4. User Experience
- Quick navigation via sidebar
- One-click access to management pages
- Visual feedback on all interactions
- Notification toasts for actions
- Table rows highlight on hover

### 5. Data Integrity
- All data pulled directly from database
- PDO prepared statements (SQL injection safe)
- Session-based authentication
- Role-based access control

---

## 🔒 Security

✅ **Password Hashing** - bcrypt encryption for sensitive data
✅ **SQL Injection Prevention** - PDO prepared statements
✅ **XSS Protection** - htmlspecialchars() sanitization
✅ **Session Security** - Server-side session management
✅ **CSRF Protection** - Session tokens via forms
✅ **Role-Based Access** - Admin-only access enforcement

---

## 🚀 Technical Stack

- **Backend:** PHP 8.0+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Framework:** Bootstrap 5.3
- **API:** RESTful endpoints (JSON responses)
- **Icons:** SVG (scalable, professional)

---

## 📝 Database Tables Used

| Table | Purpose |
|-------|---------|
| `users` | Vendor/admin user accounts |
| `products` | Product information |
| `orders` | Order records |
| `order_items` | Line items in orders |
| `product_likes` | Product engagement tracking |
| `wishlist` | Customer saved products |
| `reviews` | Customer reviews & ratings |
| `brands` | Vendor/brand information |

---

## 🔧 File References

| File | Purpose |
|------|---------|
| `dashboard/vendor.php` | Main dashboard page |
| `api/likes.php` | Like/unlike API endpoint |
| `api/wishlist.php` | Wishlist CRUD API |
| `config/database.php` | Database connection |
| `includes/functions.php` | Utility functions |
| `assets/css/dashboard.css` | Dashboard styling |

---

## 🎓 Usage Tips

1. **Monitor Pending Orders First** - Check the orange "Pending Orders" stat to respond quickly

2. **Focus on Top Products** - Use the product grid to identify best sellers

3. **Track Engagement** - Monitor likes and wishlist saves to understand customer preferences

4. **Quick Actions** - Use action buttons to perform common tasks without searching

5. **Check Status** - Use color-coded order statuses to quickly assess fulfillment status

---

## 📈 Metrics Interpretation

| Metric | What It Means | Good Sign |
|--------|---------------|-----------|
| **High Likes** | Product is engaging customers | ✅ More than 30 per product |
| **High Wishlist** | Strong purchase intent | ✅ More than 50 total |
| **Low Pending Orders** | Good fulfillment rate | ✅ Less than 5 pending |
| **High Revenue/Month** | Strong sales performance | ✅ Growing month-over-month |
| **High Avg Rating** | Quality products/service | ✅ Above 4.0 stars |

---

## 🆘 Troubleshooting

### Like button not working?
- Check if `/api/likes.php` is accessible
- Ensure user is logged in
- Check browser console for JavaScript errors

### Wishlist button not responding?
- Verify `/api/wishlist.php` endpoint exists
- Confirm database connection is active
- Check if `wishlist` table exists in database

### Stats showing zero?
- Verify data exists in database tables
- Check SQL queries in dashboard code
- Ensure proper relationships between tables

### Styling looks off?
- Clear browser cache (Ctrl+Shift+Delete)
- Check CSS files are loading (network tab)
- Verify `/assets/css/dashboard.css` exists

---

## 📞 Support

For issues or questions:
- Check the main [README.md](README.md) for system overview
- Review PHP error logs in XAMPP
- Check browser console for JavaScript errors
- Verify database connectivity via phpMyAdmin

---

**CultureMarket LS Vendor Dashboard** — Empowering local creators | Made with ❤️

