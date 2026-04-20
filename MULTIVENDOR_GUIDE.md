# CultureMarket LS — Multi-Vendor Marketplace Guide

## 🏢 System Architecture

This is a **true multi-vendor marketplace** where:

### **👨‍💼 Admin Role**
- Registers and manages vendor accounts
- Views all products from all vendors
- Views all orders across the platform
- Manages global platform settings
- Can access `/dashboard/` for platform-wide dashboard

### **🏪 Vendor Role** (NEW!)
- Manages **only their own products**
- Manages **only their own orders**  
- Manages **only their own promotions**
- Cannot see other vendors' data
- Access vendor dashboard at `/dashboard/vendor.php`

### **👤 Customer Role**
- Browse all products
- Place orders
- Leave reviews
- Save wishlist items
- Like products

---

## 🚀 Getting Started

### **Step 1: Run Migration**

Go to: **`http://localhost/culturemarket/migrate_to_multivendor.php`**

This will:
- ✅ Add `vendor` role to users table
- ✅ Add `vendor_id` to products, brands, and promotions  
- ✅ Create demo vendor accounts
- ✅ Link existing brands and products to vendors

### **Step 2: Login Credentials**

#### **Admin Account**
```
Email:    admin@culturemarket.co.ls
Password: admin123
Access:   http://localhost/culturemarket/dashboard/
```

#### **Vendor Accounts** (NEW)
```
Vendor 1 - Sthembile (Heritage Textiles):
  Email:    sthembile@vendor.co.ls
  Password: vendor123
  Access:   http://localhost/culturemarket/dashboard/vendor.php

Vendor 2 - Kabelo (Streetwear):
  Email:    kabelo@vendor.co.ls
  Password: vendor123

Vendor 3 - Palesa (Accessories):
  Email:    palesa@vendor.co.ls
  Password: vendor123
```

#### **Customer Account**
```
Email:    lineo@gmail.com
Password: customer123
```

---

## 📊 Database Schema Changes

### **Users Table**
- **NEW** `role` ENUM updated to: `'customer' | 'vendor' | 'admin'`

### **Brands Table**
- **NEW** `vendor_id` INT - Links brand to vendor
- Foreign key to `users(id)`

### **Products Table**
- **NEW** `vendor_id` INT - Tracks which vendor owns product
- Foreign key to `users(id)` ON DELETE CASCADE
- Each product belongs to exactly one vendor

### **Promotions Table**
- **NEW** `vendor_id` INT - Tracks which vendor created promo
- Foreign key to `users(id)` ON DELETE CASCADE
- Each promotion code belongs to one vendor

### **Orders Table**
- No change directly
- Access filtered through `order_items` → `products` → `vendor_id`

---

## 🔐 Role-Based Access Control

### **New Authorization Functions**

```php
// Authorization checks
isAdmin()                  // Returns true if admin
isVendor()                 // Returns true if vendor
isCustomer()               // Returns true if customer

// Requirement checks
requireAdmin()             // Redirect if not admin
requireVendor()            // Redirect if not vendor
requireAdminOrVendor()     // Redirect if neither
requireLogin()             // Redirect if not logged in
```

---

## 📁 Key File Updates

### **Updated Files**
- ✅ `/sql/schema.sql` - Added vendor_id columns, updated roles
- ✅ `/includes/functions.php` - New role-checking functions
- ✅ `/dashboard/vendor.php` - Filters data by vendor_id
- ✅ `migrate_to_multivendor.php` - Migration script

### **Files Needing Updates** (For Full Implementation)
- `/dashboard/products.php` - Filter by vendor
- `/dashboard/product_form.php` - Auto-assign vendor
- `/dashboard/orders.php` - Filter by vendor
- `/dashboard/promotions.php` - Filter by vendor
- `/dashboard/index.php` - Admin dashboard (show all)
- `/api/likes.php` - Already vendor-agnostic ✅
- `/api/wishlist.php` - Already vendor-agnostic ✅

---

## 🎯 Use Cases

