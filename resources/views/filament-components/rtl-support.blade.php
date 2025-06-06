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
                
                /* Dashboard specific RTL styles */
                [dir="rtl"] .fi-dashboard-widgets {
                    direction: rtl;
                }
                
                [dir="rtl"] .fi-wi-stats-overview-stat-description-icon {
                    margin-left: 0.25rem;
                    margin-right: 0;
                }
                
                [dir="rtl"] .dashboard-quick-actions-grid {
                    direction: rtl;
                }
                
                [dir="rtl"] .dashboard-action-card {
                    text-align: right;
                }
                
                [dir="rtl"] .dashboard-notification-item {
                    border-left: none;
                    border-right: 4px solid rgb(59 130 246);
                }
                
                [dir="rtl"] .dashboard-notification-item.warning {
                    border-right-color: rgb(245 158 11);
                }
                
                [dir="rtl"] .dashboard-notification-item.danger {
                    border-right-color: rgb(239 68 68);
                }
                
                [dir="rtl"] .dashboard-notification-item.success {
                    border-right-color: rgb(34 197 94);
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
    
    /* Load dashboard CSS for RTL */
    .fi-dashboard-widgets {
        direction: rtl;
    }
</style>
@endif

{{-- Load dashboard CSS only if manifest exists --}}
@if(file_exists(public_path('build/manifest.json')))
    @vite('resources/css/filament-dashboard.css')
@else
    {{-- Fallback inline styles when Vite assets not built --}}
    <style>
        /* Mobile-first responsive design */
        @media (max-width: 640px) {
            .fi-dashboard {
                padding: 0.5rem;
            }
            
            .fi-widget {
                margin-bottom: 1rem;
            }
            
            .fi-btn, .fi-icon-btn {
                min-height: 44px;
                min-width: 44px;
            }
        }
        
        /* Dashboard widgets spacing */
        .fi-dashboard-widgets {
            gap: 1.5rem;
        }
        
        /* RTL Support */
        [dir="rtl"] .fi-dashboard-widgets {
            direction: rtl;
        }
        
        [dir="rtl"] .fi-wi-stats-overview-stat-description-icon {
            margin-left: 0.25rem;
            margin-right: 0;
        }
    </style>
@endif
