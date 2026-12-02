@props(['quiz'])

<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 flex flex-col justify-between h-full">
    <div>
        <div class="flex items-start justify-between gap-2 mb-2">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                {{ $quiz->title }}
            </h3>
            @if ($quiz->is_published ?? true)
                <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">
                    Aktif
                </span>
            @endif
        </div>

        @if (!empty($quiz->description))
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4 line-clamp-2">
                {{ $quiz->description }}
            </p>
        @endif

        <div class="flex flex-wrap gap-3 text-xs text-gray-500 dark:text-gray-400 mb-4">
            @if (!empty($quiz->duration_minutes))
                <span><i class="far fa-clock mr-1"></i> {{ $quiz->duration_minutes }} menit</span>
            @endif
            @if (!empty($quiz->max_attempts))
                <span><i class="fas fa-redo mr-1"></i> Maks. {{ $quiz->max_attempts }}x</span>
            @endif
        </div>
    </div>

    <div class="pt-3 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('participant.quiz.show', $quiz->id) }}"
           class="inline-flex items-center justify-center w-full px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors">
            <i class="fas fa-play-circle mr-2"></i> Buka Quiz
        </a>
    </div>
</div>
