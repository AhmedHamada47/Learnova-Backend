<?php

// Script to create a central admin user for ESS-Laravel-12
// Place this file in your project root and run it with "php create-admin.php"

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Hash;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Create the admin user
try {
    // Get the User model with central connection
    $userModel = app(\App\Models\Central\User::class);
    
    // Define admin details (customize these as needed)
    $admin = [
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => Hash::make('admin123'), // You should change this password
        'role' => 'admin',
        'email_verified_at' => now(),
    ];
    
    // Check if the user already exists
    $existingUser = $userModel->where('email', $admin['email'])->first();
    
    if ($existingUser) {
        // Update the existing user to ensure they have admin role
        $existingUser->role = 'admin';
        $existingUser->save();
        echo "Admin user already exists. Updated role to 'admin'.\n";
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
    echo "Password: admin123 (change this after login)\n";
    echo "-----------------------------------------\n";
    
} catch (\Exception $e) {
    echo "Error creating admin user: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
