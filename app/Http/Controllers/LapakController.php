<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Lapak;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** A-01 Kelola lapak (hanya pengelola; dijaga LapakPolicy::kelola). */
class LapakController extends Controller implements HasMiddleware
{
    private const KAPASITAS = 12;   // sesuai Figma: "Kapasitas Maksimal Kantin: 12 Lapak"

    public static function middleware(): array
    {
        return ['can:kelola,'.Lapak::class];
    }

    public function index()
    {
        $kantin = Kantin::query()->firstOrFail();

        // 2 query saja: lapak+penjual, lalu menu (kolom seperlunya). Pencarian/filter dilakukan di browser.
        $daftar = Lapak::query()
            ->where('kantin_id', $kantin->id)
            ->with(['penjual:id,name,email,email_verified_at', 'menu:id,lapak_id,kategori,foto,tersedia'])
            ->orderBy('nomor')
            ->get()
            ->map(fn (Lapak $l) => $this->baris($l));

        return view('pengelola.lapak.index', [
            'daftar'    => $daftar,
            'kapasitas' => self::KAPASITAS,
            'baruSandi' => session('sandi_sementara'),
            'ringkas'   => [
                'total' => $daftar->count(),
                'buka'  => $daftar->where('buka', true)->count(),
                'siap'  => $daftar->where('buka', true)->where('perlu', false)->count(),
                'perlu' => $daftar->where('perlu', true)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kantin = Kantin::query()->firstOrFail();

        if (Lapak::where('kantin_id', $kantin->id)->count() >= self::KAPASITAS) {
            return back()->withInput()->withErrors(['nomor' => 'Kapasitas kantin sudah penuh ('.self::KAPASITAS.' lapak).']);
        }

        $data  = $this->validasi($request, $kantin->id);
        $sandi = Str::password(12, symbols: false);

        try {
            DB::transaction(function () use ($data, $kantin, $sandi) {
                $user = new User(['name' => $data['nama_penjual'], 'email' => $data['email'], 'password' => $sandi]);
                $user->peran = User::PERAN_PENJUAL;   // tidak lewat mass assignment
                $user->save();

                Lapak::create([
                    'kantin_id'  => $kantin->id,
                    'penjual_id' => $user->id,
                    'nomor'      => $data['nomor'],
                    'nama'       => $data['nama'],
                    'status'     => 'tutup',
                ]);
            });
        } catch (UniqueConstraintViolationException) {   // dua pengelola menyimpan bersamaan
            return back()->withInput()->withErrors(['nomor' => 'Nomor lapak atau email sudah dipakai.']);
        }

        return $this->selesai('Lapak ditambahkan.', $data['email'], $sandi);
    }

    public function update(Request $request, Lapak $lapak): RedirectResponse
    {
        $data = $this->validasi($request, $lapak->kantin_id, $lapak);

        DB::transaction(function () use ($lapak, $data) {
            $lapak->update(['nomor' => $data['nomor'], 'nama' => $data['nama']]);
            $lapak->penjual()->update(['name' => $data['nama_penjual'], 'email' => $data['email']]);
        });

        return back()->with('sukses', 'Perubahan lapak disimpan.');
    }

    public function ubahStatus(Request $request, Lapak $lapak): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(['buka', 'tutup'])]])['status'];
        $lapak->update(['status' => $status]);

        return back()->with('sukses', "Lapak {$lapak->nama} ".($status === 'buka' ? 'dibuka.' : 'ditutup sementara.'));
    }

    public function resetSandi(Lapak $lapak): RedirectResponse
    {
        $user  = $lapak->penjual()->firstOrFail();
        $sandi = Str::password(12, symbols: false);

        // email_verified_at = null menandai "perlu atur kata sandi" sampai penjual menggantinya
        $user->forceFill(['password' => $sandi, 'email_verified_at' => null, 'remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {   // keluarkan sesi penjual yang masih aktif
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return $this->selesai('Kata sandi penjual direset.', $user->email, $sandi);
    }

    public function unduh()
    {
        $kantin = Kantin::query()->firstOrFail();
        $data   = Lapak::query()->where('kantin_id', $kantin->id)
            ->with(['penjual:id,name,email', 'menu:id,lapak_id,tersedia'])->orderBy('nomor')->get();

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Nomor', 'Nama lapak', 'Penjual', 'Email penjual', 'Status', 'Menu aktif'], ',', '"', '');

            foreach ($data as $l) {
                $row = [$l->nomor, $l->nama, $l->penjual?->name, $l->penjual?->email, $l->status, $l->menu->where('tersedia', true)->count()];
                fputcsv($out, array_map(fn ($v) => $this->aman($v), $row), ',', '"', '');
            }
            fclose($out);
        }, 'data-lapak-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validasi(Request $request, int $kantinId, ?Lapak $lapak = null): array
    {
        return $request->validate([
            'nomor'        => ['required', 'integer', 'between:1,99',
                Rule::unique('lapak', 'nomor')->where('kantin_id', $kantinId)->ignore($lapak?->id)],
            'nama'         => ['required', 'string', 'max:80'],
            'nama_penjual' => ['required', 'string', 'max:80'],
            'email'        => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($lapak?->penjual_id)],
        ], [
            'required'     => ':attribute wajib diisi.',
            'integer'      => 'Nomor lapak harus berupa angka.',
            'between'      => 'Nomor lapak harus antara 1 dan 99.',
            'max'          => ':attribute terlalu panjang.',
            'email'        => 'Format email belum benar.',
            'nomor.unique' => 'Nomor lapak sudah dipakai lapak lain di kantin ini.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ], [
            'nomor' => 'Nomor lapak', 'nama' => 'Nama lapak', 'nama_penjual' => 'Nama penjual', 'email' => 'Email penjual',
        ]);
    }

    private function baris(Lapak $l): array
    {
        return [
            'id'       => $l->id,
            'nomor'    => $l->nomor,
            'nama'     => $l->nama,
            'buka'     => $l->status === 'buka',
            'kategori' => $l->menu->pluck('kategori')->filter()->unique()->take(3)->implode(' & '),
            'foto'     => $l->menu->first(fn ($m) => $m->foto)?->alamatFoto(),
            'menu'     => $l->menu->where('tersedia', true)->count(),
            'penjual'  => $l->penjual?->name,
            'email'    => $l->penjual?->email,
            'perlu'    => $l->penjual?->email_verified_at === null,
        ];
    }

    /** Kata sandi sementara dikirim lewat flash terenkripsi, tampil sekali. */
    private function selesai(string $pesan, string $email, string $sandi): RedirectResponse
    {
        return redirect()->route('pengelola.lapak.index')
            ->with('sukses', $pesan)
            ->with('sandi_sementara', ['email' => $email, 'sandi' => encrypt($sandi)]);
    }

    /** Cegah CSV injection (sel diawali = + - @). */
    private function aman(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
