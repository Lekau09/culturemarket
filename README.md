# CultureMarket LS - E-Commerce Platform

## Overview

**CultureMarket LS** is a modern e-commerce marketplace platform designed to celebrate and promote authentic Basotho culture, streetwear, and heritage textiles. Built as a digital marketplace for local Basotho designers and artisan producers, it connects cultural creators with customers both locally (Lesotho, South Africa) and internationally (UK, USA, and beyond).

### Business Model
- **Multi-vendor marketplace** with brand/vendor storefronts
- **Commission-based revenue** (15% default commission on sales)
- **B2C model** - Direct customer engagement with premium cultural products
- **Geographic focus** - Lesotho-based with regional and international expansion

---

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     CLIENT LAYER                            │
│  ┌──────────────────────────────────────────────────────┐   │
│  │  Web Browser (Desktop/Mobile)                        │   │
│  │  - HTML5/CSS3 (Professional UI)                      │   │
│  │  - JavaScript (Vanilla + jQuery)                     │   │
│  │  - Bootstrap 5.3 (Responsive Framework)              │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                           │
                    HTTP/HTTPS Requests
                           │
┌─────────────────────────────────────────────────────────────┐
│                  API/BUSINESS LOGIC LAYER                   │
│  ┌──────────────────────────────────────────────────────┐   │
│  │  PHP 8.0+ (Server-Side Logic)                        │   │
│  │  ┌────────────────────────────────────────────────┐  │   │
│  │  │ API Endpoints                                  │  │   │
│  │  │ - /api/cart.php       (Shopping cart)          │  │   │
│  │  │ - /api/wishlist.php   (Favorites)              │  │   │
│  │  │ - /api/likes.php      (Product engagement)     │  │   │
│  │  │ - /api/notifications.php (Alerts & updates)   │  │   │
│  │  │ - /api/search.php     (Product search)         │  │   │
│  │  │ - /api/orders.php     (Order processing)       │  │   │
│  │  │ - /api/promo.php      (Discount codes)         │  │   │
│  │  └────────────────────────────────────────────────┘  │   │
│  │  ┌────────────────────────────────────────────────┐  │   │
│  │  │ Core Modules                                   │  │   │
│  │  │ - Authentication (Login/Register/Sessions)    │  │   │
│  │  │ - Product Management                          │  │   │
│  │  │ - User Accounts & Profiles                    │  │   │
│  │  │ - Order Management & Fulfillment              │  │   │
│  │  │ - Review & Rating System                      │  │   │
│  │  │ - Promotion & Discount Management             │  │   │
│  │  │ - Notification System                         │  │   │
│  │  │ - File Upload (Product Images)                │  │   │
│  │  └────────────────────────────────────────────────┘  │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                           │
                    SQL Queries (PDO)
                           │
┌─────────────────────────────────────────────────────────────┐
│                  DATA PERSISTENCE LAYER                     │
│  ┌──────────────────────────────────────────────────────┐   │
│  │  MySQL 5.7+ Database                                │   │
│  │  ┌────────────────────────────────────────────────┐  │   │
│  │  │ Core Tables                                    │  │   │
│  │  │ - users            (Customers & admins)        │  │   │
│  │  │ - products         (Product catalog)           │  │   │
│  │  │ - categories       (Product categories)        │  │   │
│  │  │ - brands           (Vendor/brand info)         │  │   │
│  │  │ - orders           (Order records)             │  │   │
│  │  │ - order_items      (Order line items)          │  │   │
│  │  │ - reviews          (Customer feedback)         │  │   │
│  │  │ - cart             (Shopping cart items)       │  │   │
│  │  │ - promotions       (Discount codes)            │  │   │
│  │  │ - wishlist         (Saved products)            │  │   │
│  │  │ - product_likes    (Product engagement)        │  │   │
│  │  │ - notifications    (User alerts)               │  │   │
│  │  │ - vendor_info      (Vendor profiles)           │  │   │
│  │  │ - review_votes     (Helpful/unhelpful votes)   │  │   │
│  │  └────────────────────────────────────────────────┘  │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                           │
                      File Storage
                           │
