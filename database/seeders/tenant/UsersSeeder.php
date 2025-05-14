<?php
//
//namespace Database\Seeders\Tenant;
//
//use App\Enums\UserType;
//use App\Models\Tenant\Users\User;
//use Carbon\Carbon;
//use Illuminate\Database\Seeder;
//use Illuminate\Support\Facades\Hash;
//use Illuminate\Support\Str;
//
//class UsersSeeder extends Seeder
//{
//    /**
//     * Run the database seeds.
//     */
//    public function run(): void
//    {
//        // Array of Arabic names for users
//        $arabicNames = [
//            // Moderator names (Typically more formal/professional names)
//            'moderators' => [
//                'د. محمد أحمد السيد',
//                'د. أحمد علي محمود',
//                'د. خالد عبد الرحمن العزيز',
//                'د. عمر فاروق الشريف',
//                'د. سمير محمود عبد الحميد',
//                'د. هاني مصطفى كمال',
//                'د. فاطمة محمد الزهراء',
//                'د. سارة أحمد العربي',
//                'د. منى عبد الله النور',
//                'د. ليلى سعيد المنصور',
//            ],
//            // Instructor names
//            'instructors' => [
//                'م. عبد الرحمن مصطفى',
//                'م. أيمن سعيد الجندي',
//                'م. محمود عادل حسني',
//                'م. كريم طارق فؤاد',
//                'م. باسم وائل نبيل',
//                'م. هشام نبيل فتحي',
//                'م. عمرو خالد سامي',
//                'م. سمية محمد شوقي',
//                'م. رانيا أشرف السيد',
//                'م. هدى محمد أنور',
//                'م. دينا حسام الدين',
//                'م. نورا محمد عصام',
//                'م. آية أحمد سمير',
//                'م. هبة علاء فتحي',
//                'م. إيمان فريد عاطف',
//            ],
//            // Student names
//            'students' => [
//                'أحمد محمد عبد الرحمن',
//                'محمد أحمد علي',
//                'عمر خالد السيد',
//                'يوسف طارق محمود',
//                'مصطفى أحمد فؤاد',
//                'زياد هشام محمد',
//                'علي أحمد سامي',
//                'خالد وليد هاني',
//                'عبد الله أيمن نبيل',
//                'أدهم سامح فؤاد',
//                'مريم أحمد السيد',
//                'فاطمة محمد علي',
//                'سارة خالد أحمد',
//                'نور طارق محمود',
//                'هدى محمد سعيد',
//                'ياسمين هشام أحمد',
//                'رنا أحمد عبد الله',
//                'منة الله خالد محمد',
//                'آلاء حسام الدين',
//                'جنة محمد عمرو',
//                'روان أحمد سامي',
//                'ملك عادل محمود',
//                'سلمى محمد حسام',
//                'لينا أحمد سمير',
//                'حبيبة طارق محمود',
//                'ليلى هاني أشرف',
//                'حنين محمد علي',
//                'زينة أحمد كريم',
//                'جنى محمد عبد الرحمن',
//                'تالا خالد حسام',
//            ],
//        ];
//
//        // Create moderators
//        foreach ($arabicNames['moderators'] as $index => $name) {
//            $email = 'moderator' . ($index + 1) . '@example.com';
//            User::create([
//                'name' => $name,
//                'email' => $email,
//                'email_verified_at' => now(),
//                'phone' => $this->generateRandomPhone(),
//                'password' => Hash::make('password'),
//                'type' => UserType::MODERATOR->value,
//                'remember_token' => Str::random(10),
//            ]);
//        }
//
//        // Create instructors
//        foreach ($arabicNames['instructors'] as $index => $name) {
//            $email = 'instructor' . ($index + 1) . '@example.com';
//            User::create([
//                'name' => $name,
//                'email' => $email,
//                'email_verified_at' => now(),
//                'phone' => $this->generateRandomPhone(),
//                'password' => Hash::make('password'),
//                'type' => UserType::INSTRUCTOR->value,
//                'remember_token' => Str::random(10),
//            ]);
//        }
//
//        // Create students
//        foreach ($arabicNames['students'] as $index => $name) {
//            $email = 'student' . ($index + 1) . '@example.com';
//            User::create([
//                'name' => $name,
//                'email' => $email,
//                'email_verified_at' => now(),
//                'phone' => $this->generateRandomPhone(),
//                'password' => Hash::make('password'),
//                'type' => UserType::STUDENT->value,
//                'remember_token' => Str::random(10),
//            ]);
//        }
//    }
//
//    /**
//     * Generate a random Egyptian phone number
//     */
//    private function generateRandomPhone(): string
//    {
//        $prefixes = ['010', '011', '012', '015'];
//        $prefix = $prefixes[array_rand($prefixes)];
//        $number = '';
//        for ($i = 0; $i < 8; $i++) {
//            $number .= rand(0, 9);
//        }
//        return $prefix . $number;
//    }
//}

