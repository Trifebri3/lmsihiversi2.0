@extends('adminprogram.layouts.app')

@section('content')
<div class="container mx-auto p-6" x-data="{ activeTab: 'list' }">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Kelola Peserta Program</h1>

        <div class="flex space-x-2">
            <!-- Tombol Tab -->
            <button @click="activeTab = 'list'"
                :class="activeTab === 'list' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                class="px-4 py-2 rounded-lg font-semibold shadow transition">
                <i class="fas fa-users mr-2"></i> Daftar Peserta
            </button>
            <button @click="activeTab = 'ni'"
                :class="activeTab === 'ni' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                class="px-4 py-2 rounded-lg font-semibold shadow transition">
                <i class="fas fa-id-card mr-2"></i> Nomor Induk
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 p-4 bg-green-100 border-l-4 border-green-500 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- TAB 1: DAFTAR PESERTA (ENROLLED) -->
    <div x-show="activeTab === 'list'" x-transition>
        <div class="bg-white dark:bg-gray-800 shadow-lg rounded-xl overflow-hidden border border-gray-100 dark:border-gray-700">

            <!-- Toolbar -->
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 justify-between items-center bg-gray-50 dark:bg-gray-700/50">
                <h3 class="font-bold text-gray-700 dark:text-gray-200">Peserta Aktif</h3>

                <div class="flex gap-2">
                    <!-- Form Search -->
                    <form action="{{ route('adminprogram.participants.index') }}" method="GET" class="flex">
                        <input type="hidden" name="active_tab" value="list">
                        <input type="text" name="search_participant" placeholder="Cari nama/email..." value="{{ request('search_participant') }}" class="px-3 py-2 border rounded-l-lg text-sm dark:bg-gray-700 dark:text-white dark:border-gray-600 focus:ring-indigo-500">
                        <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-r-lg hover:bg-indigo-700"><i class="fas fa-search"></i></button>
                    </form>

                    <!-- Tombol Print -->
                    <a href="{{ route('adminprogram.participants.print') }}" target="_blank" class="px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm flex items-center">
                        <i class="fas fa-file-pdf mr-2"></i> PDF
                    </a>
                </div>
            </div>

            <!-- Tabel Peserta -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-300 text-xs uppercase font-bold">
                        <tr>
                            <th class="px-6 py-3">Nama Peserta</th>
                            <th class="px-6 py-3">Program Diikuti</th>
                            <th class="px-6 py-3">Nomor Induk (Aktif)</th>
                            <th class="px-6 py-3">Kontak</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($participants as $user)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <img class="h-8 w-8 rounded-full mr-3" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}" alt="">
                                    <div>
                                        <div class="font-bold text-gray-900 dark:text-white text-sm">{{ $user->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($user->programs as $prog)
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-bold">{{ $prog->title }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-sm">
                                @foreach($user->nomorInduks as $ni)
                                    @if($ni->program_id)
                                        <div class="text-gray-700 dark:text-gray-300">{{ $ni->nomor_induk }}</div>
                                    @endif
                                @endforeach
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{ $user->profile->nomor_hp ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button @click="open = !open" class="text-gray-500 hover:text-indigo-600"><i class="fas fa-ellipsis-v"></i></button>
                                    <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-md shadow-lg z-50 border dark:border-gray-700 py-1">
                                        @foreach($user->programs as $prog)
                                            <form action="{{ route('adminprogram.participants.deactivate', $user->id) }}" method="POST" onsubmit="return confirm('Keluarkan peserta dari {{ $prog->title }}?');">
                                                @csrf
                                                <input type="hidden" name="program_id" value="{{ $prog->id }}">
                                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                                                    Non-aktifkan ({{ Str::limit($prog->title, 15) }})
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">
                {{ $participants->appends(['active_tab' => 'list'])->links() }}
            </div>
        </div>
    </div>

    <!-- TAB 2: MANAJEMEN NOMOR INDUK -->
<div x-show="activeTab === 'ni'" x-transition style="display: none;">



        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden border border-gray-100 dark:border-gray-700">
            
            <div class="p-4 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

                    <h3 class="font-bold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <i class="fas fa-id-card text-indigo-500"></i>
                        Database Nomor Induk
                    </h3>

                    <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">

                        <form action="{{ route('adminprogram.participants.index') }}" method="GET" class="flex gap-2">
                            <input type="hidden" name="active_tab" value="ni">
                            <input type="text" name="search_ni" value="{{ request('search_ni') }}" placeholder="Cari NI / Nama..."
                                   class="px-3 py-1.5 border border-gray-300 rounded text-sm dark:bg-gray-700 dark:text-white dark:border-gray-600 w-40 sm:w-48 focus:ring-indigo-500 focus:border-indigo-500">
                            <button type="submit" class="bg-indigo-600 text-white px-3 py-1.5 rounded text-sm hover:bg-indigo-700 transition">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>

                        <form action="{{ route('adminprogram.participants.index') }}" method="GET">
                            <input type="hidden" name="active_tab" value="ni">
                            <input type="hidden" name="search_ni" value="{{ request('search_ni') }}">
                            <select name="status_filter" onchange="this.form.submit()"
                                    class="px-3 py-1.5 border border-gray-300 rounded text-sm dark:bg-gray-700 dark:text-white dark:border-gray-600 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">Semua Status</option>
                                <option value="used" {{ request('status_filter') == 'used' ? 'selected' : '' }}>Sudah Dipakai</option>
                                <option value="unused" {{ request('status_filter') == 'unused' ? 'selected' : '' }}>Belum Dipakai</option>
                            </select>
                        </form>

                        <a href="{{ route('adminprogram.nomor-induk.print', request()->query()) }}" target="_blank"
                           class="inline-flex items-center gap-2 px-3 py-1.5 bg-green-600 text-white text-sm rounded hover:bg-green-700 transition shadow-sm">
                            <i class="fas fa-print"></i>
                            <span class="hidden sm:inline">Cetak</span>
                        </a>

                    </div>
                </div>
            </div>

            <div class="px-4 py-2 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-400 flex flex-wrap justify-between items-center">
                <div>
                    Menampilkan <span class="font-semibold">{{ $nomorInduks->firstItem() ?? 0 }} - {{ $nomorInduks->lastItem() ?? 0 }}</span> dari <span class="font-semibold">{{ $nomorInduks->total() }}</span> data
                </div>
                
                <div class="flex items-center gap-2 mt-2 sm:mt-0">
                    <span>Urutkan:</span>
                    <form action="{{ route('adminprogram.participants.index') }}" method="GET" class="flex gap-1">
                        <input type="hidden" name="active_tab" value="ni">
                        <input type="hidden" name="search_ni" value="{{ request('search_ni') }}">
                        <input type="hidden" name="status_filter" value="{{ request('status_filter') }}">
                        
                        <select name="sort_by" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded dark:bg-gray-700 dark:text-white dark:border-gray-600 p-1 focus:outline-none">
                            <option value="nomor_induk" {{ request('sort_by') == 'nomor_induk' ? 'selected' : '' }}>Nomor Induk</option>
                            <option value="name" {{ request('sort_by') == 'name' ? 'selected' : '' }}>Nama Peserta</option>
                            <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal Dibuat</option>
                        </select>
                        
                        <select name="sort_order" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded dark:bg-gray-700 dark:text-white dark:border-gray-600 p-1 focus:outline-none">
                            <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>A-Z</option>
                            <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Z-A</option>
                        </select>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-300 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-4 py-3">Nomor Induk</th>
                            <th class="px-4 py-3">Pemilik</th>
                            <th class="px-4 py-3">Status Penggunaan</th>
                            <th class="px-4 py-3">Tanggal Dibuat</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($nomorInduks as $ni)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                {{ $ni->nomor_induk }}
                            </td>
                            
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $ni->user->name }}</div>
                                <div class="text-xs text-gray-500">{{ $ni->user->email }}</div>
                            </td>
                            
                            <td class="px-4 py-3">
                                @if($ni->program)
                                    <div class="flex items-center text-green-600 dark:text-green-400 text-xs font-bold">
                                        <i class="fas fa-check-circle mr-1.5"></i>
                                        <div>
                                            <span>Dipakai</span>
                                            <div class="text-[10px] font-normal text-gray-500 dark:text-gray-400 truncate max-w-[150px]" title="{{ $ni->program->title }}">
                                                {{ Str::limit($ni->program->title, 20) }}
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="inline-flex items-center text-yellow-600 dark:text-yellow-400 text-xs font-bold bg-yellow-50 dark:bg-yellow-900/20 px-2 py-0.5 rounded border border-yellow-100 dark:border-yellow-800">
                                        <i class="fas fa-hourglass-start mr-1.5"></i> Belum Dipakai
                                    </span>
                                @endif
                            </td>
                            
                            <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">
                                {{ $ni->created_at->format('d/m/Y') }}
                            </td>
                            
                            <td class="px-4 py-3 text-right">
                                <form action="{{ route('adminprogram.participants.ni.toggle', $ni->id) }}" method="POST" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    @if($ni->is_active)
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs px-2 py-1 rounded border border-red-200 hover:bg-red-50 transition flex items-center gap-1 ml-auto" title="Non-aktifkan">
                                            <i class="fas fa-ban"></i> Non-aktifkan
                                        </button>
                                    @else
                                        <button type="submit" class="text-green-600 hover:text-green-800 text-xs px-2 py-1 rounded border border-green-200 hover:bg-green-50 transition flex items-center gap-1 ml-auto" title="Aktifkan">
                                            <i class="fas fa-check"></i> Aktifkan
                                        </button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fas fa-inbox text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                                    <p class="font-medium">Tidak ada data nomor induk</p>
                                    @if(request('search_ni'))
                                        <p class="text-xs mt-1">Coba kata kunci pencarian lain.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                {{ $nomorInduks->appends(request()->query())->links() }}
            </div>


    </div>
</div>
            <!-- Pagination -->
            <div class="p-4 bg-gray-50 dark:bg-gray-700/30 border-t border-gray-100 dark:border-gray-700">
                {{ $nomorInduks->appends([
                    'active_tab' => 'ni',
                    'search_ni' => request('search_ni'),
                    'status_filter' => request('status_filter'),
                    'sort_by' => request('sort_by'),
                    'sort_order' => request('sort_order')
                ])->links() }}
            </div>
        </div>
    </div>
</div>

</div>
@endsection
