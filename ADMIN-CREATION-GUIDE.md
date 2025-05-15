# Central Admin User Creation Guide

This guide explains the different ways to create a central admin user for your ESS-Laravel-12 application.

## Method 1: Using the Default Script

1. Double-click on `create-admin.bat` in the project directory
2. The script will create an admin user with these default credentials:
   - Email: `admin@example.com`
   - Password: `admin123`
   - Name: `Admin User`

## Method 2: Creating a Custom Admin User

1. Double-click on `create-custom-admin.bat` in the project directory
2. Follow the prompts to enter your preferred:
   - Admin name
   - Admin email
   - Admin password (must be at least 8 characters)

## Method 3: Using Artisan Command (Recommended)

You can use the Artisan command to create or update a central admin user:

```bash
# Create admin with prompts for all details
php artisan central:create-admin

# Create admin with specific name
php artisan central:create-admin --name="Your Name"

# Create admin with specific email
php artisan central:create-admin --email="your.email@example.com"

# Create admin with all details specified
php artisan central:create-admin --name="Your Name" --email="your.email@example.com" --password="your_secure_password"
```

## Accessing the Central Admin Dashboard

After creating an admin user, you can access the central admin dashboard at:

http://ess-laravel-12.localhost/central-admin

Log in with the email and password you provided during the admin user creation.

## Troubleshooting

If you encounter any issues:

1. Make sure your database connection is properly configured in `.env`
2. Ensure that the `central` connection is properly set up in `config/database.php`
3. Check that you can connect to your PostgreSQL database
4. Verify that the `users` table exists in your central database

If you get a "Class not found" error, you may need to run `composer dump-autoload` to refresh the class autoloader.
