# LuxeLane eCommerce Website

A modern, full-stack eCommerce website built with HTML, CSS, JavaScript, PHP, and MySQL. Features a complete shopping experience with user authentication, product management, shopping cart, checkout, and admin dashboard.

## Features

### Customer Features
- **User Authentication**: Registration, login, logout, and profile management
- **Product Browsing**: Browse products by categories with search functionality
- **Shopping Cart**: Add, remove, and update items in cart
- **Wishlist**: Save favorite products for later
- **Checkout Process**: Complete order placement with address management
- **Order Tracking**: View order history and status
- **Responsive Design**: Mobile-friendly interface

### Admin Features
- **Dashboard**: Overview of orders, products, and sales statistics
- **Product Management**: Add, edit, and manage products
- **Category Management**: Organize products into categories
- **Order Management**: Process and track customer orders
- **Customer Management**: View and manage customer accounts
- **Reports**: Sales and performance analytics

### Product Categories
- Furniture (Living Room, Bedroom, Dining Room)
- Clothing (Men's & Women's)
- Shoes (Men's & Women's)
- Accessories (Backpacks, Hats, Jewelry)
- Electronics

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Styling**: Custom CSS with modern design patterns
- **Icons**: Font Awesome 6.0
- **Fonts**: Google Fonts (Inter)

## Installation & Setup

### Prerequisites
- XAMPP/WAMP/LAMP server
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, Safari, Edge)

### Installation Steps

1. **Download/Clone the Project**
   ```bash
   git clone [repository-url]
   # Or download and extract the ZIP file
   ```

2. **Setup Database**
   - Start your XAMPP/WAMP server
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `shopiq_ecommerce`
   - Import the database schema from `database/schema.sql`

3. **Configure Database Connection**
   - Open `config/database.php`
   - Update database credentials if needed:
     ```php
     private $host = 'localhost';
     private $db_name = 'shopiq_ecommerce';
     private $username = 'root';
     private $password = '';
     ```

4. **Setup File Permissions**
   - Ensure the web server has read/write permissions to the project directory
   - Create `assets/images/products/` directory for product images

5. **Start the Application**
   - Place the project files in your web server directory (htdocs for XAMPP)
   - Access the website at `http://localhost/LuxeLane`

### Default Admin Account
- **Username**: admin
- **Email**: admin@luxelane.com
- **Password**: password (change this after first login)

## Project Structure

```
LuxeLane/
├── assets/
│   ├── css/
│   │   └── style.css          # Main stylesheet
│   ├── js/
│   │   └── main.js           # Main JavaScript file
│   └── images/               # Static images
├── classes/
│   ├── User.php              # User management class
│   ├── Product.php           # Product management class
│   ├── Cart.php              # Cart and wishlist class
│   └── Order.php             # Order management class
├── config/
│   └── database.php          # Database configuration
├── database/
│   └── schema.sql            # Database schema and sample data
├── admin/
│   └── index.php             # Admin dashboard
├── api/
│   ├── products.php           # Products API endpoint
│   └── categories.php         # Categories API endpoint
├── auth.php                   # Authentication handler
├── cart.php                   # Cart API endpoint
├── wishlist.php               # Wishlist API endpoint
├── checkout.php               # Checkout page
├── order-confirmation.php     # Order confirmation page
├── products.php               # Products listing page
└── index.php                  # Homepage
```

## Usage Guide

### For Customers

1. **Browse Products**
   - Visit the homepage to see featured products
   - Use the navigation menu to browse by category
   - Use the search bar to find specific products

2. **Create Account**
   - Click "Register" to create a new account
   - Fill in your details and submit the form
   - Login with your credentials

3. **Shopping**
   - Click on products to view details
   - Add items to cart or wishlist
   - Proceed to checkout when ready

4. **Checkout**
   - Review your cart items
   - Enter shipping and billing information
   - Select payment method
   - Complete the order

### For Administrators

1. **Access Admin Panel**
   - Login with admin credentials
   - Click on your profile dropdown
   - Select "Admin Panel"

2. **Manage Products**
   - Navigate to Products section
   - Add new products with images and details
   - Edit existing products
   - Manage product categories

3. **Process Orders**
   - View all orders in the Orders section
   - Update order status as they progress
   - Track payment status

4. **Monitor Performance**
   - Check dashboard for sales statistics
   - View recent orders and top products
   - Monitor customer activity

## Customization

### Adding New Product Categories
1. Add category to database using phpMyAdmin
2. Update the category icon mapping in `products.php`
3. Add navigation links in the header

### Styling Customization
- Modify `assets/css/style.css` for design changes
- Update color scheme by changing CSS variables
- Add new components following the existing pattern

### Adding New Features
- Create new PHP classes in the `classes/` directory
- Add API endpoints in the `api/` directory
- Update JavaScript in `assets/js/main.js`

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- CSRF protection for forms
- Session management
- Input validation and sanitization

## Browser Support

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is open source and available under the [MIT License](LICENSE).

## Support

For support and questions:
- Create an issue in the repository
- Contact: support@luxelane.com

## Changelog

### Version 1.0.0
- Initial release
- Complete eCommerce functionality
- Admin dashboard
- Responsive design
- Modern UI/UX

---

**LuxeLane eCommerce** - Your modern online shopping solution!
