<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class MigrateStudentEnrollments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:student-enrollments {--dry-run : Show what would be migrated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate student enrollments from teacher_courses to student_course_enrollments table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        $this->info('🚀 Starting Student Enrollment Migration');
        $this->info('=====================================');
        
        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }
        
        // Step 1: Create table if it doesn't exist
        $this->createTableIfNotExists($dryRun);
        
        // Step 2: Migrate data
        $this->migrateStudentData($dryRun);
        
        // Step 3: Verify results
        $this->verifyMigration();
        
        $this->info('✅ Migration completed successfully!');
        
        if (!$dryRun) {
            $this->info('');
            $this->info('📋 Next Steps:');
            $this->info('1. Test your examination API endpoints');
            $this->info('2. If everything works, run: php artisan clean:teacher-courses');
            $this->info('3. Update your application to use the new StudentCourseEnrollment model');
        }
    }
    
    private function createTableIfNotExists($dryRun = false)
    {
        $this->info('📊 Step 1: Checking student_course_enrollments table...');
        
        if (Schema::hasTable('student_course_enrollments')) {
            $this->info('✅ Table already exists, skipping creation');
            return;
        }
        
        if ($dryRun) {
            $this->info('🔍 Would create student_course_enrollments table');
            return;
        }
        
        $this->info('🔨 Creating student_course_enrollments table...');
        
        try {
            DB::statement("
                CREATE TABLE student_course_enrollments (
                    id BIGSERIAL PRIMARY KEY,
                    user_id BIGINT NOT NULL,
                    course_id BIGINT NOT NULL,
                    semester_id BIGINT NOT NULL,
                    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'dropped', 'completed', 'suspended')),
                    enrollment_date DATE NOT NULL,
                    completion_date DATE NULL,
                    notes TEXT NULL,
                    created_at TIMESTAMP NULL,
                    updated_at TIMESTAMP NULL,
                    CONSTRAINT fk_student_enrollments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    CONSTRAINT fk_student_enrollments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
                    CONSTRAINT fk_student_enrollments_semester FOREIGN KEY (semester_id) REFERENCES education_semesters(id) ON DELETE CASCADE,
                    CONSTRAINT unique_student_course_semester UNIQUE (user_id, course_id, semester_id)
                )
            ");
            
            // Create indexes
            DB::statement("CREATE INDEX idx_student_enrollments_user_semester ON student_course_enrollments(user_id, semester_id)");
            DB::statement("CREATE INDEX idx_student_enrollments_course_semester ON student_course_enrollments(course_id, semester_id)");
            DB::statement("CREATE INDEX idx_student_enrollments_user_course ON student_course_enrollments(user_id, course_id)");
            
            $this->info('✅ Table created successfully');
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to create table: ' . $e->getMessage());
            return false;
        }
    }
    
    private function migrateStudentData($dryRun = false)
    {
        $this->info('');
        $this->info('📋 Step 2: Migrating student enrollment data...');
        
        // Get student enrollments from teacher_courses
        $studentEnrollments = DB::table('teacher_courses as tc')
            ->join('users as u', 'tc.user_id', '=', 'u.id')
            ->where('u.role', 'user')
            ->select('tc.*')
            ->get();
            
        if ($studentEnrollments->isEmpty()) {
            $this->info('ℹ️  No student enrollments found in teacher_courses table');
            return;
        }
        
        $this->info("📊 Found {$studentEnrollments->count()} student enrollments to migrate");
        
        if ($dryRun) {
            $this->table(
                ['User ID', 'Course ID', 'Semester ID', 'Created At'],
                $studentEnrollments->take(5)->map(function($enrollment) {
                    return [
                        $enrollment->user_id,
                        $enrollment->course_id,
                        $enrollment->semester_id,
                        $enrollment->created_at
                    ];
                })->toArray()
            );
            
            if ($studentEnrollments->count() > 5) {
                $this->info("... and " . ($studentEnrollments->count() - 5) . " more");
            }
            return;
        }
        
        $migrated = 0;
        $skipped = 0;
        $errors = 0;
        
        $progressBar = $this->output->createProgressBar($studentEnrollments->count());
        $progressBar->start();
        
        foreach ($studentEnrollments as $enrollment) {
            try {
                // Check if already exists
                $exists = DB::table('student_course_enrollments')
                    ->where('user_id', $enrollment->user_id)
                    ->where('course_id', $enrollment->course_id)
                    ->where('semester_id', $enrollment->semester_id)
                    ->exists();
                    
                if ($exists) {
                    $skipped++;
                } else {
                    DB::table('student_course_enrollments')->insert([
                        'user_id' => $enrollment->user_id,
                        'course_id' => $enrollment->course_id,
                        'semester_id' => $enrollment->semester_id,
                        'status' => 'active',
                        'enrollment_date' => $enrollment->created_at ? 
                            Carbon::parse($enrollment->created_at)->toDateString() : 
                            now()->toDateString(),
                        'created_at' => $enrollment->created_at ?? now(),
                        'updated_at' => $enrollment->updated_at ?? now(),
                    ]);
                    $migrated++;
                }
                
            } catch (\Exception $e) {
                $this->error("Error migrating User {$enrollment->user_id}, Course {$enrollment->course_id}: " . $e->getMessage());
                $errors++;
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->info('');
        
        // Summary
        $this->info('');
        $this->info('📊 Migration Summary:');
        $this->info("✅ Migrated: {$migrated}");
        $this->info("⏭️  Skipped (already exist): {$skipped}");
        $this->info("❌ Errors: {$errors}");
    }
    
    private function verifyMigration()
    {
        $this->info('');
        $this->info('🔍 Step 3: Verifying migration...');
        
        try {
            $newTableCount = DB::table('student_course_enrollments')->count();
            $this->info("✅ Found {$newTableCount} records in student_course_enrollments table");
            
            // Check a sample record
            $sample = DB::table('student_course_enrollments')
                ->join('users', 'student_course_enrollments.user_id', '=', 'users.id')
                ->join('courses', 'student_course_enrollments.course_id', '=', 'courses.id')
                ->select(
                    'users.name as student_name',
                    'courses.name as course_name',
                    'student_course_enrollments.status',
                    'student_course_enrollments.enrollment_date'
                )
                ->first();
                
            if ($sample) {
                $this->info("📝 Sample record: {$sample->student_name} enrolled in {$sample->course_name} ({$sample->status})");
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Verification failed: ' . $e->getMessage());
        }
    }
}