┌─────────────────────────────────────────────────────────────┐
│                    FILE SYSTEM LAYER                        │
│  ┌──────────────────────────────────────────────────────┐   │
│  │  /uploads/          (User-uploaded files)            │   │
│  │  ├── products/      (Product images)                 │   │
│  │  ├── brands/        (Brand logos)                    │   │
│  │  ├── banners/       (Promotional images)             │   │
│  │  /assets/           (Static assets)                  │   │
│  │  ├── css/           (Stylesheets)                    │   │
│  │  ├── js/            (JavaScript)                     │   │
│  │  ├── images/        (Static images)                  │   │
│  │  └── icons/         (SVG icons)                      │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
```

---

## Features Implemented

### ✅ **1. Product & Service Management**
- Admin dashboard for product CRUD operations
- Product categorization (Streetwear, Heritage Textiles, Accessories, Limited Editions)
- Brand management with vendor profiles
- Product images, descriptions, and metadata
- Inventory/stock tracking
- Product status (active, draft, out_of_stock)
- Featured product highlighting
- Compare pricing (original vs. sale price)

### ✅ **2. Vendor/Storefront Management**
- Brand/vendor storefront pages (`/brands/storefront.php`)
- Vendor dashboard with statistics overview
- Product performance metrics (likes, sales, reviews)
- Vendor rating and review aggregation
- Commission tracking and earnings calculation
- Vendor verification status

### ✅ **3. Order Management**
- Complete order lifecycle (pending → confirmed → shipped → delivered)
- Order tracking page and detail views
- Order status history and timestamps
- Order confirmation emails
- Order notifications to admins and customers

### ✅ **4. Delivery Options**
- Pickup (Maseru)
- Local delivery (Lesotho & South Africa)
- International courier integration (UK, USA, and beyond)
- Delivery fee calculation
- Shipping address management

### ✅ **5. Payment Options**
- M-Pesa (mobile money - Lesotho)
- EcoCash (mobile money - Zimbabwe region)
- Cash on Delivery (COD)
- Simulated payment processing
- Order total with tax/fee calculations

### ✅ **6. User Authentication & Account Management**
- Secure registration and login (password hashing with bcrypt)
- Session management
- User profiles with addresses and contact info
- Role-based access (customer, admin, vendor)
- Password reset capability
- Account preferences

### ✅ **7. Customer Reviews & Ratings**
- 5-star rating system
- Written review comments
- Rating aggregation and averages
- Review timestamps and user attribution
- Helpful/unhelpful voting on reviews (infrastructure in place)

### ✅ **8. Search & Product Categorization**
- Full-text product search
- Search by name, description, brand
- Category filtering (4 main categories)
- Live search suggestions (AJAX)
- Sorting options (newest, price, name, rating)
- Price range filtering

### ✅ **9. Social Features**
- **Wishlist/Favorites** - Save products for later (`/wishlist/`)
- **Product Likes** - Track popular products
- **Review Voting** - Mark reviews as helpful/unhelpful
- **Notifications Center** - Real-time alerts
  - Order status updates
  - Promotional alerts
  - Product availability alerts
  - Review notifications
- **Brand Following** - View vendor storefronts

### ✅ **10. Promotional Features**
- Discount code system (promo codes)
- Percentage-based discounts
- Minimum order requirements
- Usage limitations and expiration dates
- Active/inactive promotion management
- Admin panel for promotion creation

### ✅ **11. Admin Dashboard**
- Comprehensive admin dashboard at `/dashboard/index.php`
- System-wide statistics and metrics
- Global order and product management
- Full CRUD operations for all entities
- Advanced reporting and analytics

### ✅ **12. Professional Vendor Dashboard** 🎯
- **Dedicated Vendor Portal** at `/dashboard/vendor.php`
- **Real-time Statistics:**
  - Total products in catalog
  - Pending orders needing attention
  - Total revenue & monthly breakdown
  - Product likes count (engagement metric)
  - Total wishlist saves
  - Average customer rating
- **Recent Orders Table** with full details:
  - Order ID with link to details
  - Customer names
  - Item quantities
  - Order amounts (formatted prices)
  - Status badges (Pending/Confirmed/Shipped/Delivered)
  - Creation dates
- **Interactive Product Grid:**
  - Beautiful product cards with hover effects
  - Product images with overlay controls
  - **❤️ Like Button** - Track product engagement (fully functional AJAX)
  - **📌 Save to Wishlist** - Let customers save products (fully functional AJAX)
  - Performance metrics: Price, Stock, Sales Count, Revenue
  - Engagement stats: Total Likes, Wishlist Saves, Reviews, Ratings
- **Quick Action Buttons:**
  - Add New Product
  - Manage Products
  - View Orders
  - Manage Promotions
- **Professional Dashboard Design:**
  - Matches admin dashboard styling
  - Responsive grid layout (mobile-friendly)
  - Beautiful gradient stat cards with icons
  - Color-coded status indicators
  - Smooth animations and transitions
  - Notification popups for interactions

### ✅ **12. Shopping Cart**
- Add/remove products from cart
- Update quantities
- Cart persistence (session-based)
- Subtotal and total calculations
- Apply discount codes
- Delivery fee addition
- Clear cart option

### ✅ **13. Checkout & Order Processing**
- Multi-step checkout process
- Shipping address selection
- Delivery method selection
- Payment method selection
- Order review and confirmation
- Order confirmation page with tracking info

### ✅ **14. Notifications System**
- User notification center (`/account/notifications.php`)
- Unread notification badge in navbar
- Notification types (order, promotion, review, message)
- Mark as read functionality
- Real-time notification fetching
- Notification history

---

## Tools & Technologies Used

### **Backend**
- **PHP 8.0+** - Server-side programming language
- **MySQL 5.7+** - Relational database
- **PDO** - Database abstraction layer for secure SQL queries
- **bcrypt** - Password hashing algorithm

### **Frontend**
- **HTML5** - Semantic markup
- **CSS3** - Custom design system with CSS variables
- **JavaScript (Vanilla)** - Client-side interactions
- **Bootstrap 5.3** - Responsive component framework
- **SVG** - Scalable vector icons (professional icons replacing emojis)

### **Design System**
- **Plus Jakarta Sans** - Modern heading font
- **Inter** - Clean body font
- **Color Palette:**
  - Primary: Charcoal (#2c2c2c)
  - Accent: Slate Teal (#5a7c7f)
  - Success: Green (#27ae60)
  - Danger/Warning: Red/Orange
- **Spacing System** - CSS custom properties (--space-xs through --space-4xl)
- **Typography Scale** - Professional h1-h6 sizing

### **Server Environment**
- **Apache 2.4** - Web server
- **XAMPP** - Development environment (running on localhost:3000)

### **Development Tools**
- **VS Code** - Code editor
- **Git** - Version control
- **phpMyAdmin** - Database management

### **APIs & Integrations**
- **RESTful API** structure for cart, wishlist, likes, notifications
- **AJAX** for live search and dynamic updates
- **JSON** for API responses

---

## File Structure

```
/culturemarket/
├── index.php                          # Homepage with featured products
├── setup.php                          # Database setup script
│
├── /auth/                             # Authentication pages
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── /account/                          # User account pages
│   ├── index.php                      # Profile
│   ├── profile.php                    # Profile settings
│   └── notifications.php              # Notification center
│
├── /api/                              # RESTful API endpoints
│   ├── cart.php                       # Shopping cart API
│   ├── orders.php                     # Order processing
│   ├── promo.php                      # Discount codes
│   ├── search.php                     # Product search
│   ├── wishlist.php                   # Favorites API
│   ├── likes.php                      # Product likes API
│   └── notifications.php              # Notifications API
│
├── /products/                         # Product browsing
│   ├── index.php                      # Product listing with filters
│   └── detail.php                     # Single product details
│
├── /brands/                           # Brand/vendor storefronts
│   └── storefront.php                 # Brand page with all products
│
├── /cart/                             # Shopping cart
│   └── index.php
│
├── /checkout/                         # Order checkout
│   ├── index.php                      # Checkout form
│   └── process.php                    # Order processing
│
├── /orders/                           # Order management
│   ├── index.php                      # Orders list
│   ├── detail.php                     # Order details
│   └── confirmation.php               # Order confirmation
│
├── /wishlist/                         # Wishlist/favorites
│   └── index.php
│
├── /dashboard/                        # Admin/vendor dashboard
│   ├── index.php                      # Main dashboard
│   ├── vendor.php                     # Vendor dashboard
│   ├── products.php                   # Product management
│   ├── product_form.php               # Add/edit products
│   ├── orders.php                     # Order management
│   ├── promotions.php                 # Promo code management
│   └── /includes/
│       └── sidebar.php
│
├── /config/                           # Configuration
│   ├── constants.php
│   └── database.php
│
├── /includes/                         # Reusable components
│   ├── header.php                     # Navigation & head
│   ├── footer.php                     # Footer
│   └── functions.php                  # Utility functions
│
├── /assets/                           # Static assets
│   ├── /css/
│   │   ├── globals.css                # Design system
│   │   ├── bootstrap-enhancements.css # Bootstrap overrides
│   │   ├── products.css
│   │   ├── cart.css
│   │   ├── dashboard.css
│   │   └── account.css
│   ├── /js/
│   │   ├── main.js                    # Core functionality
│   │   ├── cart.js
│   │   ├── checkout.js
│   │   └── dashboard.js
│   └── /images/
│       ├── /products/                 # Product images
│       ├── /categories/               # Category images
│       ├── /brands/                   # Brand logos
│       └── hero-bg.jpg                # Hero image
│
├── /uploads/                          # User uploads
│   └── /products/                     # Uploaded product images
│
├── /sql/                              # Database files
│   └── schema.sql                     # Database schema
│
└── README.md                          # This file
```

---

## Key Statistics

- **14+ database tables** with proper relationships
- **7 API endpoints** for AJAX interactions
- **20+ pages** for browsing, checkout, and management
- **600+ lines** of CSS custom design system
- **300+ lines** of core JavaScript functionality
- **15+ utility functions** for business logic
- **Professional SVG icons** (no emojis)
- **Responsive design** (mobile-first, works on all devices)

---

## Getting Started

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser (Chrome, Firefox, Safari, Edge)

### Installation

1. **Start XAMPP Services**
   ```bash
   cd c:\xampp
   .\apache_start.bat
   .\mysql_start.bat
   ```

2. **Navigate to Setup**
   - Open browser: `http://localhost/culturemarket/setup.php`
   - Database will be created automatically

