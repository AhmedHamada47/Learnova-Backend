{{-- RTL Support Component for Arabic Language --}}
{{-- This component handles direction changes and loads RTL styles --}}

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const locale = '{{ app()->getLocale() }}';
        const body = document.body;
        const html = document.documentElement;
        
        // Set direction based on locale
        if (locale === 'ar') {
            body.setAttribute('dir', 'rtl');
            html.setAttribute('dir', 'rtl');
            body.classList.add('rtl');
            html.classList.add('rtl');
            
            // Add RTL specific styles
            const style = document.createElement('style');
            style.textContent = `
                /* RTL specific adjustments for Filament */
                [dir="rtl"] .fi-sidebar {
                    left: auto !important;
                    right: 0 !important;
                }
                
                [dir="rtl"] .fi-main {
                    margin-right: auto !important;
                    margin-left: 0 !important;
                }
                
                [dir="rtl"] .fi-navbar {
                    direction: rtl;
                }
                
                [dir="rtl"] .fi-sidebar-nav {
                    direction: rtl;
                    text-align: right;
                }
                
                [dir="rtl"] .fi-sidebar-nav-item-label {
                    text-align: right;
                }
                
                [dir="rtl"] .fi-breadcrumbs {
                    direction: rtl;
                }
                
                [dir="rtl"] .fi-form {
                    direction: rtl;
                }
                
                [dir="rtl"] .fi-input-wrapper input {
                    text-align: right;
                }
                
                [dir="rtl"] .fi-table {
                    direction: rtl;
                }
                
                [dir="rtl"] .fi-table th,
                [dir="rtl"] .fi-table td {
                    text-align: right;
                }
            `;
            document.head.appendChild(style);
        } else {
            body.setAttribute('dir', 'ltr');
            html.setAttribute('dir', 'ltr');
            body.classList.remove('rtl');
            html.classList.remove('rtl');
        }
    });
    
    // Handle Livewire navigation updates
    document.addEventListener('livewire:navigated', function() {
        const locale = '{{ app()->getLocale() }}';
        const body = document.body;
        const html = document.documentElement;
        
        if (locale === 'ar') {
            body.setAttribute('dir', 'rtl');
            html.setAttribute('dir', 'rtl');
            body.classList.add('rtl');
            html.classList.add('rtl');
        } else {
            body.setAttribute('dir', 'ltr');
            html.setAttribute('dir', 'ltr');
            body.classList.remove('rtl');
            html.classList.remove('rtl');
        }
    });
</script>

@if(app()->getLocale() === 'ar')
<style>
    /* Immediate RTL styles for Arabic */
    html, body {
        direction: rtl !important;
    }
</style>
@endif