### **Admin Workflow**
1. Login as `admin@culturemarket.co.ls`
2. Navigate to `/dashboard/`
3. See global statistics (all vendors' products/orders)
4. Register new vendors
5. Manage vendors' accounts
6. Monitor platform performance

### **Vendor Workflow**
1. Login as `sthembile@vendor.co.ls` (or other vendor)
2. Navigate to `/dashboard/vendor.php`
3. See only their products
4. See only their orders
5. Manage their promotions
6. Cannot see other vendors' data

### **Customer Workflow**
1. Login as `lineo@gmail.com`
2. Browse products (from all vendors)
3. Like products ❤️
4. Save to wishlist 📌
5. Checkout and place orders

---

## 📈 Multi-Vendor Features

### **Each Vendor Can:**
- ✅ Manage own product catalog  
- ✅ Create own promotion codes
- ✅ View own orders
- ✅ See sales metrics (only theirs)
- ✅ Track engagement (likes, saves)
- ✅ Monitor revenue
- ⏳ (Future) Track commission payouts

### **Admin Can:**
- ✅ Register/deregister vendors
- ✅ View all products (all vendors)
- ✅ View all orders (all vendors)
- ✅ Monitor global sales
- ✅ Manage platform-wide settings
- ⏳ (Future) Set commission rates
- ⏳ (Future) Process vendor payouts

### **Separation of Data:**
- 🔒 Product A (Vendor 1) → Can only be seen/edited by Vendor 1 and Admin
- 🔒 Product B (Vendor 2) → Can only be seen/edited by Vendor 2 and Admin
- 🔒 Order from Product A → Only Vendor 1 can see order details
- 🔒 Promotion Code X (Vendor 1) → Only Vendor 1 can manage it

---

## 🛠️ Technical Implementation

### **Query Filtering Example**

**Before (Admin-Only):**
```php
$products = $db->query("SELECT * FROM products")->fetchAll();
```

**After (Vendor-Filtered):**
```php
$vendorId = currentUserId();
$products = $db->prepare(
    "SELECT * FROM products WHERE vendor_id = ?"
)->execute([$vendorId])->fetchAll();
```

### **Permission Check Example**

```php
// Check if logged-in user can edit this product
$product = getProductById($productId);

if (isAdmin() || (isVendor() && $product['vendor_id'] === currentUserId())) {
    // Allow edit
} else {
    // Deny access
    setFlash('error', 'Access denied');
    redirect(BASE_URL . '/');
}
```

---

##🚀 Next Steps for Full Implementation

### **Phase 1: Complete Vendor Dashboard** ✅
1. ✅ Vendor dashboard shows only vendor's data
2. ⏳ Update `/dashboard/products.php` for vendor filtering
3. ⏳ Update `/dashboard/orders.php` for vendor filtering
4. ⏳ Update `/dashboard/promotions.php` for vendor filtering

### **Phase 2: Admin Dashboard**
1. ⏳ Update `/dashboard/index.php` to show all vendors' data
2. ⏳ Create vendor management interface
3. ⏳ Add vendor approval/verification system

### **Phase 3: Vendor Registration**
1. ⏳ Create `/auth/vendor-register.php`
2. ⏳ Admin approval workflow
3. ⏳ Vendor onboarding process

### **Phase 4: Commission & Payouts**
1. ⏳ Calculate commission per vendor
2. ⏳ Payout processing
3. ⏳ Revenue reporting

### **Phase 5: Advanced Features**
1. ⏳ Vendor messaging/support system
2. ⏳ Vendor analytics dashboard
3. ⏳ Vendor tier system (Silver, Gold, Platinum)
4. ⏳ Auto-commission calculation

---

## 📌 Important Notes

### **Data Isolation**
- Each vendor sees **only** their own data
- Admin sees **everything**
- Customers can see products from **all** vendors
- Orders show vendor association through products

### **Database Relationships**
```
User (vendor) 
  ↓
  └─→ Brands (vendor_id)
        ↓
        └─→ Products (vendor_id)
              ↓
              └─→ Order Items
                    ↓
                    └─→ Orders
```

### **Security**
- Always check `vendor_id` when filtering data
- Never trust user input for vendor_id
- Use `requireVendor()` for vendor-only pages
- Use `requireAdmin()` for admin-only pages

---

## 🧪 Testing the System

### **Test as Admin:**
1. Login as `admin@culturemarket.co.ls`
2. Go to `/dashboard/`
3. Should see all platform statistics

### **Test as Vendor:**
1. Login as `sthembile@vendor.co.ls`
2. Go to `/dashboard/vendor.php`
3. Should see only products with `vendor_id = 2`
4. Should see only orders for their products
5. Cannot navigate to other vendor pages

### **Test Data Isolation:**
1. Login as Vendor 1, note products count
2. Login as Vendor 2, note different products count
3. Admin can see all products combined
4. Verify no data leakage between vendors

---

## 📖 Documentation

- Main README: [README.md](README.md)
- Vendor Dashboard Guide: [VENDOR_DASHBOARD_GUIDE.md](VENDOR_DASHBOARD_GUIDE.md)
- Database Schema: [sql/schema.sql](sql/schema.sql)

---

**CultureMarket LS** — A True Multi-Vendor Marketplace Platform

Supporting Local Basotho Creators | Empowering Entrepreneurs | Global Reach
