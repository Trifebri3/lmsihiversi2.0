@extends('adminprogram.layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Kelola Nomor Induk</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Cari peserta, lalu generate kode secara otomatis atau manual.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 mb-8 sticky top-4 z-20">
        <form action="{{ route('adminprogram.ni.index') }}" method="GET">
            <div class="flex flex-col md:flex-row gap-4 items-end">
                
                <div class="flex-1 w-full">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">
                        Cari Minat Program <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="text" name="search_minat" value="{{ request('search_minat') }}" required
                               class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-indigo-500 focus:border-indigo-500 text-lg" 
                               placeholder="Contoh: Web, Akuntansi, Desain...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-lg"></i>
                        </div>
                    </div>
                </div>
                
                <div class="w-full md:w-40">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Urutan</label>
                    <select name="sort" class="w-full py-3 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Terlama</option>
                    </select>
                </div>

                <button type="submit" class="w-full md:w-auto px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition shadow-lg shadow-indigo-500/30">
                    Tampilkan
                </button>
            </div>
        </form>
    </div>

    @if($isSearched)
        
        <div class="mb-12">
            <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                <span class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-sm"><i class="fas fa-user-plus"></i></span>
                Kandidat Siap Generate
            </h3>

            @if($candidates->isEmpty())
                <div class="bg-gray-50 dark:bg-gray-800 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-10 text-center">
                    <p class="text-gray-500 dark:text-gray-400 font-medium">Tidak ada kandidat baru ditemukan.</p>
                    <p class="text-sm text-gray-400 mt-1">
                        Peserta dengan minat "<strong>{{ request('search_minat') }}</strong>" mungkin belum melengkapi biodata atau sudah memiliki Nomor Induk.
                    </p>
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-300 text-xs uppercase tracking-wider font-semibold">
                                    <th class="px-6 py-4">Peserta</th>
                                    <th class="px-6 py-4">Minat Program</th>
                                    <th class="px-6 py-4 text-center">Data</th>
                                    <th class="px-6 py-4 w-1/3 text-right">Generate Nomor Induk</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach($candidates as $c)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center text-indigo-600 dark:text-indigo-300 font-bold mr-3 text-sm">
                                                {{ substr($c->name, 0, 2) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $c->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $c->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <span class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 px-3 py-1 rounded-full text-xs font-semibold">
                                            {{ $c->profile->minat_program }}
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Lengkap
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-right">
                                        <form action="{{ route('adminprogram.ni.store') }}" method="POST" class="flex items-center justify-end gap-2">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $c->id }}">
                                            
                                            <input type="text" name="custom_code" 
                                                   class="w-40 text-sm px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-indigo-500 focus:border-indigo-500"
                                                   placeholder="Manual (Opsional)">
                                            
                                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow transition flex items-center gap-2" title="Klik untuk Generate (Otomatis jika input kosong)">
                                                <i class="fas fa-plus"></i> Buat
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                        {{ $candidates->appends(request()->all())->links() }}
                    </div>
                </div>
            @endif
        </div>

        @if($existingNIs->isNotEmpty())
            <div class="opacity-80 hover:opacity-100 transition-opacity duration-300">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-6 h-6 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-400 flex items-center justify-center text-xs"><i class="fas fa-history"></i></span>
                    <h3 class="text-md font-bold text-gray-600 dark:text-gray-300">
                        Riwayat / Sudah Memiliki Nomor Induk
                    </h3>
                </div>

                <div class="bg-gray-100 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                        <thead class="bg-gray-200 dark:bg-gray-700/50 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Nomor Induk</th>
                                <th class="px-4 py-3 font-semibold">Nama Peserta</th>
                                <th class="px-4 py-3 font-semibold text-center">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Opsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($existingNIs as $ni)
                            <tr>
                                <td class="px-4 py-2 font-mono text-indigo-600 font-bold select-all">{{ $ni->nomor_induk }}</td>
                                <td class="px-4 py-2">{{ $ni->user->name }}</td>
                                <td class="px-4 py-2 text-center">
                                    @if($ni->program_id)
                                        <span class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded">Redeemed</span>
                                    @else
                                        <span class="text-[10px] bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded">Available</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-right">
                                    <form action="{{ route('adminprogram.ni.toggle', $ni->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs underline {{ $ni->is_active ? 'text-red-500' : 'text-green-500' }}">
                                            {{ $ni->is_active ? 'Matikan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    @else
        <div class="flex flex-col items-center justify-center py-24 text-center opacity-60">
            <i class="fas fa-search text-6xl text-gray-300 dark:text-gray-600 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-700 dark:text-gray-300 mb-2">Mulai Pencarian Peserta</h2>
            <p class="text-gray-500 dark:text-gray-400">Masukkan Minat Program di atas untuk melihat kandidat yang cocok.</p>
        </div>
    @endif

</div>
@endsection