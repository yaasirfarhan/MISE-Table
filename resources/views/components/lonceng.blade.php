{{-- Lonceng notifikasi panel staf (penjual dan pengelola). Isinya dihitung oleh NotifikasiStaf. --}}
<details class="lonceng" data-lonceng data-url="{{ route('notifikasi') }}">
    @include('components.lonceng-isi', ['daftar' => app(\App\Services\NotifikasiStaf::class)->untuk(auth()->user())])
</details>
