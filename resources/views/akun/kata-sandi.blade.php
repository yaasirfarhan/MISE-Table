{{-- [Tugas 1] Ganti kata sandi. Dipakai penjual dan pengelola, jadi layout dipilih sesuai peran.
     Formulirnya memakai CSS sendiri karena layout penjual memakai Tailwind,
     sedangkan layout pengelola memakai staf.css. --}}
@php $pengelola = auth()->user()->adalahPengelola(); @endphp
@extends($pengelola ? 'layouts.staf' : 'layouts.penjual')

@section('judul', 'Ganti kata sandi')

@section($pengelola ? 'isi' : 'konten')
    @include('akun._form-kata-sandi')
@endsection
