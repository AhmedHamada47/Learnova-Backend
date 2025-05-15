<?php

// Script to create a customizable central admin user for ESS-Laravel-12
// Place this file in your project root and run it with "php create-custom-admin.php"

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Hash;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get input from user
echo "Create a new central admin user\n";
echo "-------------------------------\n\n";

// Get name with validation
do {
    echo "Enter admin name: ";
    $name = trim(fgets(STDIN));
} while (empty($name));

// Get email with validation
do {
    echo "Enter admin email: ";
    $email = trim(fgets(STDIN));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format. Please try again.\n";
        $email = '';
    }
} while (empty($email));

// Get password with validation
do {
    echo "Enter admin password (min 8 characters): ";
    $password = trim(fgets(STDIN));
    if (strlen($password) < 8) {
        echo "Password must be at least 8 characters long. Please try again.\n";
        $password = '';
    }
} while (empty($password) || strlen($password) < 8);

// Create the admin user
try {
    // Get the User model with central connection
    $userModel = app(\App\Models\Central\User::class);
    
    // Define admin details
    $admin = [
        'name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'admin',
        'email_verified_at' => now(),
    ];
    
    // Check if the user already exists
    $existingUser = $userModel->where('email', $admin['email'])->first();
    
    if ($existingUser) {
        // Ask if user wants to update
        echo "A user with this email already exists. Do you want to update it to admin role? (y/n): ";
        $update = strtolower(trim(fgets(STDIN)));
        
        if ($update === 'y' || $update === 'yes') {
            $existingUser->role = 'admin';
            $existingUser->name = $admin['name'];
            $existingUser->password = $admin['password'];
            $existingUser->save();
            echo "Admin user updated successfully.\n";
        } else {
            echo "Operation cancelled. No changes were made.\n";
            exit;
        }
    } else {
        // Create new admin user
        $userModel->create($admin);
        echo "Admin user created successfully.\n";
    }
    
    // Output login information
    echo "\n-----------------------------------------\n";
    echo "Central Admin Dashboard Login Details:\n";
    echo "-----------------------------------------\n";
    echo "URL: http://ess-laravel-12.localhost/central-admin\n";
    echo "Email: {$admin['email']}\n";
    echo "Password: (your chosen password)\n";
    echo "-----------------------------------------\n";
    
} catch (\Exception $e) {
    echo "Error creating admin user: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
