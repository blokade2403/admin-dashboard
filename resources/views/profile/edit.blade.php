@extends('layouts.admin')

@section('title', 'Edit Profil')
@section('breadcrumb', 'Akun / Edit Profil')

@section('content')
<main class="profile-page">
    <header class="profile-heading">
        <div>
            <span class="profile-eyebrow">PENGATURAN AKUN</span>
            <h1>Edit Profil</h1>
            <p>Perbarui informasi akun dan kata sandi Anda.</p>
        </div>
        <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->nama ?? 'P', 0, 1)) }}</div>
    </header>

    @if (session('success'))
        <div class="profile-alert is-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="profile-alert is-error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="profile-card" method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')

        <section class="profile-section">
            <div class="profile-section-heading">
                <span class="profile-section-icon"><svg><use href="#icon-user-cog"/></svg></span>
                <div><h2>Informasi akun</h2><p>Informasi ini digunakan untuk identitas Anda di aplikasi.</p></div>
            </div>

            <div class="profile-fields">
                <label class="profile-field">
                    <span>Nama lengkap</span>
                    <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" maxlength="255" autocomplete="name" required>
                </label>
                <label class="profile-field">
                    <span>NIP</span>
                    <input type="text" name="nip" value="{{ old('nip', $user->nip) }}" maxlength="255" autocomplete="off" required>
                </label>
                <label class="profile-field">
                    <span>Username</span>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" maxlength="255" autocomplete="username" required>
                </label>
                <label class="profile-field">
                    <span>Email <small>Opsional</small></span>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email">
                </label>
            </div>
        </section>

        <section class="profile-section password-section">
            <div class="profile-section-heading">
                <span class="profile-section-icon"><svg><use href="#icon-shield"/></svg></span>
                <div><h2>Ubah kata sandi</h2><p>Kosongkan bagian ini jika tidak ingin mengganti kata sandi.</p></div>
            </div>

            <div class="profile-fields">
                <label class="profile-field profile-field-wide">
                    <span>Kata sandi saat ini</span>
                    <input type="password" name="current_password" autocomplete="current-password">
                </label>
                <label class="profile-field">
                    <span>Kata sandi baru</span>
                    <input type="password" name="password" minlength="8" autocomplete="new-password">
                    <small>Minimal 8 karakter.</small>
                </label>
                <label class="profile-field">
                    <span>Konfirmasi kata sandi baru</span>
                    <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password">
                </label>
            </div>
        </section>

        <footer class="profile-actions">
            <span>Perubahan hanya berlaku untuk akun Anda.</span>
            <button type="submit" class="profile-save-button"><svg><use href="#icon-check"/></svg>Simpan perubahan</button>
        </footer>
    </form>
</main>
@endsection

@push('styles')
<style>
    .profile-page{max-width:1060px;margin:0 auto;padding:28px 24px 48px;color:#17243a}
    .profile-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
    .profile-eyebrow{color:#52719b;font-size:11px;font-weight:800;letter-spacing:.12em}
    .profile-heading h1{margin:7px 0 5px;font-size:28px;font-weight:800}
    .profile-heading p,.profile-section-heading p{margin:0;color:#708096;font-size:13px}
    .profile-avatar{display:grid;place-items:center;width:54px;height:54px;border-radius:17px;background:#e9f1ff;color:#2865c7;font-size:22px;font-weight:800}
    .profile-card{overflow:hidden;border:1px solid #e5eaf1;border-radius:18px;background:#fff;box-shadow:0 12px 32px rgba(24,47,83,.06)}
    .profile-section{padding:26px 30px;border-bottom:1px solid #edf0f5}
    .profile-section-heading{display:flex;align-items:center;gap:13px;margin-bottom:23px}
    .profile-section-heading h2{margin:0 0 4px;font-size:16px;font-weight:750}
    .profile-section-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:12px;background:#f0f5ff;color:#3270cf}
    .profile-section-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .profile-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 20px}
    .profile-field{display:flex;flex-direction:column;gap:8px;color:#34445b;font-size:12px;font-weight:700}
    .profile-field small{color:#8a97a8;font-size:11px;font-weight:500}
    .profile-field input{width:100%;min-height:43px;padding:10px 12px;border:1px solid #dce3ec;border-radius:9px;background:#fff;color:#17243a;font:inherit;font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s}
    .profile-field input:focus{border-color:#4a83dc;box-shadow:0 0 0 3px rgba(74,131,220,.13)}
    .profile-field-wide{grid-column:1/-1;max-width:calc(50% - 10px)}
    .profile-actions{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 30px;color:#8290a2;font-size:12px}
    .profile-save-button{display:inline-flex;align-items:center;gap:8px;padding:11px 17px;border:0;border-radius:9px;background:#2868c9;color:#fff;font:inherit;font-size:13px;font-weight:700;cursor:pointer}
    .profile-save-button:hover{background:#1f57ad}
    .profile-save-button svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .profile-alert{margin:0 0 18px;padding:13px 16px;border:1px solid;border-radius:10px;font-size:13px}
    .profile-alert.is-success{border-color:#b9e5cd;background:#effaf3;color:#216a42}
    .profile-alert.is-error{border-color:#f0c6c6;background:#fff4f3;color:#9f3333}
    .profile-alert ul{margin:8px 0 0;padding-left:20px}
    @media(max-width:700px){.profile-page{padding:20px 14px 32px}.profile-section{padding:22px 18px}.profile-fields{grid-template-columns:1fr}.profile-field-wide{grid-column:auto;max-width:none}.profile-actions{align-items:stretch;flex-direction:column;padding:18px}.profile-save-button{justify-content:center}.profile-heading h1{font-size:24px}}
</style>
@endpush