3. **Login with Demo Credentials**
   - **Admin:** admin@culturemarket.co.ls / admin123
   - **Customer:** lineo@gmail.com / customer123

4. **Access Different Sections**
   - **Homepage:** http://localhost/culturemarket/
   - **Shop:** http://localhost/culturemarket/products/
   - **Admin Dashboard:** http://localhost/culturemarket/dashboard/
   - **Vendor Dashboard:** http://localhost/culturemarket/dashboard/vendor.php
   - **Notifications:** http://localhost/culturemarket/account/notifications.php
   - **Wishlist:** http://localhost/culturemarket/wishlist/

---

## Core Features Summary

| Feature | Status | Location |
|---------|--------|----------|
| Product Browsing | ✅ Active | `/products/` |
| Product Details | ✅ Active | `/products/detail.php` |
| Shopping Cart | ✅ Active | `/cart/` |
| Checkout | ✅ Active | `/checkout/` |
| Order Tracking | ✅ Active | `/orders/` |
| User Accounts | ✅ Active | `/account/` |
| Reviews & Ratings | ✅ Active | Product detail pages |
| Wishlist | ✅ Active | `/wishlist/` |
| Notifications | ✅ Active | `/account/notifications.php` |
| Discount/Promo | ✅ Active | During checkout |
| Admin Dashboard | ✅ Active | `/dashboard/` |
| **Vendor Dashboard** 🎯 | ✅ **Fully Active** | **`/dashboard/vendor.php`** |
| Brand Storefronts | ✅ Active | `/brands/storefront.php` |
| Product Likes | ✅ Active | Vendor dashboard & product cards |
| Product Wishlist | ✅ Active | Vendor dashboard & product cards |
| Search | ✅ Active | Homepage & navbar |

---

## Security Features

- ✅ Password hashing (bcrypt)
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS protection (htmlspecialchars() sanitization)
- ✅ Session-based authentication
- ✅ Role-based access control
- ✅ CSRF token protection (via sessions)
- ✅ Secure file uploads with validation

---

## Future Enhancements

1. **Payment Gateway Integration** - Real M-Pesa/EcoCash API
2. **Multi-vendor Revenue Split** - Automated commission payouts
3. **Vendor Analytics** - Advanced metrics and insights
4. **Product Variants** - Size/color/material options
5. **Customer Chat** - Direct messaging with vendors
6. **Email Notifications** - Transactional and marketing emails
7. **API Documentation** - Complete REST API docs
8. **Mobile App** - React Native or Flutter app
9. **Advanced Search** - Elasticsearch integration
10. **Social Integration** - Facebook/Instagram shopping

---

## Contact & Support

For questions or issues:
- **Email:** admin@culturemarket.co.ls
- **Repository:** GitHub (add your repo link)

---

**CultureMarket LS** - Celebrating Basotho Culture | Supporting Local Creatives | Global Reach
