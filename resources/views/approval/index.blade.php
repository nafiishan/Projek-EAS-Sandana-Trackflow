<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Dokumen | Sandana TrackFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#EEF3F8] text-[#0B1F3A] font-sans">

    {{-- SIDEBAR --}}
    <aside class="fixed left-5 top-5 bottom-5 w-72 bg-white text-[#08265C] rounded-[2rem] p-5 shadow-sm border border-[#E6ECF5] flex flex-col justify-between">
        <div>
            <div class="text-center mb-6">
                <img src="{{ asset('images/Logo.png') }}" class="h-12 mx-auto object-contain" alt="Logo">

                <h1 class="mt-4 text-lg font-extrabold tracking-wide text-[#08265C]">
                    SANDANA TRACKFLOW
                </h1>
            </div>

            <div class="border-t border-[#E6ECF5] mb-6"></div>

            <p class="text-[10px] font-extrabold text-[#94A3B8] tracking-[0.22em] uppercase mb-3">
                Main Menu
            </p>

            @php
                $submissionMenu = 'Pengajuan Dokumen';

                if ($user->role === 'sales') {
                    $submissionMenu = 'Pengajuan BRD';
                } elseif ($user->role === 'engineering') {
                    $submissionMenu = 'Pengajuan Berita Acara';
                } elseif ($user->role === 'finance') {
                    $submissionMenu = 'Pengajuan Invoice';
                }
            @endphp

            <nav class="space-y-2">
                <a href="{{ route('dashboard') }}"
                   class="block text-[#64748B] hover:bg-[#EAF2FF] hover:text-[#08265C] px-4 py-3 rounded-2xl text-sm font-semibold transition">
                    Dashboard
                </a>

                <a href="{{ route('submission.index') }}"
                   class="block text-[#64748B] hover:bg-[#EAF2FF] hover:text-[#08265C] px-4 py-3 rounded-2xl text-sm font-semibold transition">
                    {{ $submissionMenu }}
                </a>

                <a href="{{ route('approval.index') }}"
                   class="block bg-[#08265C] text-white px-4 py-3 rounded-2xl text-sm font-bold shadow transition">
                    Approval Dokumen
                </a>

                <a href="{{ route('report.index') }}"
                   class="block text-[#64748B] hover:bg-[#EAF2FF] hover:text-[#08265C] px-4 py-3 rounded-2xl text-sm font-semibold transition">
                    Report & History
                </a>
            </nav>
        </div>

        <div>
    <p class="text-[10px] font-extrabold text-[#94A3B8] tracking-[0.22em] uppercase mb-3">
        Logged In As
    </p>

    <div class="bg-[#F5F8FC] rounded-3xl p-4 border border-[#E6ECF5]">
        <h3 class="text-sm font-extrabold text-[#08265C] leading-snug">
            {{ $user->username }}
        </h3>

        <p class="text-xs text-[#1E6BFF] uppercase font-bold mt-1">
            {{ $user->role }}
        </p>
    </div>

    <button
        type="button"
        onclick="openLogoutModal()"
        class="mt-4 w-full bg-[#08265C] hover:bg-[#1E6BFF] text-white py-3 rounded-2xl text-sm font-bold transition">
        Logout
    </button>
