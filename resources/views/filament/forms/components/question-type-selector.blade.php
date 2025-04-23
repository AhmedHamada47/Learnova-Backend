<div class="flex flex-col space-y-6 md:space-y-0 md:flex-row md:space-x-6">
    <div class="w-full md:w-1/3">
        <div class="p-6 rounded-lg border border-gray-200 hover:border-primary-500 hover:bg-gray-50 cursor-pointer transition-all"
             x-on:click="$dispatch('input', 'keywords_essay'); $wire.set('data.type', 'keywords_essay');">
            <div class="flex flex-col items-center text-center space-y-4">
                <div class="w-16 h-16 flex items-center justify-center rounded-full bg-primary-50 text-primary-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-medium">Essay Question</h3>
                    <p class="text-gray-500 text-sm mt-1">Requires a long text answer.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="w-full md:w-1/3">
        <div class="p-6 rounded-lg border border-gray-200 hover:border-primary-500 hover:bg-gray-50 cursor-pointer transition-all"
             x-on:click="$dispatch('input', 'true_false'); $wire.set('data.type', 'true_false');">
            <div class="flex flex-col items-center text-center space-y-4">
                <div class="w-16 h-16 flex items-center justify-center rounded-full bg-primary-50 text-primary-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-medium">True/False Question</h3>
                    <p class="text-gray-500 text-sm mt-1">Determines whether the statement is true.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="w-full md:w-1/3">
        <div class="p-6 rounded-lg border border-gray-200 hover:border-primary-500 hover:bg-gray-50 cursor-pointer transition-all"
             x-on:click="$dispatch('input', 'multiple_choice'); $wire.set('data.type', 'multiple_choice');">
            <div class="flex flex-col items-center text-center space-y-4">
                <div class="w-16 h-16 flex items-center justify-center rounded-full bg-primary-50 text-primary-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-medium">Multiple Choice Question</h3>
                    <p class="text-gray-500 text-sm mt-1">Requires selecting the correct answer from options.</p>
                </div>
            </div>
        </div>
    </div>
</div>
