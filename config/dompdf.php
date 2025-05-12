<?php

return [
    'show_warnings' => false,   // Throw an Exception on warnings from dompdf
    
    'public_path' => null,  // Override the public path if needed
    
    /*
     * Dejavu Sans font is missing glyphs for Hebrew and Arabic languages.
     * If you need full utf-8 utf-16 support you should install the font files.
     *
     * List of installed fonts:
     * '/storage/fonts/dejavu-sans-bold_normal_***.php',
     * '/storage/fonts/dejavu-sans-bold-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans-condensed_normal_***.php',
     * '/storage/fonts/dejavu-sans-condensed-bold_normal_***.php',
     * '/storage/fonts/dejavu-sans-condensed-bold-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans-condensed-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans-extralight_normal_***.php',
     * '/storage/fonts/dejavu-sans-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans-mono_normal_***.php',
     * '/storage/fonts/dejavu-sans-mono-bold_normal_***.php',
     * '/storage/fonts/dejavu-sans-mono-bold-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans-mono-italic_italic_***.php',
     * '/storage/fonts/dejavu-sans_normal_***.php',
     * '/storage/fonts/dejavu-serif_normal_***.php',
     * '/storage/fonts/dejavu-serif-bold_normal_***.php',
     * '/storage/fonts/dejavu-serif-bold-italic_italic_***.php',
     * '/storage/fonts/dejavu-serif-condensed_normal_***.php',
     * '/storage/fonts/dejavu-serif-condensed-bold_normal_***.php',
     * '/storage/fonts/dejavu-serif-condensed-bold-italic_italic_***.php',
     * '/storage/fonts/dejavu-serif-condensed-italic_italic_***.php',
     * '/storage/fonts/dejavu-serif-italic_italic_***.php',
     */

    'font_path' => storage_path('fonts/'),

    // Set the default font for the PDF
    'default_font' => 'dejavu sans',

    'options' => [
        /**
         * The location of the DOMPDF font directory
         *
         * The location of the directory where DOMPDF will store fonts and font metrics
         * Note: This directory must exist and be writable by the webserver process.
         * *Please note the trailing slash.*
         *
         * Notes regarding fonts:
         * Additional .afm font metrics can be added by executing load_font.php from command line.
         *
         * Only the original "Base 14 fonts" are present on all pdf viewers. Additional fonts must
         * be embedded in the pdf file or the PDF may not display correctly. This can significantly
         * increase file size unless font subsetting is enabled. Adding a font to the array
         * $fontLookup (below) does *not* make it available for use in the PDF.
         *
         * To add a new font please follow the steps below:
         *
         * 1. Download the .ttf or .otf font
         * 2. Place the font file in the storage/fonts directory
         * 3. From the command line, run:
         *    php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
         *    
         *    or manually run the load_font.php script:
         *    
         *    require 'vendor/autoload.php';
         *    $fontMetrics = new \Dompdf\FontMetrics(new \Dompdf\Canvas(), new \Dompdf\Options());
         *    $fontMetrics->registerFont(['family' => 'My Font', 'style' => 'normal', 'weight' => 'normal'], '/path/to/font.ttf');
         */
        'font_dir' => storage_path('fonts/'),

        /**
         * The location of the DOMPDF font cache directory
         *
         * This directory contains the cached font metrics for the fonts used by DOMPDF.
         * This directory can be the same as DOMPDF_FONT_DIR
         *
         * Note: This directory must exist and be writable by the webserver process.
         */
        'font_cache' => storage_path('fonts/'),

        /**
         * The location of a temporary directory.
         *
         * The directory specified must be writeable by the webserver process.
         * The temporary directory is required to download remote images and when
         * using the PFDLib back end.
         */
        'temp_dir' => sys_get_temp_dir(),

        /**
         * dompdf's "chroot"
         * Defaults to realpath(__DIR__). Prevents dompdf from accessing system files or other
         * files on the webserver.  All image and resource paths must be relative to this directory.
         * @see DOMPDF_CHROOT
         */
        'chroot' => realpath(base_path()),

        /**
         * html target media view which should be rendered into pdf.
         * List of types and parsing rules for future extensions:
         * http://www.w3.org/TR/REC-html40/types.html
         *   screen, tty, tv, projection, handheld, print, braille, aural, all
         * Note: aural is deprecated in CSS 2.1 because it is replaced by speech in CSS 3.
         * Note, even though the generated pdf file is intended for print output,
         * the desired content might be different (e.g. screen or projection view of html file).
         * Therefore allow specification of content here.
         */
        'default_media_type' => 'screen',

        /**
         * The default paper size.
         *
         * North America standard is "letter"; other countries generally "a4"
         * @see \Dompdf\Adapter\CPDF::PAPER_SIZES for valid sizes
         */
        'default_paper_size' => 'a4',

        /**
         * The default paper orientation.
         *
         * The orientation of the page (portrait or landscape).
         *
         * @var string
         */
        'default_paper_orientation' => 'portrait',

        /**
         * The default font family
         *
         * Used if no suitable fonts can be found. This must exist in the font folder.
         * @var string
         */
        'default_font' => 'dejavu sans',

        /**
         * Image DPI setting
         *
         * This setting determines the default DPI setting for images. The
         * DPI may be overridden for inline images by explicitly setting the
         * image's width & height style attributes (i.e. if the image's native
         * width is 600 pixels and you specify the image's width as 72 points,
         * the image will have a DPI of 600 in the rendered PDF.  The DPI of
         * background images can not be overridden and is controlled entirely
         * via this parameter.
         *
         * For the purposes of DOMPDF, pixels per inch (PPI) = dots per inch (DPI).
         * If a size in html is given as px (or without unit as image size),
         * this tells the corresponding size in pt at 72 DPI.
         * This adjusts the relative sizes to be similar to the rendering of the
         * html page in a reference browser.
         *
         * In pdf, always 1 pt = 1/72 inch
         *
         * @var int
         */
        'dpi' => 96,

        /**
         * Enable inline PHP
         *
         * If this setting is set to true then DOMPDF will automatically evaluate
         * inline PHP contained within <script type="text/php"> ... </script> tags.
         *
         * Enabling this for documents you do not trust (e.g. arbitrary remote html
         * pages) is a security risk.  Set this option to false if you wish to process
         * untrusted documents.
         *
         * This setting may increase the time it takes to process a document.
         *
         * @var bool
         */
        'enable_php' => true,

        /**
         * Enable inline Javascript
         *
         * If this setting is set to true then DOMPDF will automatically evaluate
         * inline JavaScript contained within <script type="text/javascript"> ... </script> tags.
         *
         * @var bool
         */
        'enable_javascript' => false,

        /**
         * Enable remote file access
         *
         * If this setting is set to true, DOMPDF will access remote sites for
         * images and CSS files as required.
         *
         * @var bool
         */
        'enable_remote' => true,

        /**
         * Use the more-than-experimental HTML5 Lib parser
         *
         * This is an experimental parser based on the HTML5 parsing algorithm.
         *
         * @var bool
         */
        'enable_html5parser' => true,

        /**
         * Whether to enable font subsetting or not.
         */
        'enable_font_subsetting' => true,

        /**
         * Set the default PDF renderer
         *
         * CPDF - uses the bundled R&OS CPDF class. Fonts must be loaded in /storage/fonts/
         * PDFLib - uses a commercial library, PDFLib. PDFLib is preferred for
         *          performance (works with pdf version 1.6)
         * GD - output images rather than PDFs. Note that enable_html5_parser should
         *      be false when using GD.
         */
        'pdf_backend' => 'CPDF',

        /**
         * Scale factor for adjusting PDF size
         */
        'pdf_dpi' => 96,

        /**
         * Enable the built-in Debug Bar
         *
         * @var bool
         */
        'enable_debugbar' => false,

        /**
         * Allow anonymous functions
         *
         * If this setting is set to true then DOMPDF will allow
         * PHP streams to be passed in as CSS. PHP streams can be
         * used to apply conditional CSS rules, or to use custom
         * fonts.
         *
         * @var bool
         */
        'enable_css_float' => true,

        /**
         * Enable CSS float
         * 
         * Allows people to disabled CSS float support
         * @var bool
         */
        'enable_css_float' => true,

        /**
         * Use the HTML5 Parser by default
         * 
         * @deprecated This option is deprecated and will be removed in a future version.
         * @var bool
         */
        'isHtml5ParserEnabled' => true,
        
        /**
         * Allow remote assets
         * 
         * @deprecated Use `enable_remote`
         * @var bool
         */
        'isRemoteEnabled' => true,

        /**
         * Admin Username
         *
         * Optionally set an admin username and password. This
         * allows control of the debugging features of dompdf
         * via the browser.
         *
         * @var string
         */
        'admin_username' => false,

        /**
         * Admin Password
         *
         * @var string
         */
        'admin_password' => false,

        /**
         * Limit the number of frames allowed to be rendered in a document.
         *
         * This is to prevent infinite loops in the layout engine. This should
         * be more than enough for any sane document. Set to 0 to remove the limit.
         *
         * @var int
         */
        'max_execution_time' => 300,

        /**
         * Limit the memory allocation of the DOMPDF process.
         *
         * @var string
         */
        'memory_limit' => '128M',

        /**
         * Limit the number of frames allowed to be rendered in a document.
         *
         * This is to prevent infinite loops in the layout engine. This should
         * be more than enough for any sane document. Set to 0 to remove the limit.
         *
         * @var int
         */
        'frame_tree_logging' => false,

        /**
         * Use the debug CSS parser or not. If you need to debug CSS parsing,
         * turn this on. It makes it a bit slower.
         *
         * @var bool
         */
        'debugCss' => false,

        /**
         * If you need to debug the font manager code, turn this on. It makes
         * PDF generation a bit slower.
         *
         * @var bool
         */
        'debugFontMetrics' => false,

        /**
         * If you need to debug the font loader code, turn this on. It makes
         * PDF generation a bit slower.
         *
         * @var bool
         */
        'debugLayout' => false,

        /**
         * If you need to debug the PDF renderer, turn this on. It makes
         * PDF generation a bit slower.
         *
         * @var bool
         */
        'debugPng' => false,

        /**
         * Do not show errors or exceptions when debugging is not turned on.
         *
         * @var bool
         */
        'showWarnings' => false,

        /**
         * Do not show errors or exceptions, or throw exceptions when debugging is not turned on.
         *
         * @var bool
         */
        'convertEntities' => true,

        /**
         * Controls the security restrictions imposed on input data. Set to
         * false for complete document processing. Set to true or leave the default
         * for restricted document processing. Set to true to restrict processing
         * set to a whitelist of protocols. E.g. array('http://', 'https://')
         *
         * @var bool|array
         */
        'allowed_protocols' => ['http://', 'https://', 'file://'],

        /**
         * Log outputted text to the console. This is useful for debugging, but
         * can produce *a lot* of output.
         *
         * @var bool
         */
        'logOutputFile' => storage_path('logs/dompdf.html'),

        /**
         * Custom font directory for the DOMPDF library.
         *
         * Besides the bundled, you can also use the bundled google fonts in your PDF. 
         * Refer to \Dompdf\Options for more information on these options.
         *
         * @var string
         */
        'fontDir' => storage_path('fonts/'),

        /**
         * Custom font cache directory for the DOMPDF library.
         *
         * This enables caching of the font metrics. This can speed up PDF
         * generation significantly, especially when using custom fonts.
         *
         * @var string
         */
        'fontCache' => storage_path('fonts/'),

        /**
         * Sets the default view for rendering the PDFs. It's usefull when we want to render
         * our PDF for print (when it's intented to be printed).
         *
         * Available options are: 'download', 'stream', 'inline'
         * 
         * @var string
         */
        'defaultView' => 'download',

        /**
         * Defines the default paper size. North America standard is "letter"; other countries
         * generally "a4". See \Dompdf\Adapter\CPDF::PAPER_SIZES for valid sizes.
         *
         * @var string
         */
        'defaultPaperSize' => 'a4',

        /**
         * The default paper orientation.
         *
         * @var string
         */
        'defaultPaperOrientation' => 'portrait',

        /**
         * Force enable/disable Unicode support. When set to null,
         * the decision is left up to dompdf. Fonts must support
         * Unicode for this to work.
         *
         * @var bool
         */
        'isFontSubsettingEnabled' => true,
    ],
];
