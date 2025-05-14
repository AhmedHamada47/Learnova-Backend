# Arabic PDF Setup Guide

This guide explains how to properly set up Arabic font support for PDF generation using DomPDF in Laravel.

## Quick Setup

1. **Run the font installer command:**
   ```bash
   php artisan pdf:install-fonts
   ```

2. **Clear caches:**
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

## Manual Setup (if needed)

If you still experience issues with Arabic text rendering, follow these steps:

1. **Download Arabic fonts:**
   - Download a proper Arabic font like "Traditional Arabic" or "Amiri"
   - Or use system fonts that support Arabic

2. **Install the font:**
   ```bash
   # From your project root
   cd storage/fonts
   
   # Copy your font file here (example: amiri.ttf)
   cp /path/to/your/font/amiri.ttf ./
   
   # Run DomPDF font installer
   php vendor/dompdf/dompdf/lib/fonts/load_font.php "Amiri" amiri.ttf
   ```

3. **Update your PDF template:**
   In `resources/views/tenant/pdfs/offline-exam-model.blade.php`, change the font-family:
   ```css
   body {
       font-family: 'Amiri', 'DejaVu Sans', sans-serif;
   }
   ```

## Troubleshooting

### Issue: Arabic text appears as separate characters

**Solution:** Make sure you're using:
1. `dir="rtl"` in your HTML tag
2. `text-align: right` in your CSS
3. A font that supports Arabic script

### Issue: PDF shows squares or question marks

**Solution:** The font doesn't support Arabic characters. Use DejaVu Sans or install a proper Arabic font.

### Issue: Text direction is wrong

**Solution:** Ensure all containers have:
```css
direction: rtl;
text-align: right;
```

## Testing

After setup, test the PDF generation:

1. Go to Offline Exams in your application
2. Click the action menu for any exam
3. Select "Download PDF"
4. Verify Arabic text renders correctly

## Additional Resources

- [DomPDF Documentation](https://github.com/dompdf/dompdf)
- [Laravel-DomPDF Package](https://github.com/barryvdh/laravel-dompdf)
