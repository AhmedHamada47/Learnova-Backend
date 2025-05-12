<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class InstallPdfFonts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pdf:install-fonts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install fonts for PDF generation with Arabic support';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Setting up PDF fonts for Arabic support...');

        // Create fonts directory
        $fontsPath = storage_path('fonts');
        if (!file_exists($fontsPath)) {
            mkdir($fontsPath, 0777, true);
            $this->info('Created fonts directory at: ' . $fontsPath);
        }

        // Create font cache file
        $fontCachePath = $fontsPath . '/dompdf_font_family_cache.php';
        if (!file_exists($fontCachePath)) {
            $cacheContent = "<?php return array (
  'sans-serif' => array(
    'normal' => 'Helvetica',
    'bold' => 'Helvetica-Bold',
    'italic' => 'Helvetica-Oblique',
    'bold_italic' => 'Helvetica-BoldOblique',
  ),
  'dejavu sans' => array(
    'normal' => 'DejaVuSans',
    'bold' => 'DejaVuSans-Bold',
    'italic' => 'DejaVuSans-Oblique',
    'bold_italic' => 'DejaVuSans-BoldOblique',
  ),
  'helvetica' => array(
    'normal' => 'Helvetica',
    'bold' => 'Helvetica-Bold',
    'italic' => 'Helvetica-Oblique',
    'bold_italic' => 'Helvetica-BoldOblique',
  ),
);";
            file_put_contents($fontCachePath, $cacheContent);
            $this->info('Font cache file created.');
        }

        $this->info('Fonts configured successfully. You can now generate PDFs with Arabic support.');
        
        return Command::SUCCESS;
    }
}