namespace Database\Seeders\tenant;
use App\Enums\UserType;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Array of Arabic names for users
        $arabicNames = [
            // Moderator names (Typically more formal/professional names)
            'moderators' => [
                'د. محمد أحمد السيد',
                'د. أحمد علي محمود',
                'د. خالد عبد الرحمن العزيز',
                'د. عمر فاروق الشريف',
                'د. سمير محمود عبد الحميد',
                'د. هاني مصطفى كمال',
                'د. فاطمة محمد الزهراء',
                'د. سارة أحمد العربي',
                'د. منى عبد الله النور',
                'د. ليلى سعيد المنصور',
            ],
            // Instructor names
            'instructors' => [
                'م. عبد الرحمن مصطفى',
                'م. أيمن سعيد الجندي',
                'م. محمود عادل حسني',
                'م. كريم طارق فؤاد',
                'م. باسم وائل نبيل',
                'م. هشام نبيل فتحي',
                'م. عمرو خالد سامي',
                'م. سمية محمد شوقي',
                'م. رانيا أشرف السيد',
                'م. هدى محمد أنور',
                'م. دينا حسام الدين',
                'م. نورا محمد عصام',
                'م. آية أحمد سمير',
                'م. هبة علاء فتحي',
                'م. إيمان فريد عاطف',
            ],
            // Student names
            'students' => [
                'أحمد محمد عبد الرحمن',
                'محمد أحمد علي',
                'عمر خالد السيد',
                'يوسف طارق محمود',
                'مصطفى أحمد فؤاد',
                'زياد هشام محمد',
                'علي أحمد سامي',
                'خالد وليد هاني',
                'عبد الله أيمن نبيل',
                'أدهم سامح فؤاد',
                'مريم أحمد السيد',
                'فاطمة محمد علي',
                'سارة خالد أحمد',
                'نور طارق محمود',
                'هدى محمد سعيد',
                'ياسمين هشام أحمد',
                'رنا أحمد عبد الله',
                'منة الله خالد محمد',
                'آلاء حسام الدين',
                'جنة محمد عمرو',
                'روان أحمد سامي',
                'ملك عادل محمود',
                'سلمى محمد حسام',
                'لينا أحمد سمير',
                'حبيبة طارق محمود',
                'ليلى هاني أشرف',
                'حنين محمد علي',
                'زينة أحمد كريم',
                'جنى محمد عبد الرحمن',
                'تالا خالد حسام',
            ],
        ];

        // Create moderators
        foreach ($arabicNames['moderators'] as $index => $name) {
            $email = 'moderator' . ($index + 1) . '@example.com';

            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'email_verified_at' => now(),
                    'phone' => $this->generateRandomPhone(),
                    'password' => Hash::make('password'),
                    'type' => UserType::MODERATOR->value,
                    'remember_token' => Str::random(10),
                ]
            );
        }

        // Create instructors
        foreach ($arabicNames['instructors'] as $index => $name) {
            $email = 'instructor' . ($index + 1) . '@example.com';

            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'email_verified_at' => now(),
                    'phone' => $this->generateRandomPhone(),
                    'password' => Hash::make('password'),
                    'type' => UserType::INSTRUCTOR->value,
                    'remember_token' => Str::random(10),
                ]
            );
        }

        // Create students
        foreach ($arabicNames['students'] as $index => $name) {
            $email = 'student' . ($index + 1) . '@example.com';

            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'email_verified_at' => now(),
                    'phone' => $this->generateRandomPhone(),
                    'password' => Hash::make('password'),
                    'type' => UserType::STUDENT->value,
                    'remember_token' => Str::random(10),
                ]
            );
        }
    }

    /**
     * Generate a random Egyptian phone number
     */
    private function generateRandomPhone(): string
    {
        $prefixes = ['010', '011', '012', '015'];
        $prefix = $prefixes[array_rand($prefixes)];
        $number = '';
        for ($i = 0; $i < 8; $i++) {
            $number .= rand(0, 9);
        }
        return $prefix . $number;
    }
}
