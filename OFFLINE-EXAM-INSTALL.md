# Offline Exam System Installation Guide

This guide will help you set up the Offline Exam System with PDF generation and CSV import/export functionality.

## Steps to Complete Installation

1. **Install the DomPDF Package**
   ```bash
   composer require barryvdh/laravel-dompdf:^2.0
   ```

2. **Clear the Cache**
   ```bash
   php artisan optimize:clear
   ```

3. **Verify Service Provider Registration**
   The PDF Service Provider should be automatically registered. If you encounter any issues, make sure it's included in `bootstrap/providers.php`.

## Features Included

### Exam Model Management
- Auto-generate questions for exam models from static questions and random question groups
- Manage questions for each model
- Download printable PDF versions of exam models

### Student Grades Management
- Add individual student grades
- Import student grades from CSV files
- Export grades to CSV for further processing
- View statistics (average, highest, lowest marks)

## Usage Guide

### Auto-Generating Questions
1. Navigate to the Offline Exams section
2. Open an exam and access the Exam Models tab
3. Create a new model or select an existing one
4. Click the "Auto-Generate Questions" button
5. Confirm generation (note: this will replace any existing questions)

### PDF Generation
1. Navigate to the Offline Exams section
2. Open an exam and access the Exam Models tab
3. Click the "Download PDF" button for the desired model
4. The PDF will include all questions with appropriate formatting for printing

### Student Grades Management
1. Navigate to the Offline Exams section
2. Open an exam and click "Manage Student Answers"
3. Add individual student grades using the form
4. Use the "Import CSV" button to bulk import grades
5. Use the "Export Grades" button to download grades in CSV format

### CSV Format for Import
The CSV file for importing grades should have the following columns:
- `student_id`: The ID of the student
- `name`: The name of the student (for reference only)
- `email`: The email of the student (for reference only)
- `awarded_mark`: The mark awarded to the student

You can download a template by clicking the "Download CSV Template" button.

## Troubleshooting

If you encounter any issues with PDF generation:
1. Make sure the `barryvdh/laravel-dompdf` package is properly installed
2. Verify that the PDFServiceProvider is registered in the application
3. Check that the PDF templates directory exists at `resources/views/tenant/pdfs`

For issues with CSV import/export:
1. Ensure your CSV file has the required columns: student_id, awarded_mark
2. Make sure the file is properly formatted (CSV format)
3. Check that the student IDs in the CSV file exist in the database

## Additional Information

This module integrates with the existing Offline Exam system to provide:
- More efficient management of exam models and questions
- Better organization of student answers and grades
- Improved reporting capabilities with statistics and exports

For any further assistance, please contact the development team.
