# API Documentation

## Authentication

### Register
```
POST /register.php
Content-Type: application/x-www-form-urlencoded

first_name=John&last_name=Doe&email=john@example.com&password=SecurePass123&phone=1234567890
```

### Login
```
POST /login.php
Content-Type: application/x-www-form-urlencoded

email=john@example.com&password=SecurePass123
```

## Accounts

### Get All Accounts
```
GET /account-details.php
Auth: Required (session)
```

### Create Account
```
POST /create-account.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

account_type=checking&initial_balance=1000
```

## Transactions

### Deposit
```
POST /deposit.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

account_id=1&amount=500&description=Monthly deposit
```

### Withdrawal
```
POST /withdrawal.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

account_id=1&amount=100&description=ATM withdrawal
```

### Transfer
```
POST /transfer.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

from_account_id=1&to_account_number=2312345678&amount=250&description=Payment to friend
```

## Loans

### Apply for Loan
```
POST /loans.php?action=apply
Auth: Required
Content-Type: application/x-www-form-urlencoded

principal_amount=5000&interest_rate=5.5&loan_term=60
```

### Make Loan Payment
```
POST /loans.php?action=pay
Auth: Required
Content-Type: application/x-www-form-urlencoded

loan_id=1&payment_amount=100
```

## Reports

### Export Transactions (PDF)
```
GET /export-transactions.php?format=pdf&start_date=2024-01-01&end_date=2024-01-31
Auth: Required
```

### Export Transactions (CSV)
```
GET /export-transactions.php?format=csv&start_date=2024-01-01&end_date=2024-01-31
Auth: Required
```

## Support

### Create Support Ticket
```
POST /support-tickets.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

action=create&subject=Issue Title&category=technical&priority=high&message=Detailed description
```

## Bill Payments

### Pay Bill
```
POST /bill-payments.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

account_id=1&bill_name=Electric Bill&amount=150&due_date=2024-02-15
```

## Budget Management

### Create Budget
```
POST /budgets.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

action=add_budget&category=groceries&monthly_limit=500
```

## Investments

### Add Investment
```
POST /investments.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

action=add_investment&investment_type=stocks&amount=10&purchase_price=150
```

## Card Management

### Request Card
```
POST /card-management.php
Auth: Required
Content-Type: application/x-www-form-urlencoded

action=add_card&account_id=1&card_holder=JOHN DOE&card_type=debit
```

## Admin Endpoints

### Admin Dashboard
```
GET /admin-dashboard.php
Auth: Required (Admin)
```

### Get All Users
```
GET /admin-users.php
Auth: Required (Admin)
```

### Get All Transactions
```
GET /admin-transactions.php
Auth: Required (Admin)
```

## Response Format

### Success Response
```json
{
  "status": "success",
  "message": "Operation completed successfully",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

### Error Response
```json
{
  "status": "error",
  "message": "Invalid credentials"
}
```

## Authentication Headers

All authenticated requests require valid session. Session starts after login.

```
Cookie: PHPSESSID=abc123xyz789
```

## Rate Limiting

- Login attempts: 5 per 15 minutes
- API calls: 100 per minute
- File uploads: 10 MB max

## Error Codes

- `200` - OK
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `500` - Server Error
- `503` - Service Unavailable
