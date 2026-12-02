@extends('layouts.app')

@section('title', 'Moderasi Chat — Admin TanamKu')

@section('content')
    <div class="flex flex-col md:flex-row min-h-screen">
        @include('partials.sidebar')

        <div class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Riwayat Moderasi Chat</h1>
                    <p class="mt-1 text-sm text-slate-500">Audit pesan berisiko (nomor kontak, aplikasi eksternal, atau transaksi di luar TanamKu).</p>
                </div>

                <div class="flex gap-2">
                    <a href="{{ route('admin.moderation.index') }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold border {{ ! request('risk') ? 'bg-primary text-white border-primary' : 'bg-white text-slate-600 border-slate-200' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.moderation.index', ['risk' => 'HIGH']) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold border {{ request('risk') === 'HIGH' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200' }}">
                        HIGH (Diblokir)
                    </a>
                    <a href="{{ route('admin.moderation.index', ['risk' => 'MEDIUM']) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold border {{ request('risk') === 'MEDIUM' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-slate-200' }}">
                        MEDIUM (Ditandai)
                    </a>
                </div>
            </div>

            <div class="mt-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[700px]">
                        <thead class="bg-slate-50/80 text-left border-b border-slate-100">
                            <tr class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="px-5 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5">Pengguna</th>
                                <th class="px-5 py-3.5">Room / Toko</th>
                                <th class="px-5 py-3.5">Kategori &amp; Aturan</th>
                                <th class="px-5 py-3.5 text-center">Risiko</th>
                                <th class="px-5 py-3.5">Cuplikan Tersamar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($logs as $log)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3.5 text-xs font-bold text-slate-900">{{ $log->user?->name ?? 'User #' . $log->user_id }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        Room #{{ $log->conversation_id }}
                                        @if ($log->conversation?->store)
                                            <span class="block text-[11px] text-slate-400">{{ $log->conversation->store->nama_toko }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <span class="font-bold text-slate-800">{{ $log->category }}</span>
                                        @if (! empty($log->matched_rules))
                                            <span class="block text-[10px] font-mono text-slate-400">{{ implode(', ', $log->matched_rules) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border {{ $log->risk_level === 'HIGH' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                            {{ $log->risk_level }} · {{ strtoupper($log->action_taken) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600 font-mono max-w-xs truncate">{{ $log->snippet }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada catatan moderasi chat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">{{ $logs->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
