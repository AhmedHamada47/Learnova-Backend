# Language Switching Guide

This guide explains how to use the language switching feature in the ESS-Laravel-12 application.

## Available Languages

The application currently supports the following languages:
- English
- Arabic (عربي)

## How to Switch Languages

1. **Log in to the admin panel** - Navigate to the admin panel at `/admin` and log in with your credentials.

2. **Locate the language switcher** - The language switcher is located in the top navigation bar, next to the search field.

3. **Click on your desired language** - You'll see buttons for each available language. Click on the language you want to switch to.

4. **Wait for the page to reload** - The page will reload with all content displayed in your selected language.

## Language Persistence

- Your language preference is stored in your browser's session.
- The chosen language will persist across all pages during your current session.
- When you log in again later, the application will use the system's default language (set in the configuration), or your previously selected language if stored in a cookie.

## Features Supported in Multiple Languages

The following features have full multilingual support:

- **Navigation Menu** - All menu items and section titles
- **Form Labels** - All input field labels and instructions
- **Table Columns** - Column headers and data formatting
- **Action Buttons** - All buttons for creating, editing, viewing, and deleting records
- **Error Messages** - Validation errors and system notifications
- **Education Management** - All education-related modules:
  - Education Categories
  - Education Levels
  - Education Departments
  - Education Semesters
  - Courses
  - Teacher Assignments
  - Course Materials
  - Course Ideas

## Right-to-Left (RTL) Support

Arabic and other RTL languages are fully supported with proper RTL layout:

- Text alignment is automatically adjusted
- Form fields and buttons are properly aligned
- Tables and grids maintain correct RTL ordering
- Navigation and menus are correctly positioned

## Reporting Translation Issues

If you find any missing translations or text that isn't properly translated:

1. Note the page and specific text that needs translation
2. Take a screenshot if possible
3. Contact the system administrator or development team

## Adding New Content

When adding new custom content to the system, be aware that you'll need to add translations for all supported languages to ensure consistent user experience.
