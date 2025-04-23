# Filament Translation System Guide

This guide explains how the translation system works for Filament pages in this application.

## Translation Files

Translations are stored in language-specific directories under the `lang` folder:

- English translations: `lang/en/filament/education.php`
- Arabic translations: `lang/ar/filament/education.php`

## How to Add New Translation Keys

1. Add the new key to both language files (English and Arabic)
2. Use the translation key in your Filament resources using the `__()` helper:

```php
->label(__('filament/education.your_key'))
```

## Language Switching

A language switcher has been implemented in the Filament panel. It appears in the header next to the search bar.

To change the language:
1. Click on the language button in the header (English or عربي)
2. The page will reload with the selected language

## Localization Patterns for Filament Resources

Here are the standard patterns used for each Filament resource:

1. **Resource Labels**:
   ```php
   public static function getModelLabel(): string
   {
       return __('filament/education.model_key');
   }

   public static function getPluralModelLabel(): string
   {
       return __('filament/education.models_key');
   }

   public static function getNavigationLabel(): string
   {
       return __('filament/education.models_key');
   }

   public static function getNavigationGroup(): string
   {
       return __('filament/education.navigation_group');
   }
   ```

2. **Form and Table Labels**:
   ```php
   Forms\Components\TextInput::make('field')
       ->label(__('filament/education.field_name'))
   ```

   ```php
   Tables\Columns\TextColumn::make('field')
       ->label(__('filament/education.field_name'))
   ```

3. **Action Labels**:
   ```php
   Actions\CreateAction::make()
       ->label(__('filament/education.create'))
   ```

4. **Page Titles**:
   ```php
   public function getTitle(): string
   {
       return __('filament/education.page_title');
   }
   ```
   
   > **Important**: Always use `public` visibility for the `getTitle()` method, as it must match the parent class's visibility.

## Adding New Languages

To add support for a new language:

1. Add the language code to the `config/app.php` file under the `locales` array:

```php
'locales' => [
    'en' => 'English',
    'ar' => 'عربي',
    'fr' => 'Français', // Add new language here
],
```

2. Create a new language directory in the `lang` folder:
   - `lang/fr/filament/education.php`

3. Copy the translation file structure from another language and translate the values

4. If the language is right-to-left (RTL), update the `FilamentTranslationServiceProvider` to handle RTL styling appropriately by adding the language code to the RTL check:

```php
protected function getRtlStyles(): string
{
    if (in_array(App::getLocale(), ['ar', 'fa', 'he', 'ur'])) {
        return <<<'HTML'
        <style>
            /* RTL styling */
            ...
        </style>
        HTML;
    }
    
    return '';
}
```

## RTL Support

For right-to-left languages like Arabic, RTL support is automatically applied by the `FilamentTranslationServiceProvider`.

## Testing Translations

To ensure your translations work properly:

1. Switch to the target language using the language switcher
2. Verify that all the pages and components display correctly in the selected language
3. Check for any untranslated text or formatting issues
4. Ensure RTL layout is properly applied for RTL languages

## Best Practices

1. Use consistent naming conventions for translation keys
2. Group related keys together in the translation file
3. Ensure all used keys are present in all language files
4. Add new keys to both files when creating new features
5. Test translations in the application before deployment

## Translating Resources

For each Filament resource, implement these methods to support translations:

```php
public static function getModelLabel(): string
{
    return __('filament/education.your_model_singular');
}

public static function getPluralModelLabel(): string
{
    return __('filament/education.your_model_plural');
}

public static function getNavigationLabel(): string
{
    return __('filament/education.your_navigation_label');
}

public static function getNavigationGroup(): string
{
    return __('filament/education.navigation_group');
}
```

## Translating Form Elements

For form fields, tables, actions, etc., add the `label()` method with the translation key:

```php
Forms\Components\TextInput::make('name')
    ->label(__('filament/education.name'))
```

## Translating Page Titles

For page titles, override the `getTitle()` method:

```php
protected function getTitle(): string
{
    return __('filament/education.your_page_title');
}
```
