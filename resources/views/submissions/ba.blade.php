<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Berita Acara | Sandana TrackFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#EEF3F8] text-[#0B1F3A] font-sans">

    {{-- SIDEBAR FIXED --}}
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
                   class="block bg-[#08265C] text-white px-4 py-3 rounded-2xl text-sm font-bold shadow transition">
                    {{ $submissionMenu }}
                </a>

                <a href="{{ route('approval.index') }}"
                   class="block text-[#64748B] hover:bg-[#EAF2FF] hover:text-[#08265C] px-4 py-3 rounded-2xl text-sm font-semibold transition">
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
    <main class="ml-80 min-h-screen p-8">
        <div class="max-w-6xl mx-auto">

            <div class="mb-8">
                <h1 class="text-4xl font-extrabold text-[#08265C]">
                    Pengajuan Berita Acara
                </h1>

                <p class="text-[#64748B] mt-2">
                    Sistem menyediakan format Berita Acara otomatis berdasarkan dokumen BRD yang sudah disetujui Engineering dan Finance.
                </p>

                <div class="mt-4 inline-block bg-[#EAF2FF] text-[#1E6BFF] px-5 py-2 rounded-full text-xs font-extrabold tracking-[0.22em] uppercase">
                    Engineering Department Workflow
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-8 bg-red-100 border border-red-200 text-red-700 px-6 py-4 rounded-2xl font-semibold">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if ($projects->isEmpty())
                <div class="bg-white rounded-[2.5rem] p-10 border border-[#E6ECF5] shadow-sm">
                    <h2 class="text-2xl font-extrabold text-[#08265C]">
                        Belum Ada Proyek yang Siap Dibuatkan Berita Acara
                    </h2>

                    <p class="text-[#64748B] mt-3">
                        Berita Acara hanya dapat dibuat setelah dokumen BRD disetujui oleh Engineering dan Finance.
                    </p>

                    <a href="{{ route('dashboard') }}"
                       class="inline-block mt-8 bg-gradient-to-r from-[#08265C] to-[#1E6BFF] hover:from-[#1E6BFF] hover:to-[#5EA1FF] text-white px-6 py-4 rounded-2xl font-bold transition">
                        Kembali ke Dashboard
                    </a>
                </div>
            @else
                <div class="space-y-10">
                    @foreach ($projects as $project)
                        @php
                            $brdDocument = $project->documents->where('jenis_dokumen', 'BRD')->first();
                            $documentNumber = 'BA-SAMATOR/2026/' . str_pad($project->id, 3, '0', STR_PAD_LEFT);
                        @endphp

                        <div class="bg-white rounded-[2.5rem] p-10 shadow-sm border border-[#E6ECF5] relative overflow-hidden">

                            {{-- WATERMARK --}}
                            <div class="absolute inset-0 flex items-center justify-center pointer-events-none select-none">
                                <span class="text-[5.5rem] font-extrabold text-[#EEF3F8] opacity-80 tracking-widest rotate-[-18deg]">
                                    SAMATOR HEALTHCARE
                                </span>
                            </div>

                            <div class="relative z-10">
                                <div class="flex justify-between items-start border-b border-[#08265C] pb-8">
                                    <div>
                                        <h2 class="text-2xl font-extrabold text-[#08265C]">
                                            PT. SAMATOR INDO GAS TBK
                                        </h2>
                                        <p class="text-xs text-[#64748B] uppercase tracking-[0.2em] mt-1">
                                            Digital Project Management Division
                                        </p>
                                    </div>

                                    <div class="text-right">
                                        <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em] font-bold">
                                            Nomor Dokumen
                                        </p>
                                        <p class="text-[#1E6BFF] font-extrabold mt-2">
                                            {{ $documentNumber }}
                                        </p>
                                    </div>
                                </div>

                                <div class="text-center mt-10 mb-10">
                                    <h3 class="inline-block text-xl font-extrabold italic text-[#08265C] border-b-4 border-[#1E6BFF] pb-2">
                                        BERITA ACARA PERSETUJUAN PROYEK
                                    </h3>
                                </div>

                                <p class="text-sm text-[#0B1F3A] leading-relaxed">
                                    Pada hari ini,
                                    <span class="font-extrabold">
                                        {{ $exportedAt->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}
                                    </span>,
                                    telah dilakukan verifikasi teknis dan finalisasi terhadap pengajuan proyek berikut:
                                </p>

                                <div class="grid md:grid-cols-2 gap-6 bg-[#F8FBFF] border border-[#E6ECF5] rounded-3xl p-7 mt-8">
                                    <div>
                                        <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em] font-bold">
                                            Nama Proyek
                                        </p>
                                        <h4 class="text-[#08265C] font-extrabold mt-2">
                                            {{ $project->nama_proyek }}
                                        </h4>
                                    </div>

                                    <div>
                                        <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em] font-bold">
                                            Customer / Instansi
                                        </p>
                                        <h4 class="text-[#08265C] font-extrabold mt-2">
                                            {{ $project->customer }}
                                        </h4>
                                    </div>
                                </div>

                                <p class="text-sm italic text-[#334155] leading-relaxed mt-8">
                                    Berdasarkan hasil analisis, dokumen BRD yang diunggah
                                    @if ($brdDocument)
                                        (File:
                                        <a href="{{ asset('storage/' . $brdDocument->file_path) }}"
                                           target="_blank"
                                           class="text-[#1E6BFF] font-extrabold hover:underline">
                                            {{ $brdDocument->file_name }}
                                        </a>)
                                    @endif
                                    telah divalidasi oleh departemen Teknik dan Finance.
                                    Dengan diterbitkannya Berita Acara ini, proyek dinyatakan siap untuk melanjutkan ke tahap penagihan (Invoice).
                                </p>

                                <div class="grid grid-cols-2 gap-16 mt-20 mb-14">
                                    <div class="text-center">
                                        <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em] font-bold mb-16">
                                            Pihak Pertama (Sales)
                                        </p>

                                        <div class="border-t border-[#94A3B8] pt-3 inline-block min-w-[220px]">
                                            <p class="font-extrabold text-[#08265C] uppercase">
                                                {{ $salesUser?->name ?? 'Sales' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="text-center">
                                        <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em] font-bold mb-16">
                                            Pihak Kedua (Teknik/IT)
                                        </p>

                                        <div class="border-t border-[#94A3B8] pt-3 inline-block min-w-[220px]">
                                            <p class="font-extrabold text-[#08265C] uppercase">
                                                {{ $engineeringUser?->name ?? 'Engineering' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-[#E6ECF5] pt-8 flex flex-col md:flex-row md:items-center justify-between gap-5">
                                    <p class="text-xs text-[#94A3B8] uppercase tracking-[0.18em]">
                                        Status saat ini:
                                        <span class="text-[#1E6BFF] font-extrabold">
                                            Approved BRD
                                        </span>
                                    </p>

                                    <div class="flex flex-col md:flex-row gap-3">
                                        <a href="{{ route('submission.ba.export', $project->id) }}"
                                           class="bg-gradient-to-r from-green-600 to-green-400 hover:from-green-500 hover:to-green-300 text-white px-6 py-4 rounded-2xl font-extrabold shadow transition text-center">
                                            Export PDF
                                        </a>

                                        <form action="{{ route('submission.ba.store', $project->id) }}" method="POST">
                                            @csrf

                                            <button type="submit"
                                                    class="w-full bg-gradient-to-r from-[#08265C] to-[#1E6BFF] hover:from-[#1E6BFF] hover:to-[#5EA1FF] text-white px-6 py-4 rounded-2xl font-extrabold shadow transition">
                                                Kirim Pengajuan Berita Acara
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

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