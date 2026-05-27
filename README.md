# Bank Management System (PHP)

A comprehensive banking system built with PHP, MySQL, Bootstrap 5, and vanilla JavaScript. This system provides complete banking features including account management, transactions, loan management, and more.

## Features

### User Management
- User registration with validation
- Secure login with password hashing (BCrypt)
- Account lockout after failed login attempts
- Profile management
- Password change functionality
- Session management

### Account Management
- Multiple account types (Checking, Savings, Business)
- Unique account number generation
- Account status management (Active, Dormant, Closed)
- Interest rate calculation
- Account balance tracking

### Transactions
- Deposits
- Withdrawals
- Fund transfers between accounts
- Transaction history
- Reference number generation
- Transaction status tracking

### Loan Management
- Loan application and approval
- Amortization calculation
- Monthly payment tracking
- Payment history
- Loan status management
- Interest calculation

### Security Features
- SQL Injection prevention (Prepared statements)
- XSS protection
- CSRF protection
- Password hashing with BCrypt
- Secure session management
- Input sanitization and validation
- Account lockout mechanism

## Installation

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Apache with mod_rewrite
- Composer (optional)

### Steps

1. **Clone the repository**
```bash
git clone https://github.com/Tansho098/bank-script.git
cd bank-script
```

2. **Create database**
```bash
mysql -u root -p
CREATE DATABASE bank_system;
USE bank_system;
SOURCE database/schema.sql;
```

3. **Configure database connection**
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'bank_system');
```

4. **Set up file permissions**
```bash
chmod 755 public/
chmod 644 public/*.php
```

5. **Access the application**
Navigate to `http://localhost/bank-script/public/` in your browser

## Directory Structure

```
bank-script/
├── config/
│   ├── database.php          # Database configuration
│   └── init.php              # Initialization and helpers
├── classes/
│   ├── User.php              # User class
│   ├── Account.php           # Account class
│   ├── Transaction.php       # Transaction class
│   └── Loan.php              # Loan class
├── database/
│   └── schema.sql            # Database schema
├── public/
│   ├── index.php
│   ├── register.php
│   ├── login.php
│   ├── dashboard.php
│   ├── deposit.php
│   ├── withdrawal.php
│   ├── transfer.php
│   ├── loans.php
│   ├── profile.php
│   ├── logout.php
│   └── .htaccess
└── README.md
```

## API Endpoints

### Authentication
- `POST /login.php` - User login
- `POST /register.php` - User registration
- `GET /logout.php` - User logout

### Dashboard
- `GET /dashboard.php` - Main dashboard

### Accounts
- `GET /account-details.php?id={id}` - View account details
- `POST /create-account.php` - Create new account

### Transactions
- `POST /deposit.php` - Make deposit
- `POST /withdrawal.php` - Make withdrawal
- `POST /transfer.php` - Transfer money

### Loans
- `GET /loans.php` - View loans
- `POST /apply-loan.php` - Apply for loan
- `POST /pay-loan.php` - Make loan payment

## Database Schema

### Users Table
- Stores user profile information
- Handles authentication
- Tracks login attempts

### Accounts Table
- Multiple account types
- Account balance
- Interest rates

### Transactions Table
- Complete transaction history
- Reference tracking
- Transaction status

### Loans Table
- Loan information
- Amortization details
- Payment schedule

### Loan Payments Table
- Payment history
- Interest/Principal breakdown

## Security Considerations

1. **Always use prepared statements** to prevent SQL injection
2. **Hash passwords** using BCrypt
3. **Validate all user inputs** on both client and server
4. **Use HTTPS** in production
5. **Implement rate limiting** for login attempts
6. **Store sensitive data** securely
7. **Regular security audits**
8. **Keep dependencies updated**

## Future Enhancements

- [ ] REST API endpoints
- [ ] Advanced reporting and analytics
- [ ] Mobile app
- [ ] Blockchain integration
- [ ] AI-based fraud detection
- [ ] Multi-currency support
- [ ] Scheduled transactions
- [ ] Budget management
- [ ] Investment portfolio
- [ ] Credit scoring system

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For issues and questions, please create an issue on GitHub or contact support@banksystem.com

## Disclaimer

This is a demonstration/educational project. Do not use in production without proper security audits and compliance with financial regulations.