@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('Super Admin') || $user->hasRole('Administrator');
    $canPlan = $isAdmin || $user->hasRole('Perencana');
    $canAccessRkbu = $user->hasRole('Operator') || $user->hasRole('Administrator') || $user->hasRole('Super Admin');
    $canManageUsulan = $isAdmin || $user->hasRole('Perencana') || $user->hasRole('Bendahara') || $user->hasRole('Validator');
    $canValidateRkbu = $user->hasRole('Super Admin') || $user->hasRole('Administrator') || $user->validatorRoles()->exists() || $user->hasRole('Validator');
    $canConfirmTransferPackage = app(\App\Services\Workflow\RkbuTransferPackageService::class)->canConfirm($user);
    $transferRequesterAssignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($user);
    $transferRequesterLevel = trim((string) $transferRequesterAssignment?->position?->level_jabatan);
    $canSubmitTransferPackage = $transferRequesterAssignment && preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\.?\s*INS/i', $transferRequesterLevel) === 1;
    $canViewSubordinateRkbu = app(\App\Services\Workflow\PositionAssignmentService::class)
        ->getCurrentAssignments()
        ->contains(fn ($assignment) => preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\.?\s*INS/i', trim((string) $assignment->position?->level_jabatan)) === 1);
    $canValidateSpending = $user->hasRole('Super Admin') || $user->hasRole('Validator') || $user->hasRole('Bendahara');
    $canAccessSpj = $isAdmin || $user->hasRole('Admin Pengadaan') || $user->hasRole('PPK') || $user->hasRole('PPBJ') || $user->hasRole('Pengurus Barang');
@endphp
<div class="sidebar-overlay" id="sidebarOverlay" hidden></div>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-brand-row">
        <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="Si-Penguin, Dashboard">
            <span class="sidebar-brand-mark" aria-hidden="true"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="13" fill="#2563eb"/><path d="M24 9c-5.5 0-9 4.4-9 10.5 0 3.3-1.5 6.3-2.8 8.7-.8 1.5.3 3.3 2 3.3h2.3c1.1 3.9 4 6.5 7.5 6.5s6.4-2.6 7.5-6.5h2.3c1.7 0 2.8-1.8 2-3.3C34.5 25.8 33 22.8 33 19.5 33 13.4 29.5 9 24 9Z" fill="#fff"/><path d="M24 14.5c-3.4 0-5.8 3-5.8 7.3v6.7c0 3.6 2.6 6.3 5.8 6.3s5.8-2.7 5.8-6.3v-6.7c0-4.3-2.4-7.3-5.8-7.3Z" fill="#eff6ff"/><circle cx="20.5" cy="16.5" r="1.4" fill="#0f172a"/><circle cx="27.5" cy="16.5" r="1.4" fill="#0f172a"/><path d="m22 19.2 2 2.8 2-2.8h-4Z" fill="#f59e0b"/><path d="M18.5 38.2h3.7m3.6 0h3.7" stroke="#f59e0b" stroke-width="2.4" stroke-linecap="round"/></svg></span>
            <span class="sidebar-brand-copy"><strong>si-penguin</strong><small>BLUD Hospital Budgeting</small></span>
        </a>
        <button class="sidebar-close" type="button" data-sidebar-close aria-label="Tutup menu"><svg><use href="#icon-close"/></svg></button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu aplikasi">
        <section class="nav-group"><h2>Dashboard</h2>
            <a class="nav-link @if(request()->routeIs('dashboard')) is-active @endif" href="{{ route('dashboard') }}"><svg><use href="#icon-home"/></svg><span>Halaman Utama</span></a>
            @if(Route::has('work-shifts.index'))<a class="nav-link @if(request()->routeIs('work-shifts.*')) is-active @endif" href="{{ route('work-shifts.index') }}"><svg><use href="#icon-calendar"/></svg><span>Jadwal Shift</span></a>@endif
            @if(Route::has('monitoring-anggaran.blud'))<a class="nav-link @if(request()->routeIs('monitoring-anggaran.blud')) is-active @endif" href="{{ route('monitoring-anggaran.blud') }}"><svg><use href="#icon-activity"/></svg><span>Monitoring Realisasi (BKU)</span></a>@endif
            @if(Route::has('monitoring-anggaran.keseluruhan'))<a class="nav-link @if(request()->routeIs('monitoring-anggaran.keseluruhan')) is-active @endif" href="{{ route('monitoring-anggaran.keseluruhan') }}"><svg><use href="#icon-chart"/></svg><span>Monitoring Keseluruhan Anggaran</span></a>@endif
            @if(Route::has('monitoring-anggaran.laporan-bulanan'))<a class="nav-link @if(request()->routeIs('monitoring-anggaran.laporan-bulanan')) is-active @endif" href="{{ route('monitoring-anggaran.laporan-bulanan') }}"><svg><use href="#icon-calendar"/></svg><span>Laporan Realisasi Bulanan</span></a>@endif
            @if(Route::has('rba-ikhtisar.index'))<a class="nav-link @if(request()->routeIs('rba-ikhtisar.*')) is-active @endif" href="{{ route('rba-ikhtisar.index') }}"><svg><use href="#icon-file-chart"/></svg><span>Ikhtisar RBA</span></a>@endif
        </section>

        @if($isAdmin)<section class="nav-group"><h2>Administrator</h2>
            @if($user->hasRole('Super Admin') && Route::has('error-notification-settings.edit'))<a class="nav-link @if(request()->routeIs('error-notification-settings.*')) is-active @endif" href="{{ route('error-notification-settings.edit') }}"><svg><use href="#icon-bell"/></svg><span>Notifikasi Error</span></a>@endif
            <div class="nav-disclosure @if(request()->routeIs('positions.*','position_assignments.*','units.*','roles.*','users.*','fases.*')) is-open @endif">
                <button class="nav-link nav-disclosure-toggle @if(request()->routeIs('positions.*','position_assignments.*','units.*','roles.*','users.*','fases.*')) is-active @endif" type="button" aria-expanded="{{ request()->routeIs('positions.*','position_assignments.*','units.*','roles.*','users.*','fases.*') ? 'true' : 'false' }}" aria-controls="userConfigSubmenu"><svg><use href="#icon-user-cog"/></svg><span>Konfigurasi User</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                <div class="nav-submenu" id="userConfigSubmenu" @if(!request()->routeIs('positions.*','position_assignments.*','units.*','roles.*','users.*','fases.*')) hidden @endif>
                    @if(Route::has('positions.index'))<a class="nav-sublink @if(request()->routeIs('positions.*')) is-active @endif" href="{{ route('positions.index') }}">Jabatan</a>@endif
                    @if(Route::has('position_assignments.index'))<a class="nav-sublink @if(request()->routeIs('position_assignments.*')) is-active @endif" href="{{ route('position_assignments.index') }}">Penugasan Jabatan</a>@endif
                    @if(Route::has('units.index'))<a class="nav-sublink @if(request()->routeIs('units.*')) is-active @endif" href="{{ route('units.index') }}">Unit</a>@endif
                    @if(Route::has('roles.index'))<a class="nav-sublink @if(request()->routeIs('roles.*')) is-active @endif" href="{{ route('roles.index') }}">Role</a>@endif
                    @if(Route::has('users.index'))<a class="nav-sublink @if(request()->routeIs('users.*')) is-active @endif" href="{{ route('users.index') }}">Users</a>@endif
                    @if(Route::has('fases.index'))<a class="nav-sublink @if(request()->routeIs('fases.*')) is-active @endif" href="{{ route('fases.index') }}">Fases</a>@endif
                </div>
            </div>
            @php($settingInputActive = request()->routeIs('tahun_anggarans.*','tanggal_perencanaans.*','pagu_anggaran.*','pagu_subkategori.*','komponens.*','uraian_satus.*','uraian_duas.*','ppns.*'))
            @php($settingRkbuActive = request()->routeIs('aktivitas.*','jenis_belanjas.*','jenis_kategori_rkbus.*','programs.*','kegiatans.*','sub_kegiatans.*','kategori_rekenings.*','obyek_belanjas.*','kategori_rkbus.*','sumber_danas.*','rekening_belanjas.*','sub_kategori_rekenings.*','sub_kategori_rkbus.*'))
            @php($settingWorkflowActive = request()->routeIs('judul_headers.*','workflows.*','workflow_steps.*','workflow-step-sub-kategori-rkbu.*','position_sub_kategori_rkbu.*'))
            @php($configurationActive = $settingInputActive || $settingRkbuActive || $settingWorkflowActive || request()->routeIs('rba-ikhtisar.mappings'))
            <div class="nav-disclosure {{ $configurationActive ? 'is-open' : '' }}">
                <button class="nav-link nav-disclosure-toggle {{ $configurationActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $configurationActive ? 'true' : 'false' }}" aria-controls="configurationSubmenu"><svg><use href="#icon-sliders"/></svg><span>Konfigurasi</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                <div class="nav-submenu configuration-submenu" id="configurationSubmenu" @if(!$configurationActive) hidden @endif>
                    <div class="nav-disclosure nav-nested-disclosure {{ $settingInputActive ? 'is-open' : '' }}">
                        <button class="nav-sublink nav-disclosure-toggle nav-nested-toggle {{ $settingInputActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $settingInputActive ? 'true' : 'false' }}" aria-controls="settingUserSubmenu"><svg><use href="#icon-user-cog"/></svg><span>Setting User</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                        <div class="nav-submenu nav-nested-submenu" id="settingUserSubmenu" @if(!$settingInputActive) hidden @endif>
                            @if(Route::has('tahun_anggarans.index'))<a class="nav-sublink @if(request()->routeIs('tahun_anggarans.*')) is-active @endif" href="{{ route('tahun_anggarans.index') }}">Tahun Anggaran</a>@endif
                            @if(Route::has('tanggal_perencanaans.index'))<a class="nav-sublink @if(request()->routeIs('tanggal_perencanaans.*')) is-active @endif" href="{{ route('tanggal_perencanaans.index') }}">Tahun Pengesahan</a>@endif
                            @if(Route::has('pagu_anggaran.index'))<a class="nav-sublink @if(request()->routeIs('pagu_anggaran.*')) is-active @endif" href="{{ route('pagu_anggaran.index') }}">Pagu Anggaran</a>@endif
                            @if(Route::has('pagu_subkategori.index'))<a class="nav-sublink @if(request()->routeIs('pagu_subkategori.*')) is-active @endif" href="{{ route('pagu_subkategori.index') }}">Pagu Sub Kategori RKBU</a>@endif
                            @if(Route::has('komponens.index'))<a class="nav-sublink @if(request()->routeIs('komponens.*')) is-active @endif" href="{{ route('komponens.index') }}">Komponen</a>@endif
                            @if(Route::has('uraian_satus.index'))<a class="nav-sublink @if(request()->routeIs('uraian_satus.*')) is-active @endif" href="{{ route('uraian_satus.index') }}">Uraian 1</a>@endif
                            @if(Route::has('uraian_duas.index'))<a class="nav-sublink @if(request()->routeIs('uraian_duas.*')) is-active @endif" href="{{ route('uraian_duas.index') }}">Uraian 2</a>@endif
                            @if(Route::has('ppns.index'))<a class="nav-sublink @if(request()->routeIs('ppns.*')) is-active @endif" href="{{ route('ppns.index') }}">PPN</a>@endif
                        </div>
                    </div>
                    <div class="nav-disclosure nav-nested-disclosure {{ $settingRkbuActive ? 'is-open' : '' }}">
                        <button class="nav-sublink nav-disclosure-toggle nav-nested-toggle {{ $settingRkbuActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $settingRkbuActive ? 'true' : 'false' }}" aria-controls="settingRkbuSubmenu"><svg><use href="#icon-list-check"/></svg><span>Setting RKBU</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                        <div class="nav-submenu nav-nested-submenu" id="settingRkbuSubmenu" @if(!$settingRkbuActive) hidden @endif>
                            @if(Route::has('aktivitas.index'))<a class="nav-sublink @if(request()->routeIs('aktivitas.*')) is-active @endif" href="{{ route('aktivitas.index') }}">Aktivitas</a>@endif
                            @if(Route::has('jenis_belanjas.index'))<a class="nav-sublink @if(request()->routeIs('jenis_belanjas.*')) is-active @endif" href="{{ route('jenis_belanjas.index') }}">Jenis Belanja</a>@endif
                            @if(Route::has('jenis_kategori_rkbus.index'))<a class="nav-sublink @if(request()->routeIs('jenis_kategori_rkbus.*')) is-active @endif" href="{{ route('jenis_kategori_rkbus.index') }}">Jenis Kategori RKBU</a>@endif
                            @if(Route::has('programs.index'))<a class="nav-sublink @if(request()->routeIs('programs.*')) is-active @endif" href="{{ route('programs.index') }}">Program</a>@endif
                            @if(Route::has('kegiatans.index'))<a class="nav-sublink @if(request()->routeIs('kegiatans.*')) is-active @endif" href="{{ route('kegiatans.index') }}">Kegiatan</a>@endif
                            @if(Route::has('sub_kegiatans.index'))<a class="nav-sublink @if(request()->routeIs('sub_kegiatans.*')) is-active @endif" href="{{ route('sub_kegiatans.index') }}">Sub Kegiatan</a>@endif
                            @if(Route::has('kategori_rekenings.index'))<a class="nav-sublink @if(request()->routeIs('kategori_rekenings.*')) is-active @endif" href="{{ route('kategori_rekenings.index') }}">Kategori Rekening</a>@endif
                            @if(Route::has('obyek_belanjas.index'))<a class="nav-sublink @if(request()->routeIs('obyek_belanjas.*')) is-active @endif" href="{{ route('obyek_belanjas.index') }}">Obyek Belanja</a>@endif
                            @if(Route::has('kategori_rkbus.index'))<a class="nav-sublink @if(request()->routeIs('kategori_rkbus.*')) is-active @endif" href="{{ route('kategori_rkbus.index') }}">Kategori RKBU</a>@endif
                            @if(Route::has('sumber_danas.index'))<a class="nav-sublink @if(request()->routeIs('sumber_danas.*')) is-active @endif" href="{{ route('sumber_danas.index') }}">Sumber Dana</a>@endif
                            @if(Route::has('rekening_belanjas.index'))<a class="nav-sublink @if(request()->routeIs('rekening_belanjas.*')) is-active @endif" href="{{ route('rekening_belanjas.index') }}">Rekening Belanja</a>@endif
                            @if(Route::has('sub_kategori_rekenings.index'))<a class="nav-sublink @if(request()->routeIs('sub_kategori_rekenings.*')) is-active @endif" href="{{ route('sub_kategori_rekenings.index') }}">Sub Kategori Rekening</a>@endif
                            @if(Route::has('sub_kategori_rkbus.index'))<a class="nav-sublink @if(request()->routeIs('sub_kategori_rkbus.*')) is-active @endif" href="{{ route('sub_kategori_rkbus.index') }}">Sub Kategori RKBU</a>@endif
                        </div>
                    </div>
                    @if(Route::has('judul_headers.index'))<a class="nav-sublink @if(request()->routeIs('judul_headers.*')) is-active @endif" href="{{ route('judul_headers.index') }}">Judul Headers</a>@endif
                    @if(Route::has('workflows.index'))<a class="nav-sublink @if(request()->routeIs('workflows.*')) is-active @endif" href="{{ route('workflows.index') }}">Workflow</a>@endif
                    @if(Route::has('workflow_steps.index'))<a class="nav-sublink @if(request()->routeIs('workflow_steps.*')) is-active @endif" href="{{ route('workflow_steps.index') }}">Workflow Step</a>@endif
                    @if(Route::has('usulan-belanja.pengadaan.assignments'))<a class="nav-sublink @if(request()->routeIs('usulan-belanja.pengadaan.assignments*')) is-active @endif" href="{{ route('usulan-belanja.pengadaan.assignments') }}">Penugasan Pendukung PPK</a>@endif
                    @if(Route::has('workflow-step-sub-kategori-rkbu.index'))<a class="nav-sublink @if(request()->routeIs('workflow-step-sub-kategori-rkbu.*')) is-active @endif" href="{{ route('workflow-step-sub-kategori-rkbu.index') }}">Workflow Step Sub Kategori RKBU</a>@endif
                    @if(Route::has('position_sub_kategori_rkbu.index'))<a class="nav-sublink @if(request()->routeIs('position_sub_kategori_rkbu.*')) is-active @endif" href="{{ route('position_sub_kategori_rkbu.index') }}">Position Sub Kategori RKBU</a>@endif
                    @if(Route::has('rba-ikhtisar.mappings'))<a class="nav-sublink @if(request()->routeIs('rba-ikhtisar.mappings')) is-active @endif" href="{{ route('rba-ikhtisar.mappings') }}">Pemetaan RBA</a>@endif
                </div>
            </div>
        </section>@endif

        @if(Route::has('persediaan.inventory.index'))<section class="nav-group"><h2>Persediaan</h2><a class="nav-link @if(request()->routeIs('persediaan.inventory.*')) is-active @endif" href="{{ route('persediaan.inventory.index') }}"><svg><use href="#icon-package"/></svg><span>Manajemen Persediaan</span></a></section>@endif

        <section class="nav-group"><h2>Proses</h2>
            @if(($canSubmitTransferPackage || $user->hasRole('Perencana') || $user->hasRole('Super Admin') || $canConfirmTransferPackage) && Route::has('rkbu.change-requests.index'))<a class="nav-link @if(request()->routeIs('rkbu.change-requests.*')) is-active @endif" href="{{ route('rkbu.change-requests.index') }}"><svg><use href="#icon-file-chart"/></svg><span>Permintaan Perubahan RKBU</span></a>@endif
            @if($canSubmitTransferPackage && Route::has('rkbu.change-requests.package.create'))<a class="nav-link @if(request()->routeIs('rkbu.change-requests.package.*')) is-active @endif" href="{{ route('rkbu.change-requests.package.create') }}"><svg><use href="#icon-refresh"/></svg><span>Ajukan Paket Pergeseran</span></a>@endif
            @if($canAccessRkbu)
                @php($rkbuRoutes = ['rkbu.pegawai.*','rkbu.barjas.*','rkbu.persediaan.*','rkbu.modal_alkes.*','rkbu.modal_kantor.*'])
                <div class="nav-disclosure @if(request()->routeIs(...$rkbuRoutes)) is-open @endif">
                    <button class="nav-link nav-disclosure-toggle @if(request()->routeIs(...$rkbuRoutes)) is-active @endif" type="button" aria-expanded="{{ request()->routeIs(...$rkbuRoutes) ? 'true' : 'false' }}" aria-controls="rkbuPlanSubmenu"><svg><use href="#icon-compass"/></svg><span>Perencanaan RKBU</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                    <div class="nav-submenu" id="rkbuPlanSubmenu" @if(!request()->routeIs(...$rkbuRoutes)) hidden @endif>
                        <a class="nav-sublink @if(request()->routeIs('rkbu.pegawai.*')) is-active @endif" href="{{ route('rkbu.pegawai.index') }}">Pegawai</a>
                        <a class="nav-sublink @if(request()->routeIs('rkbu.barjas.*')) is-active @endif" href="{{ route('rkbu.barjas.index') }}">Barjas</a>
                        <a class="nav-sublink @if(request()->routeIs('rkbu.persediaan.*')) is-active @endif" href="{{ route('rkbu.persediaan.index') }}">Persediaan</a>
                        <a class="nav-sublink @if(request()->routeIs('rkbu.modal_alkes.*')) is-active @endif" href="{{ route('rkbu.modal_alkes.index') }}">Modal Alkes</a>
                        <a class="nav-sublink @if(request()->routeIs('rkbu.modal_kantor.*')) is-active @endif" href="{{ route('rkbu.modal_kantor.index') }}">Modal Kantor</a>
                    </div>
                </div>
            @endif
            @if($canViewSubordinateRkbu && Route::has('rkbu.pantauan.index'))
                @php($subordinateRkbuActive = request()->routeIs('rkbu.pantauan.index'))
                <div class="nav-disclosure {{ $subordinateRkbuActive ? 'is-open' : '' }}">
                    <button class="nav-link nav-disclosure-toggle {{ $subordinateRkbuActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $subordinateRkbuActive ? 'true' : 'false' }}" aria-controls="rkbuSubordinateSubmenu"><svg><use href="#icon-eye"/></svg><span>Pantauan RKBU Bawahan</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                    <div class="nav-submenu" id="rkbuSubordinateSubmenu" @if(!$subordinateRkbuActive) hidden @endif>
                        @foreach(['barjas' => 'Barjas', 'persediaan' => 'Persediaan', 'modal_alkes' => 'Modal Alkes', 'modal_kantor' => 'Modal Kantor', 'pegawai' => 'Pegawai'] as $module => $label)
                            <a class="nav-sublink @if($subordinateRkbuActive && request('module') === $module) is-active @endif" href="{{ route('rkbu.pantauan.index', $module) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
            @if($canManageUsulan && Route::has('usulan-belanja.index') && Route::has('usulan-belanja.create'))
                @php($usulanBelanjaActive = request()->routeIs('usulan-belanja.index', 'usulan-belanja.create', 'usulan-belanja.show'))
                <div class="nav-disclosure {{ $usulanBelanjaActive ? 'is-open' : '' }}">
                    <button class="nav-link nav-disclosure-toggle {{ $usulanBelanjaActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $usulanBelanjaActive ? 'true' : 'false' }}" aria-controls="usulanBelanjaSubmenu"><svg><use href="#icon-bag"/></svg><span>Usulan Belanja</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                    <div class="nav-submenu" id="usulanBelanjaSubmenu" @if(!$usulanBelanjaActive) hidden @endif>
                        <a class="nav-sublink @if(request()->routeIs('usulan-belanja.index')) is-active @endif" href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
                        <a class="nav-sublink @if(request()->routeIs('usulan-belanja.create')) is-active @endif" href="{{ route('usulan-belanja.create') }}">Buat Usulan</a>
                    </div>
                </div>
            @endif
            @if($canPlan && Route::has('perencanaan.tugas.index'))<a class="nav-link @if(request()->routeIs('perencanaan.tugas.*')) is-active @endif" href="{{ route('perencanaan.tugas.index') }}"><svg><use href="#icon-list-check"/></svg><span>Tugas Perencana</span></a>@endif
            @if($canPlan && Route::has('perencanaan.dokumen.index'))<a class="nav-link @if(request()->routeIs('perencanaan.dokumen.*')) is-active @endif" href="{{ route('perencanaan.dokumen.index') }}"><svg><use href="#icon-folder"/></svg><span>Dokumen Perencanaan</span></a>@endif
        </section>

        <section class="nav-group"><h2>Validasi</h2>
            @if($canValidateRkbu)<a class="nav-link @if(request()->routeIs('workflowapproval.index')) is-active @endif" href="{{ route('workflowapproval.index') }}"><svg><use href="#icon-clipboard-check"/></svg><span>Approval RKBU</span>@if(request()->routeIs('workflowapproval.index'))<span class="nav-link-tag">Aktif</span>@endif</a>@endif
            @if(($hasActiveWorkflowAssignment ?? false) && Route::has('workflowapproval.transfer-approval'))<a class="nav-link @if(request()->routeIs('workflowapproval.transfer-approval')) is-active @endif" href="{{ route('workflowapproval.transfer-approval') }}"><svg><use href="#icon-clipboard-check"/></svg><span>Approval Paket Pergeseran</span>@if(($rkbuTransferApprovalCount ?? 0) > 0)<span class="nav-link-tag">{{ $rkbuTransferApprovalCount }}</span>@endif</a>@endif
            @if($canValidateSpending && Route::has('usulan-belanja.validasi.index'))<a class="nav-link @if(request()->routeIs('usulan-belanja.validasi.*')) is-active @endif" href="{{ route('usulan-belanja.validasi.index') }}"><svg><use href="#icon-badge-check"/></svg><span>Approval Belanja</span></a>@endif
        </section>

        <section class="nav-group"><h2>Pelaporan</h2>
            @if(Route::has('pendapatan.index'))<a class="nav-link @if(request()->routeIs('pendapatan.*')) is-active @endif" href="{{ route('pendapatan.index') }}"><svg><use href="#icon-landmark"/></svg><span>Keuangan Rekapitulasi</span></a>@endif
            @if(Route::has('usulan-belanja.rekap') && ($isAdmin || $user->hasRole('Bendahara')))<a class="nav-link @if(request()->routeIs('usulan-belanja.rekap*')) is-active @endif" href="{{ route('usulan-belanja.rekap') }}"><svg><use href="#icon-file-spreadsheet"/></svg><span>Rekap Usulan Belanja</span></a>@endif
            @if($canAccessSpj && Route::has('usulan-belanja.spj.index'))
                @php($spjMenuActive = request()->routeIs('usulan-belanja.spj.*'))
                <div class="nav-disclosure {{ $spjMenuActive ? 'is-open' : '' }}">
                    <button class="nav-link nav-disclosure-toggle {{ $spjMenuActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $spjMenuActive ? 'true' : 'false' }}" aria-controls="dataSpjSubmenu"><svg><use href="#icon-receipt"/></svg><span>Data SPJ</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                    <div class="nav-submenu" id="dataSpjSubmenu" @if(!$spjMenuActive) hidden @endif>
                        <a class="nav-sublink @if(request()->routeIs('usulan-belanja.spj.index','usulan-belanja.spj.show','usulan-belanja.spj.report')) is-active @endif" href="{{ route('usulan-belanja.spj.index') }}">SPJ dari Usulan Belanja</a>
                        @if(Route::has('usulan-belanja.spj.providers'))<a class="nav-sublink @if(request()->routeIs('usulan-belanja.spj.providers')) is-active @endif" href="{{ route('usulan-belanja.spj.providers') }}">SPJ dari Penyedia</a>@endif
                    </div>
                </div>
            @endif
            @if(($isAdmin || $user->hasRole('PPK') || $user->hasRole('Admin Pengadaan') || $user->hasRole('Pendukung PPK') || $user->hasRole('Bendahara')) && Route::has('usulan-belanja.pengadaan.index'))
                @php($pengadaanMenuActive = request()->routeIs('usulan-belanja.pengadaan.*', 'perusahaans.*'))
                <div class="nav-disclosure {{ $pengadaanMenuActive ? 'is-open' : '' }}">
                    <button class="nav-link nav-disclosure-toggle {{ $pengadaanMenuActive ? 'is-active' : '' }}" type="button" aria-expanded="{{ $pengadaanMenuActive ? 'true' : 'false' }}" aria-controls="dataPengadaanSubmenu"><svg><use href="#icon-truck"/></svg><span>Data Pengadaan</span><svg class="disclosure-chevron"><use href="#icon-chevron-down"/></svg></button>
                    <div class="nav-submenu" id="dataPengadaanSubmenu" @if(!$pengadaanMenuActive) hidden @endif>
                        <a class="nav-sublink @if(request()->routeIs('usulan-belanja.pengadaan.index','usulan-belanja.pengadaan.show')) is-active @endif" href="{{ route('usulan-belanja.pengadaan.index') }}">Daftar Pengadaan</a>
                        @if($isAdmin && Route::has('usulan-belanja.pengadaan.assignments'))<a class="nav-sublink @if(request()->routeIs('usulan-belanja.pengadaan.assignments*')) is-active @endif" href="{{ route('usulan-belanja.pengadaan.assignments') }}">Penugasan Pendukung PPK</a>@endif
                        @if(Route::has('perusahaans.index'))<a class="nav-sublink @if(request()->routeIs('perusahaans.*')) is-active @endif" href="{{ route('perusahaans.index') }}">Data Perusahaan</a>@endif
                    </div>
                </div>
            @endif
        </section>
    </nav>

    <div class="sidebar-footer"><div class="sidebar-version"><span class="online-dot"></span><span>Si-Penguin</span><b>BLUD</b></div><a class="sidebar-user" href="{{ route('profile.edit') }}"><span class="sidebar-avatar">{{ mb_strtoupper(mb_substr(session('nama', 'P'), 0, 1)) }}</span><span class="sidebar-user-text"><strong>{{ session('nama', 'Pengguna') }}</strong><small>{{ session('nama_jabatan', 'Pengguna') }}</small></span><svg><use href="#icon-chevron-right"/></svg></a><form method="post" action="{{ route('logout') }}">@csrf<button class="sidebar-logout" type="submit"><svg><use href="#icon-logout"/></svg><span>Keluar</span></button></form></div>
</aside>
