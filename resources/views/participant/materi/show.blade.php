@extends('participant.layouts.app')

@section('title', $resource->title)

@section('content')
<div class="min-h-screen py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mb-6">
            <a href="{{ route('participant.materi.index') }}"
               class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-primary-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Perpustakaan
            </a>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">

            <div class="p-6 md:p-8 border-b border-gray-100 dark:border-gray-700">
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 text-xs text-gray-500 mb-2">
                            <span>{{ $resource->kelas->program->title ?? 'Program' }}</span>
                            <i class="fas fa-chevron-right text-[10px]"></i>
                            <span>{{ $resource->kelas->title ?? 'Kelas' }}</span>
                        </div>

                        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white leading-tight">
                            {{ $resource->title }}
                        </h1>
                    </div>

                    <div>
                        {{-- Logika status akses (opsional) --}}
                        <span class="inline-flex items-center px-3 py-1 bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 rounded-full text-xs font-bold border border-blue-100 dark:border-blue-800">
                            <i class="fas fa-book-open mr-1.5"></i> Materi
                        </span>
                    </div>
                </div>

                @if($resource->description)
                    <div class="text-gray-600 dark:text-gray-300 text-sm leading-relaxed max-w-3xl prose dark:prose-invert">
                        {!! nl2br(e($resource->description)) !!}
                    </div>
                @endif
            </div>

            <div class="p-6 md:p-8 bg-gray-50/50 dark:bg-gray-900/30 min-h-[300px] flex flex-col items-center justify-center space-y-8">

                {{-- 1. JIKA ADA FILE --}}
                @if($resource->file_path)
                    <div class="w-full text-center space-y-6">
                        
                        {{-- Cek Ekstensi untuk Preview (Hanya PDF/Gambar yang bisa di-iframe aman) --}}
                        @php
                            $extension = pathinfo($resource->file_path, PATHINFO_EXTENSION);
                            $isPreviewable = in_array(strtolower($extension), ['pdf', 'jpg', 'jpeg', 'png']);
                        @endphp

                        @if($isPreviewable)
                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-1 shadow-sm mx-auto max-w-4xl">
                                <iframe src="{{ asset('storage/' . $resource->file_path) }}"
                                        class="w-full h-[500px] md:h-[700px] rounded-lg bg-gray-100"
                                        frameborder="0">
                                </iframe>
                            </div>
                        @else
                            {{-- Jika file tidak bisa dipreview (Docx, Zip, dll), tampilkan ikon besar --}}
                            <div class="py-10">
                                <i class="fas fa-file-alt text-6xl text-gray-300 dark:text-gray-600"></i>
                                <p class="mt-2 text-gray-500">Pratinjau tidak tersedia untuk format .{{ $extension }}</p>
                            </div>
                        @endif

                        <div>
                            <a href="{{ asset('storage/' . $resource->file_path) }}" download
                               class="inline-flex items-center justify-center px-8 py-4 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl shadow-lg shadow-primary-500/30 transition-all transform hover:-translate-y-1">
                                <i class="fas fa-download mr-2"></i> Download File Materi
                            </a>
                            <p class="text-xs text-gray-400 mt-2">
                                Klik tombol di atas untuk mengunduh file.
                            </p>
                        </div>
                    </div>
                @endif

                {{-- 2. JIKA ADA LINK URL (Perbaikan variabel: external_link -> link_url) --}}
                @if($resource->link_url)
                    <div class="w-full max-w-2xl bg-white dark:bg-gray-800 rounded-xl border border-blue-100 dark:border-blue-900/30 p-8 text-center shadow-sm">
                        <div class="w-16 h-16 mx-auto bg-blue-50 dark:bg-blue-900/20 rounded-full flex items-center justify-center mb-4 text-blue-600 dark:text-blue-400">
                            <i class="fas fa-link text-2xl"></i>
                        </div>
                        
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Tautan Eksternal</h3>
                        <p class="text-gray-500 dark:text-gray-400 text-sm mb-6">
                            Materi ini berupa tautan ke sumber luar (Video, Artikel, atau Dokumen Online).
                        </p>

                        <a href="{{ $resource->link_url }}" target="_blank"
                           class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition-colors w-full sm:w-auto justify-center">
                            Buka Tautan <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                        </a>
                        
                        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                             <p class="text-xs text-gray-400 break-all truncate">
                                {{ $resource->link_url }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- 3. JIKA TIDAK ADA FILE DAN TIDAK ADA LINK (Error Handling) --}}
                @if(!$resource->file_path && !$resource->link_url)
                    <div class="text-center py-10">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                            <i class="fas fa-exclamation-circle text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Tidak ada konten</h3>
                        <p class="text-gray-500 dark:text-gray-400">Materi ini hanya berisi deskripsi teks.</p>
                    </div>
                @endif

            </div>

            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-400 flex justify-between items-center">
                <span>Diperbarui {{ $resource->updated_at->diffForHumans() }}</span>
                <span>ID Resource: #{{ $resource->id }}</span>
            </div>

        </div>
    </div>
</div>
@endsection