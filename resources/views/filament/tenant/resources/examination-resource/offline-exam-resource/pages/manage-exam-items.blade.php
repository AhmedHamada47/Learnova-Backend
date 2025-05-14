<x-filament::page>
    {{ $this->form }}

    <script>
        document.addEventListener('livewire:initialized', () => {
            // Listen for delete-exam-item events
            Livewire.on('delete-exam-item', data => {
                // This is handled by the deleteExamItem method in the component
            });
        });
    </script>
</x-filament::page>
