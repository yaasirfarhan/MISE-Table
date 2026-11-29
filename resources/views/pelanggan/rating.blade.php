{{-- [MAGFIRAH · Tugas 2 · M-09] Halaman Rating menu (frame M-09 HP dan Desktop). --}}
@extends('layouts.pelanggan')

@section('judul', 'Rating menu')

@section('header')
    @php
        $penanda = $pesanan->nomor_antrean ? '#'.$pesanan->nomor_antrean : $pesanan->nomor_transaksi;
        $tanggal = \Carbon\Carbon::parse($pesanan->tanggal)->locale('id')->translatedFormat('j M Y');
    @endphp
    <x-header-pelanggan judul="Gimana makanannya?" :lebar="$items->count() <= 1 ? 'max-w-xl' : 'max-w-5xl'"
        :keterangan="'Pesanan '.$penanda.' · '.$tanggal.'. Rating membantu teman lain memilih.'"
        :kembali="route('pesanan.show', $token)" />
@endsection

@section('konten')
<div @class(['mt-4 pb-10', 'mx-auto max-w-xl' => $items->count() <= 1])>

    {{-- [MAGFIRAH · M-09] Pesan dari server --}}
    @if (session('status'))
        <div role="status" class="mb-3 rounded-xl bg-[#15803D] px-3 py-2 text-xs font-semibold text-white">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-3 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">
            @foreach ($errors->all() as $galat)<p>{{ $galat }}</p>@endforeach
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-teks-sekunder ring-1 ring-garis">
            Belum ada menu yang bisa dinilai pada pesanan ini.
        </div>
    @else
    <form method="POST" action="{{ route('rating.simpan', $token) }}"
          x-data="{ kirim: false }" @submit="if (kirim) { $event.preventDefault() } else { kirim = true }">
        @csrf

        <div @class(['grid gap-4', 'md:grid-cols-2 md:items-start' => $items->count() > 1])>
        @foreach ($items as $it)
            @php
                $id = $it['id'];
                $bintangAwal = (int) old("ratings.$id.bintang", 0);
                $tagAwal = array_values((array) old("ratings.$id.tag", []));
                $label = \App\Services\RatingService::LABEL_BINTANG;
            @endphp

            <section @class(['rounded-2xl bg-white p-4 ring-1 ring-garis', 'opacity-60' => ! $it['bisa_dinilai'] && ! $it['sudah_dinilai']])>

                {{-- Identitas menu --}}
                <div class="flex items-center gap-3">
                    <div class="size-12 shrink-0 overflow-hidden rounded-xl bg-isian">
                        @if ($it['foto'])
                            <img src="{{ $it['foto'] }}" alt="{{ $it['nama'] }}" loading="lazy" class="size-full object-cover">
                        @else
                            <div class="grid size-full place-items-center text-lg font-extrabold text-teks-redup/40">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($it['nama'], 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-oranye">Lapak {{ $it['lapak_nomor'] }}</p>
                        <p class="truncate text-sm font-extrabold text-navy-900">{{ $it['nama'] }}</p>
                        @if ($it['deskripsi'])<p class="truncate text-[11px] text-teks-sekunder">{{ $it['deskripsi'] }}</p>@endif
                    </div>
                    @if ($it['sudah_dinilai'])
                        <span class="shrink-0 rounded-full bg-[#DCFCE7] px-2 py-1 text-[10px] font-bold text-[#15803D]">Sudah dinilai</span>
                    @endif
                </div>

                @if ($it['sudah_dinilai'])
                    {{-- [MAGFIRAH · M-09] Sudah dinilai: tampil saja, tidak bisa diubah atau dikirim ulang --}}
                    <div class="mt-3 rounded-xl bg-latar-2 p-3 text-center">
                        <div class="flex justify-center gap-1 text-2xl leading-none" aria-label="{{ $it['bintang'] }} bintang">
                            @for ($s = 1; $s <= 5; $s++)
                                <span class="{{ $s <= $it['bintang'] ? 'text-bintang' : 'text-garis-tegas' }}">★</span>
                            @endfor
                        </div>
                        <p class="mt-1 text-xs font-semibold text-navy-900">{{ number_format($it['bintang'], 1) }} · {{ $label[$it['bintang']] }}</p>
                    </div>
                    @if ($it['tag'])
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($it['tag'] as $t)
                                <span class="rounded-full bg-navy-900 px-3 py-1 text-[11px] font-semibold text-teks-di-gelap">{{ $t }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($it['catatan'])
                        <p class="mt-3 rounded-xl bg-isian px-3 py-2 text-xs text-navy-900">{{ $it['catatan'] }}</p>
                    @endif

                @elseif (! $it['bisa_dinilai'])
                    {{-- [MAGFIRAH · M-09] Belum selesai diambil: belum bisa dinilai --}}
                    <p class="mt-3 rounded-xl bg-isian p-3 text-center text-xs font-semibold text-teks-sekunder">{{ $it['alasan'] }}</p>

                @else
                    {{-- [MAGFIRAH · M-09] Form rating: bintang, tag, catatan --}}
                    <div x-data="{ bintang: {{ $bintangAwal }}, tag: JSON.parse(atob('{{ base64_encode(json_encode($tagAwal)) }}')), labels: JSON.parse(atob('{{ base64_encode(json_encode($label)) }}')) }">
                        <div class="mt-3 rounded-xl bg-latar-2 p-3 text-center">
                            <div class="flex justify-center gap-2" role="group" aria-label="Bintang untuk {{ $it['nama'] }}">
                                @for ($s = 1; $s <= 5; $s++)
                                    <button type="button" @click="bintang = (bintang === {{ $s }} ? 0 : {{ $s }})"
                                            :class="bintang >= {{ $s }} ? 'text-bintang' : 'text-garis-tegas'"
                                            class="text-3xl leading-none" aria-label="{{ $s }} bintang">★</button>
                                @endfor
                            </div>
                            <p class="mt-1 text-xs font-semibold" :class="bintang ? 'text-navy-900' : 'text-teks-sekunder'"
                               x-text="bintang ? bintang.toFixed(1) + ' · ' + labels[bintang] : 'Ketuk untuk menilai'"></p>
                            <input type="hidden" name="ratings[{{ $id }}][bintang]" :value="bintang || ''">
                        </div>

                        <p class="mt-3 text-[11px] font-bold text-navy-900">Apa yang paling kamu suka?</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($it['tag_pilihan'] as $t)
                                <label class="cursor-pointer rounded-full px-3 py-1 text-[11px] font-semibold"
                                       :class="tag.includes(@js($t)) ? 'bg-navy-900 text-teks-di-gelap' : 'bg-isian text-teks-sekunder'">
                                    <input type="checkbox" class="sr-only" x-model="tag" value="{{ $t }}" name="ratings[{{ $id }}][tag][]">
                                    <span x-show="tag.includes(@js($t))" x-cloak>✓ </span>{{ $t }}
                                </label>
                            @endforeach
                        </div>

                        <label for="catatan-{{ $id }}" class="mt-3 block text-[11px] font-bold text-navy-900">
                            Catatan <span class="font-normal text-teks-sekunder">(opsional)</span>
                        </label>
                        <textarea id="catatan-{{ $id }}" name="ratings[{{ $id }}][catatan]" rows="2" maxlength="200"
                                  placeholder="Ceritakan rasanya..."
                                  class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup">{{ old("ratings.$id.catatan") }}</textarea>
                    </div>
                @endif
            </section>
        @endforeach
        </div>

        {{-- [MAGFIRAH · M-09] Satu tombol oranye untuk semua menu; hilang bila tidak ada yang bisa dinilai --}}
        @if ($adaYangBisaDinilai)
            <div class="mt-5 flex justify-center">
                <button type="submit" :disabled="kirim"
                        class="w-full rounded-full bg-navy-900 px-6 py-3 text-sm font-bold text-white disabled:opacity-50">
                    Kirim rating
                </button>
            </div>
        @else
            <a href="{{ route('beranda') }}" class="mt-5 flex justify-center rounded-xl bg-isian px-4 py-3 text-sm font-bold text-navy-900">Kembali ke menu</a>
        @endif
    </form>
    @endif
</div>
@endsection