</div>
    </aside>

    {{-- MAIN CONTENT --}}
    <main class="ml-80 min-h-screen p-8 space-y-6">

        {{-- HEADER --}}
        <div>
            <h1 class="text-3xl font-extrabold text-[#08265C]">
                Approval Dokumen
            </h1>

            <p class="text-[#64748B] mt-1">
                Kelola dokumen yang membutuhkan persetujuan sesuai role departemen Anda.
            </p>

            <div class="mt-4 inline-block bg-[#EAF2FF] text-[#1E6BFF] px-5 py-2 rounded-full text-xs font-extrabold tracking-[0.22em] uppercase">
                {{ $user->role }} Workflow
            </div>
        </div>

        {{-- NOTIFICATION --}}
        @if (session('success'))
            <div class="bg-green-100 border border-green-200 text-green-700 px-5 py-4 rounded-2xl font-semibold">
                {{ session('success') }}
            </div>
        @endif

        {{-- SUMMARY --}}
        <div class="grid md:grid-cols-3 gap-5">
            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-[#E6ECF5]">
                <p class="text-orange-500 text-sm font-bold">Pending</p>
                <h2 class="text-4xl font-extrabold text-orange-500 mt-4">{{ $totalPending }}</h2>
            </div>

            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-[#E6ECF5]">
                <p class="text-green-600 text-sm font-bold">Approved</p>
                <h2 class="text-4xl font-extrabold text-green-600 mt-4">{{ $totalApproved }}</h2>
            </div>

            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-[#E6ECF5]">
                <p class="text-red-500 text-sm font-bold">Rejected</p>
                <h2 class="text-4xl font-extrabold text-red-500 mt-4">{{ $totalRejected }}</h2>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-[#E6ECF5]">
            <h2 class="text-xl font-extrabold text-[#08265C] mb-6">
                Daftar Approval Dokumen
            </h2>

            <form method="GET" action="{{ route('approval.index') }}" class="grid md:grid-cols-3 gap-4 mb-6">
    <input
        type="text"
        name="search"
        value="{{ $search }}"
        placeholder="Cari proyek, customer, atau tenggat..."
        class="md:col-span-2 bg-[#F5F8FC] border border-[#E6ECF5] rounded-2xl px-5 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#1E6BFF]">

    <select
        name="sort"
        onchange="this.form.submit()"
        class="bg-[#F5F8FC] border border-[#E6ECF5] rounded-2xl px-5 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#1E6BFF]">
        <option value="newest" {{ $sort == 'newest' ? 'selected' : '' }}>Waktu: Terbaru</option>
        <option value="oldest" {{ $sort == 'oldest' ? 'selected' : '' }}>Waktu: Terlama</option>
        <option value="az" {{ $sort == 'az' ? 'selected' : '' }}>Abjad: A-Z</option>
        <option value="za" {{ $sort == 'za' ? 'selected' : '' }}>Abjad: Z-A</option>
    </select>
</form>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-sm text-[#94A3B8] border-b border-[#E6ECF5]">
                            <th class="py-4">Detail Proyek</th>
                            <th class="py-4">Tenggat</th>
                            <th class="py-4">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($approvals as $approval)
                            @php
                                $document = $approval->document;
                                $project = $document?->project;

                                $docColor = 'bg-blue-100 text-blue-700';

                                if ($document?->jenis_dokumen === 'BA') {
                                    $docColor = 'bg-gray-100 text-gray-700';
                                } elseif ($document?->jenis_dokumen === 'INVOICE') {
                                    $docColor = 'bg-red-100 text-red-700';
                                }
                            @endphp

                            <tr class="border-b border-[#F1F5F9] hover:bg-[#F8FAFC] transition">
                                <td class="py-5">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-2xl {{ $docColor }} flex items-center justify-center font-extrabold">
                                            {{ $document?->jenis_dokumen ?? '-' }}
                                        </div>

                                        <div>
                                            <h3 class="font-extrabold text-[#08265C] text-base">
                                                {{ $project?->nama_proyek ?? '-' }}
                                            </h3>

                                            <p class="text-sm text-[#94A3B8] mt-1">
                                                {{ $project?->customer ?? '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-5 text-[#64748B] font-semibold">
                                    {{ $project?->deadline ? \Carbon\Carbon::parse($project->deadline)->translatedFormat('d F Y') : '-' }}
                                </td>

                                <td class="py-5">
                                    <div class="flex items-center gap-2 flex-wrap">

                                        @if ($document && $document->file_path)
                                            <a href="{{ asset('storage/' . $document->file_path) }}"
                                               target="_blank"
                                               class="px-4 py-2 rounded-xl bg-[#EAF2FF] text-[#1E6BFF] text-xs font-bold hover:bg-[#DDEBFF] transition">
                                                Preview
                                            </a>
                                        @else
                                            <span class="px-4 py-2 rounded-xl bg-gray-100 text-gray-400 text-xs font-bold">
                                                Preview
                                            </span>
                                        @endif

                                        @if ($approval->status === 'pending')
                                            <button type="button"
                                                    onclick="openApproveModal({{ $approval->id }})"
                                                    class="px-4 py-2 rounded-xl bg-green-100 text-green-700 text-xs font-bold hover:bg-green-200 transition">
                                                Setujui
                                            </button>

                                            <button type="button"
                                                    onclick="openRejectModal({{ $approval->id }})"
                                                    class="px-4 py-2 rounded-xl bg-red-100 text-red-700 text-xs font-bold hover:bg-red-200 transition">
                                                Tolak
                                            </button>
                                        @elseif ($approval->status === 'approved')
                                            <span class="px-4 py-2 rounded-xl bg-green-100 text-green-700 text-xs font-bold">
                                                Telah disetujui pada {{ \Carbon\Carbon::parse($approval->approved_at)->timezone('Asia/Jakarta')->translatedFormat('H:i, l, d F Y') }}
                                            </span>
                                        @elseif ($approval->status === 'rejected')
                                            <span class="px-4 py-2 rounded-xl bg-red-100 text-red-700 text-xs font-bold">
                                                Dokumen ditolak pada {{ \Carbon\Carbon::parse($approval->approved_at)->timezone('Asia/Jakarta')->translatedFormat('H:i, l, d F Y') }}
                                            </span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-10 text-center text-[#94A3B8]">
                                    Belum ada dokumen yang membutuhkan approval.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    {{-- APPROVE MODAL --}}
    <div id="approveModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-[2rem] p-8 max-w-md w-full shadow-2xl">
            <h3 class="text-2xl font-extrabold text-[#08265C]">
                Konfirmasi Persetujuan
            </h3>

            <p class="text-[#64748B] mt-2">
                Apakah Anda yakin menyetujui dokumen ini?
            </p>

            <div class="flex gap-3 mt-7">
                <button type="button"
                        onclick="closeApproveModal()"
                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-4 rounded-2xl font-bold transition">
                    Batal
                </button>

                <form id="approveForm" method="POST" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full bg-green-500 hover:bg-green-600 text-white py-4 rounded-2xl font-bold transition">
                        Setujui
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- REJECT MODAL --}}
    <div id="rejectModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
        <div class="bg-white rounded-[2rem] p-8 max-w-md w-full shadow-2xl">
            <h3 class="text-2xl font-extrabold text-[#08265C]">
                Konfirmasi Penolakan
            </h3>

            <p class="text-[#64748B] mt-2">
                Apakah Anda yakin menolak dokumen ini?
            </p>

            <div class="flex gap-3 mt-7">
                <button type="button"
                        onclick="closeRejectModal()"
                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-4 rounded-2xl font-bold transition">
                    Batal
                </button>

                <form id="rejectForm" method="POST" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full bg-red-500 hover:bg-red-600 text-white py-4 rounded-2xl font-bold transition">
                        Tolak
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- LOGOUT MODAL --}}
<div id="logoutModal"
     class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">

    <div class="bg-white rounded-[2rem] p-8 max-w-md w-full shadow-2xl">
        <h3 class="text-2xl font-extrabold text-[#08265C]">
            Konfirmasi Logout
        </h3>

        <p class="text-[#64748B] mt-2">
            Apakah Anda yakin ingin keluar dari sistem Sandana TrackFlow?
        </p>

        <div class="flex gap-3 mt-7">
            <button
                type="button"
                onclick="closeLogoutModal()"
                class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-4 rounded-2xl font-bold transition">
                Batal
            </button>

            <form action="{{ route('logout') }}" method="POST" class="flex-1">
                @csrf

                <button
                    type="submit"
                    class="w-full bg-red-500 hover:bg-red-600 text-white py-4 rounded-2xl font-bold transition">
                    Logout
                </button>
            </form>
        </div>
    </div>
</div>

    <script>
        function openApproveModal(id) {
            const form = document.getElementById('approveForm');
            form.action = `/approval-dokumen/${id}/approve`;

            document.getElementById('approveModal').classList.remove('hidden');
            document.getElementById('approveModal').classList.add('flex');
        }

        function closeApproveModal() {
            document.getElementById('approveModal').classList.add('hidden');
            document.getElementById('approveModal').classList.remove('flex');
        }

        function openRejectModal(id) {
            const form = document.getElementById('rejectForm');
            form.action = `/approval-dokumen/${id}/reject`;

            document.getElementById('rejectModal').classList.remove('hidden');
            document.getElementById('rejectModal').classList.add('flex');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
            document.getElementById('rejectModal').classList.remove('flex');
        }

        function openLogoutModal() {
            document.getElementById('logoutModal').classList.remove('hidden');
            document.getElementById('logoutModal').classList.add('flex');
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.add('hidden');
            document.getElementById('logoutModal').classList.remove('flex');
        }

    </script>

</body>
</html>