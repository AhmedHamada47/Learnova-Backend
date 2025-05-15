<?php

namespace App\Console\Commands;

use App\Models\Central\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateCentralAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'central:create-admin {--name= : The name of the admin user} 
                                               {--email= : The email of the admin user} 
                                               {--password= : The password for the admin user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new central admin user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating Central Admin User');
        $this->line('----------------------------');

        // Get or prompt for the admin name
        $name = $this->option('name');
        if (!$name) {
            $name = $this->ask('Enter admin name');
        }

        // Get or prompt for the admin email
        $email = $this->option('email');
        if (!$email) {
            $email = $this->ask('Enter admin email');
            
            // Validate email format
            while (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('Invalid email format');
                $email = $this->ask('Enter admin email');
            }
        }

        // Get or prompt for the admin password
        $password = $this->option('password');
        if (!$password) {
            $password = $this->secret('Enter admin password (min 8 characters)');
            
            // Validate password length
            while (strlen($password) < 8) {
                $this->error('Password must be at least 8 characters long');
                $password = $this->secret('Enter admin password (min 8 characters)');
            }

            // Confirm password
            $confirmPassword = $this->secret('Confirm admin password');
            if ($password !== $confirmPassword) {
                $this->error('Passwords do not match');
                return 1;
            }
        }

        try {
            // Check if the user already exists
            $existingUser = User::where('email', $email)->first();
            
            if ($existingUser) {
                if ($this->confirm("A user with email '$email' already exists. Do you want to update it to admin role?", true)) {
                    $existingUser->role = 'admin';
                    $existingUser->name = $name;
                    $existingUser->password = Hash::make($password);
                    $existingUser->save();
                    $this->info('Admin user updated successfully');
                } else {
                    $this->info('Operation cancelled. No changes were made.');
                    return 0;
                }
            } else {
                // Create new admin user
                User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => 'admin',
                    'email_verified_at' => now(),
                ]);
                $this->info('Admin user created successfully');
            }
            
            // Display login info
            $this->newLine();
            $this->line('----------------------------------------');
            $this->line('Central Admin Dashboard Login Details:');
            $this->line('----------------------------------------');
            $this->line("URL: http://ess-laravel-12.localhost/central-admin");
            $this->line("Email: $email");
            $this->line("Password: (your chosen password)");
            $this->line('----------------------------------------');
            
            return 0;
        } catch (\Exception $e) {
            $this->error("Error creating admin user: " . $e->getMessage());
            $this->newLine();
            $this->line($e->getTraceAsString());
            return 1;
        }
    }
}
