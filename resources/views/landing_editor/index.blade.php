@extends('layouts.app')

@section('title', 'Landing Page Editor')
@section('page-title', 'Landing Page Editor')

@section('header-actions')
    <div class="flex items-center gap-2.5">
        <span id="unsavedBadge" class="hidden px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 inline-flex items-center gap-1.5">
            <i class="fas fa-circle text-[8px]"></i>
            <span>Belum Disimpan</span>
        </span>

        <button type="button" id="btnSaveAllChanges" onclick="submitMasterForm()" class="btn btn-primary px-5 py-2 rounded-xl font-bold inline-flex items-center gap-2 shadow-sm">
            <i class="fas fa-save"></i>
            <span>Save Changes</span>
        </button>
    </div>
@endsection

@section('content')
<form id="landingEditorMasterForm" action="{{ route('landing-editor.save-all') }}" method="POST" class="w-full">
    @csrf

    <div class="card w-full shadow-sm border border-gray-200 dark:border-gray-700">
        <!-- Navigation Tabs -->
        <div class="card-header bg-gray-50/70 dark:bg-gray-800/70 border-b border-gray-200 dark:border-gray-700 p-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-2.5 overflow-x-auto whitespace-nowrap p-1 no-scrollbar">
                    <button type="button" class="tab-btn active btn btn-primary px-5 py-2 text-sm font-bold rounded-xl shadow-md transition-all inline-flex items-center gap-2" data-tab="tab-top3">
                        <i class="fas fa-star"></i>
                        <span>Top 3 Galeri</span>
                    </button>
                    <button type="button" class="tab-btn btn btn-secondary px-5 py-2 text-sm font-bold rounded-xl transition-all inline-flex items-center gap-2" data-tab="tab-gallery">
                        <i class="fas fa-images"></i>
                        <span>Galeri Foto (<span id="galleryCountLabel">{{ count($galleryList) }}</span>)</span>
                    </button>
                    <button type="button" class="tab-btn btn btn-secondary px-5 py-2 text-sm font-bold rounded-xl transition-all inline-flex items-center gap-2" data-tab="tab-pricing">
                        <i class="fas fa-tags"></i>
                        <span>Harga Paket</span>
                    </button>
                    <button type="button" class="tab-btn btn btn-secondary px-5 py-2 text-sm font-bold rounded-xl transition-all inline-flex items-center gap-2" data-tab="tab-ftp">
                        <i class="fas fa-server"></i>
                        <span>Server {{ strtoupper($settings['ftp_protocol'] ?? 'FTP') }}</span>
                    </button>
                </div>

                <div class="flex items-center gap-2 px-2 text-xs text-gray-500 dark:text-gray-400">
                    <i class="fas fa-plug text-purple-500"></i>
                    <span>
                        {{ !empty($settings['ftp_host']) ? strtoupper($settings['ftp_protocol']) . ' • ' . $settings['ftp_host'] . ':' . $settings['ftp_port'] : 'FTP Belum Terhubung' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="card-body w-full">
            <!-- ==================== TAB 1: TOP 3 GALERI ==================== -->
            <div class="tab-content w-full" id="tab-top3">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach($top3List as $idx => $card)
                        @php
                            $filename = basename(str_replace('\\', '/', $card['image']));
                            $localFile = public_path('landing-assets/' . $filename);
                            $ver = file_exists($localFile) ? filemtime($localFile) : time();
                            $previewUrl = asset('landing-assets/' . $filename) . '?v=' . $ver;
                        @endphp
                        <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden bg-gray-50/60 dark:bg-gray-900/40 flex flex-col">
                            <div class="h-48 bg-gray-200 dark:bg-gray-700 relative overflow-hidden">
                                <img src="{{ $previewUrl }}"
                                     id="top3_preview_{{ $idx }}"
                                     alt="{{ $card['title'] }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.src='{{ asset('logo-dthree.png') }}'">
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-md bg-black/70 text-white text-xs font-bold">
                                    Kartu #{{ $idx + 1 }}
                                </span>
                            </div>
                            <div class="p-4 space-y-3">
                                <div>
                                    <label class="form-label text-xs font-bold">Foto</label>
                                    <select name="top3[{{ $idx }}][image]"
                                            onchange="updateTop3Preview({{ $idx }}, this.value); markDirty();"
                                            class="form-control text-xs font-semibold top3-select">
                                        @foreach($availableAssetImages as $imgOpt)
                                            <option value="{{ $imgOpt }}" {{ $card['image'] === $imgOpt ? 'selected' : '' }}>
                                                {{ basename($imgOpt) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label text-xs font-bold">Judul Kategori</label>
                                    <input type="text"
                                           name="top3[{{ $idx }}][title]"
                                           value="{{ $card['title'] }}"
                                           oninput="markDirty()"
                                           class="form-control text-sm font-bold"
                                           required>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- ==================== TAB 2: GALERI FOTO ==================== -->
            <div class="tab-content hidden w-full" id="tab-gallery">
                <!-- Stage Upload Bar (Cache first before Save Changes) -->
                <div class="p-4 mb-6 rounded-xl border border-dashed border-blue-300 dark:border-blue-700 bg-blue-50/40 dark:bg-blue-900/15">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="form-label text-xs font-bold">
                                <i class="fas fa-image text-blue-500"></i> Pilih Foto Baru
                            </label>
                            <input type="file" id="stagePhotoInput" accept=".jpg,.jpeg,.png,.webp" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs font-bold">Nama File (Opsional)</label>
                            <input type="text" id="stagePhotoName" placeholder="Otomatis: Galeri8.jpg" class="form-control text-xs">
                        </div>
                        <div>
                            <button type="button" id="btnStageUpload" onclick="stageUploadPhoto()" class="w-full btn btn-primary py-2.5 px-4 rounded-xl font-bold text-xs inline-flex items-center justify-center gap-2">
                                <i class="fas fa-plus"></i>
                                <span>Tambah ke Draft Galeri</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Gallery Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4" id="galleryGrid">
                    @foreach($galleryList as $gIdx => $imgPath)
                        @php
                            $gFile = basename(str_replace('\\', '/', $imgPath));
                            $localGFile = public_path('landing-assets/' . $gFile);
                            $gVer = file_exists($localGFile) ? filemtime($localGFile) : time();
                            $gUrl = asset('landing-assets/' . $gFile) . '?v=' . $gVer;
                        @endphp
                        <div class="gallery-item group border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden bg-white dark:bg-gray-800 shadow-sm flex flex-col">
                            <input type="hidden" name="images[]" value="{{ $imgPath }}">
                            <div class="h-40 bg-gray-100 dark:bg-gray-700 relative overflow-hidden">
                                <img src="{{ $gUrl }}"
                                     alt="{{ $imgPath }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.src='{{ asset('logo-dthree.png') }}'">
                                <span class="gallery-index-badge absolute top-2 left-2 px-2 py-0.5 rounded bg-black/70 text-white text-[10px] font-bold">
                                    #{{ $gIdx + 1 }}
                                </span>
                            </div>
                            <div class="p-2.5 flex items-center justify-between gap-1 bg-gray-50 dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                                <span class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300 truncate" title="{{ $imgPath }}">
                                    {{ $gFile }}
                                </span>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="moveGalleryItem(this, -1)" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 text-xs" title="Geser Kiri">
                                        <i class="fas fa-arrow-left"></i>
                                    </button>
                                    <button type="button" onclick="moveGalleryItem(this, 1)" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 text-xs" title="Geser Kanan">
                                        <i class="fas fa-arrow-right"></i>
                                    </button>
                                    <button type="button" onclick="removeGalleryCard(this)" class="p-1.5 rounded hover:bg-red-100 dark:hover:bg-red-900/40 text-red-500 text-xs" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- ==================== TAB 3: HARGA PAKET (PRICE SYNCER) ==================== -->
            <div class="tab-content hidden w-full" id="tab-pricing">
                <div class="table-responsive w-full">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Nama Paket</th>
                                <th>Harga (Rp)</th>
                                <th class="text-center" style="width: 140px;">Maks. Orang</th>
                                <th>Ringkasan Fitur</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($packages as $pkg)
                                @php $feat = $pkg->features; @endphp
                                <tr>
                                    <td>
                                        <span class="category-badge px-2.5 py-1 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded text-xs font-bold">
                                            {{ $pkg->category_label }}
                                        </span>
                                    </td>
                                    <td class="font-bold text-gray-800 dark:text-gray-100">
                                        {{ $pkg->landing_name ?: $pkg->name }}
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-gray-400">Rp</span>
                                            <input type="number"
                                                   name="packages[{{ $pkg->id }}][price]"
                                                   value="{{ (int) $pkg->price }}"
                                                   min="0"
                                                   step="1000"
                                                   oninput="markDirty()"
                                                   class="form-control font-bold text-blue-600 dark:text-blue-400"
                                                   style="max-width: 170px; padding: 6px 10px;"
                                                   required>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <input type="number"
                                               name="packages[{{ $pkg->id }}][max_people]"
                                               value="{{ $pkg->max_people }}"
                                               min="1"
                                               placeholder="∞"
                                               oninput="markDirty()"
                                               class="form-control text-center font-semibold mx-auto"
                                               style="max-width: 90px; padding: 6px 10px;">
                                    </td>
                                    <td class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $feat['bg'] ?? '-' }} • {{ $feat['pose'] ?? '-' }} • {{ $feat['print'] ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ==================== TAB 4: SERVER FTP / FTPS / SFTP ==================== -->
            <div class="tab-content hidden w-full" id="tab-ftp">
                <div class="max-w-2xl space-y-4">
                    <div>
                        <label class="form-label text-xs font-bold uppercase tracking-wider">Protokol Transfer (Wajib)</label>
                        <input type="hidden" name="ftp_protocol" id="inline_ftp_protocol" value="{{ $settings['ftp_protocol'] ?? 'ftp' }}">
                        <div class="grid grid-cols-3 gap-2 p-1.5 bg-gray-100 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
                            <button type="button" onclick="selectProtocol('ftp'); markDirty();" data-proto-btn="ftp" class="proto-toggle-btn py-2.5 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-2 transition-all">
                                <i class="fas fa-network-wired"></i>
                                <span>FTP</span>
                            </button>
                            <button type="button" onclick="selectProtocol('ftps'); markDirty();" data-proto-btn="ftps" class="proto-toggle-btn py-2.5 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-2 transition-all">
                                <i class="fas fa-shield-alt"></i>
                                <span>FTPS</span>
                            </button>
                            <button type="button" onclick="selectProtocol('sftp'); markDirty();" data-proto-btn="sftp" class="proto-toggle-btn py-2.5 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-2 transition-all">
                                <i class="fas fa-lock"></i>
                                <span>SFTP</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="form-label text-xs font-bold">Host Server *</label>
                            <input type="text" name="ftp_host" id="inline_ftp_host" value="{{ $settings['ftp_host'] }}" placeholder="ftp.dthreestudio.net" class="form-control" oninput="syncField('ftp_host', this.value); markDirty();" required>
                        </div>
                        <div>
                            <label class="form-label text-xs font-bold">Port *</label>
                            <input type="number" name="ftp_port" id="inline_ftp_port" value="{{ $settings['ftp_port'] }}" placeholder="21" class="form-control font-bold" oninput="syncField('ftp_port', this.value); markDirty();" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label text-xs font-bold">Username *</label>
                            <input type="text" name="ftp_username" id="inline_ftp_username" value="{{ $settings['ftp_username'] }}" placeholder="Username FTP/SFTP" class="form-control" oninput="syncField('ftp_username', this.value); markDirty();" required>
                        </div>
                        <div>
                            <label class="form-label text-xs font-bold">Password {{ $settings['ftp_has_password'] ? '(Tersimpan)' : '*' }}</label>
                            <input type="password" name="ftp_password" id="inline_ftp_password" placeholder="{{ $settings['ftp_has_password'] ? '•••••••• (Kosongkan jika tetap)' : 'Password wajib diisi' }}" class="form-control" oninput="syncField('ftp_password', this.value); markDirty();" {{ $settings['ftp_has_password'] ? '' : 'required' }}>
                        </div>
                    </div>

                    <div>
                        <label class="form-label text-xs font-bold">Remote Folder Landing Page *</label>
                        <input type="text" name="ftp_root" id="inline_ftp_root" value="{{ $settings['ftp_root'] }}" placeholder="/public_html" class="form-control font-mono text-sm" oninput="syncField('ftp_root', this.value); markDirty();" required>
                    </div>

                    <div id="inline_passive_wrap" class="pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600 dark:text-gray-300 cursor-pointer">
                            <input type="checkbox" name="ftp_passive" id="inline_ftp_passive" value="1" {{ $settings['ftp_passive'] === '1' ? 'checked' : '' }} class="rounded text-purple-600" onchange="syncCheckbox('ftp_passive', this.checked); markDirty();">
                            <span>Gunakan Passive Mode</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- ==================== MODAL WAJIB LOGIN FTP & TARIK ASSET ==================== -->
<div id="ftpSetupModal" class="modal" data-mandatory="1">
    <div class="modal-content !rounded-2xl !border-0 shadow-2xl" style="max-width: 540px; width: 92%;">
        <form action="{{ route('landing-editor.settings.update') }}" method="POST" id="modalFtpForm" onsubmit="return handleFtpLoginAndPull(event)">
            @csrf
            @method('PUT')
            <div class="modal-header bg-gray-50 dark:bg-gray-800">
                <div class="flex items-center gap-2.5">
                    <i class="fas fa-server text-purple-600 dark:text-purple-400 text-lg"></i>
                    <div>
                        <h3 class="text-base font-extrabold text-gray-900 dark:text-gray-100 m-0">
                            Login Server FTP & Tarik Asset (Wajib)
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 m-0">
                            Login FTP &rarr; Cek Status &rarr; Cek File &rarr; Download &amp; Deliver Asset
                        </p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300">
                    Wajib Login
                </span>
            </div>

            <div class="modal-body space-y-4">
                <!-- Error Alert Box inside Modal -->
                <div id="ftpModalErrorBox" class="hidden p-3 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-xs font-semibold">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-exclamation-triangle mt-0.5 text-red-500"></i>
                        <span id="ftpModalErrorText">Gagal memverifikasi koneksi FTP.</span>
                    </div>
                </div>

                <!-- 4-Step Verification & Asset Pull Progress Box -->
                <div id="ftpPullProgressBox" class="hidden p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/70 border border-gray-200 dark:border-gray-700 space-y-2 text-xs">
                    <div class="font-bold text-gray-700 dark:text-gray-200 mb-1 flex items-center gap-1.5">
                        <i class="fas fa-sync-alt fa-spin text-purple-600" id="ftpProgressHeaderIcon"></i>
                        <span id="ftpProgressHeaderTitle">Memproses Koneksi & Sinkronisasi Asset...</span>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400" id="ftpStep1">
                            <i class="fas fa-circle-notch text-[11px] w-4 text-center" id="ftpStep1Icon"></i>
                            <span>1. Login FTP/FTPS/SFTP &amp; Cek Status Login</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400" id="ftpStep2">
                            <i class="fas fa-circle text-[9px] w-4 text-center" id="ftpStep2Icon"></i>
                            <span>2. Cek Ketersediaan File (<code class="text-[10px]">index.html</code>, <code class="text-[10px]">script.js</code>, &amp; <code class="text-[10px]">asset/*</code>)</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400" id="ftpStep3">
                            <i class="fas fa-circle text-[9px] w-4 text-center" id="ftpStep3Icon"></i>
                            <span>3. Download Asset dari Server ke POS</span>
                        </div>
                        <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400" id="ftpStep4">
                            <i class="fas fa-circle text-[9px] w-4 text-center" id="ftpStep4Icon"></i>
                            <span>4. Deliver Asset ke Halaman Editor Admin</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="form-label text-xs font-bold uppercase">Protokol</label>
                    <input type="hidden" name="ftp_protocol" id="modal_ftp_protocol" value="{{ $settings['ftp_protocol'] ?? 'ftp' }}">
                    <div class="grid grid-cols-3 gap-2 p-1.5 bg-gray-100 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
                        <button type="button" onclick="selectProtocol('ftp')" data-proto-btn="ftp" class="proto-toggle-btn py-2 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-network-wired"></i>
                            <span>FTP</span>
                        </button>
                        <button type="button" onclick="selectProtocol('ftps')" data-proto-btn="ftps" class="proto-toggle-btn py-2 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-shield-alt"></i>
                            <span>FTPS</span>
                        </button>
                        <button type="button" onclick="selectProtocol('sftp')" data-proto-btn="sftp" class="proto-toggle-btn py-2 px-3 rounded-lg font-extrabold text-xs inline-flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-lock"></i>
                            <span>SFTP</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="form-label text-xs font-bold">Host *</label>
                        <input type="text" name="ftp_host" id="modal_ftp_host" value="{{ $settings['ftp_host'] }}" placeholder="ftp.dthreestudio.net" class="form-control text-sm" oninput="syncField('ftp_host', this.value)" required>
                    </div>
                    <div>
                        <label class="form-label text-xs font-bold">Port *</label>
                        <input type="number" name="ftp_port" id="modal_ftp_port" value="{{ $settings['ftp_port'] }}" placeholder="21" class="form-control text-sm font-bold text-center" oninput="syncField('ftp_port', this.value)" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label text-xs font-bold">Username *</label>
                        <input type="text" name="ftp_username" id="modal_ftp_username" value="{{ $settings['ftp_username'] }}" placeholder="Username" class="form-control text-sm" oninput="syncField('ftp_username', this.value)" required>
                    </div>
                    <div>
                        <label class="form-label text-xs font-bold">Password {{ $settings['ftp_has_password'] ? '(Tersimpan)' : '*' }}</label>
                        <input type="password" name="ftp_password" id="modal_ftp_password" placeholder="{{ $settings['ftp_has_password'] ? '•••••••• (Kosongkan jika tetap)' : 'Password' }}" class="form-control text-sm" oninput="syncField('ftp_password', this.value)" {{ $settings['ftp_has_password'] ? '' : 'required' }}>
                    </div>
                </div>

                <div>
                    <label class="form-label text-xs font-bold">Remote Root Folder *</label>
                    <input type="text" name="ftp_root" id="modal_ftp_root" value="{{ $settings['ftp_root'] }}" placeholder="/public_html" class="form-control text-xs font-mono" oninput="syncField('ftp_root', this.value)" required>
                </div>

                <div id="modal_passive_wrap">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="ftp_passive" id="modal_ftp_passive" value="1" {{ $settings['ftp_passive'] === '1' ? 'checked' : '' }} class="rounded text-purple-600" onchange="syncCheckbox('ftp_passive', this.checked)">
                        <span>Passive Mode</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer bg-gray-50 dark:bg-gray-800 flex justify-between items-center">
                <a href="{{ route('dashboard') }}" id="btnCancelToDashboard" class="btn btn-secondary px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
                <button type="submit" id="btnSubmitFtpLogin" class="btn btn-primary px-6 py-2 rounded-xl text-xs font-extrabold inline-flex items-center gap-2 shadow-md">
                    <i class="fas fa-cloud-download-alt"></i>
                    <span id="btnSubmitFtpLoginText">Login &amp; Ambil Asset</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .hidden { display: none !important; }
    .proto-toggle-btn {
        background: transparent;
        color: #64748b;
        border: 1px solid transparent;
        cursor: pointer;
    }
    .proto-toggle-btn.active-proto {
        background: #7c3aed !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(124, 58, 237, 0.35);
    }
    .dark-mode .proto-toggle-btn {
        color: #94a3b8;
    }
</style>
@endpush

@push('scripts')
<script>
    let hasUnsavedChanges = false;
    let isSubmittingForm = false;

    // Never allow dismissing ftpSetupModal via backdrop click or Escape key
    document.addEventListener('click', function(e) {
        const ftpModal = document.getElementById('ftpSetupModal');
        if (ftpModal && ftpModal.classList.contains('open') && e.target === ftpModal) {
            e.stopImmediatePropagation();
            e.preventDefault();
            ftpModal.classList.add('open');
        }
    }, true);

    document.addEventListener('keydown', function(e) {
        const ftpModal = document.getElementById('ftpSetupModal');
        if (ftpModal && ftpModal.classList.contains('open') && e.key === 'Escape') {
            e.stopImmediatePropagation();
            e.preventDefault();
        }
    }, true);

    function setStepState(stepNum, state, customText = null) {
        const row = document.getElementById('ftpStep' + stepNum);
        const icon = document.getElementById('ftpStep' + stepNum + 'Icon');
        if (!row || !icon) return;

        if (customText) {
            const span = row.querySelector('span');
            if (span) span.textContent = customText;
        }

        row.className = 'flex items-center gap-2 font-semibold ';
        if (state === 'active') {
            row.className += 'text-purple-600 dark:text-purple-400';
            icon.className = 'fas fa-spinner fa-spin text-xs w-4 text-center';
        } else if (state === 'done') {
            row.className += 'text-green-600 dark:text-green-400';
            icon.className = 'fas fa-check-circle text-xs w-4 text-center';
        } else if (state === 'error') {
            row.className += 'text-red-600 dark:text-red-400';
            icon.className = 'fas fa-times-circle text-xs w-4 text-center';
        } else {
            row.className = 'flex items-center gap-2 text-gray-500 dark:text-gray-400';
            icon.className = 'fas fa-circle text-[9px] w-4 text-center';
        }
    }

    async function handleFtpLoginAndPull(e) {
        e.preventDefault();

        const form = document.getElementById('modalFtpForm');
        const btn = document.getElementById('btnSubmitFtpLogin');
        const btnText = document.getElementById('btnSubmitFtpLoginText');
        const cancelBtn = document.getElementById('btnCancelToDashboard');
        const errBox = document.getElementById('ftpModalErrorBox');
        const errText = document.getElementById('ftpModalErrorText');
        const progressBox = document.getElementById('ftpPullProgressBox');
        const headerIcon = document.getElementById('ftpProgressHeaderIcon');
        const headerTitle = document.getElementById('ftpProgressHeaderTitle');

        if (errBox) errBox.classList.add('hidden');
        if (progressBox) progressBox.classList.remove('hidden');

        headerIcon.className = 'fas fa-sync-alt fa-spin text-purple-600';
        headerTitle.textContent = 'Memproses Login FTP & Mengunduh Asset...';

        setStepState(1, 'active', '1. Mengecek Login FTP/FTPS/SFTP & Status Koneksi...');
        setStepState(2, 'pending', '2. Cek Ketersediaan File (index.html, script.js, & asset/*)');
        setStepState(3, 'pending', '3. Download Asset dari Server ke POS');
        setStepState(4, 'pending', '4. Deliver Asset ke Halaman Editor Admin');

        btn.disabled = true;
        if (cancelBtn) cancelBtn.style.pointerEvents = 'none';
        btnText.textContent = 'Memverifikasi & Mengunduh...';

        // Animate intermediate step transitions while request runs
        const stepTimer1 = setTimeout(() => {
            setStepState(1, 'done', '1. Menghubungi Server FTP/FTPS/SFTP...');
            setStepState(2, 'active', '2. Mengecek Ketersediaan File (index.html, script.js, & asset/*)...');
        }, 700);

        const stepTimer2 = setTimeout(() => {
            setStepState(2, 'done', '2. File Ditemukan, Memeriksa Daftar Asset...');
            setStepState(3, 'active', '3. Mengunduh Asset dari Server ke Server POS...');
        }, 1600);

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            clearTimeout(stepTimer1);
            clearTimeout(stepTimer2);

            const rawText = await response.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (jsonErr) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = rawText;
                const cleanError = tempDiv.textContent.replace(/\s+/g, ' ').trim();
                throw new Error(cleanError ? `Server Error: ${cleanError}` : 'Respon server tidak valid atau terjadi error PHP.');
            }

            if (!response.ok || !data.success) {
                let errorMsg = data.message || 'Gagal login atau mengambil asset dari server FTP.';
                if (data.errors) {
                    const firstErr = Object.values(data.errors)[0];
                    if (Array.isArray(firstErr) && firstErr.length > 0) {
                        errorMsg = firstErr[0];
                    }
                }
                throw new Error(errorMsg);
            }

            const downloadedCount = Array.isArray(data.downloaded_files) ? data.downloaded_files.length : 0;
            const assetCount = data.downloaded_asset_count ?? 0;

            setStepState(1, 'done', `1. Login ${data.protocol || 'FTP'} Berhasil (${data.host}:${data.port})`);
            setStepState(2, 'done', `2. Ketersediaan File Valid (index.html, script.js & ${assetCount} asset)`);
            setStepState(3, 'done', `3. ${downloadedCount} File & Asset Didownload ke Server POS`);
            setStepState(4, 'done', '4. Mengirimkan (Deliver) Asset ke Halaman Editor Admin...');

            headerIcon.className = 'fas fa-check-circle text-green-600';
            headerTitle.textContent = 'Berhasil! Membuka Editor...';

            isSubmittingForm = true;
            hasUnsavedChanges = false;

            setTimeout(() => {
                window.location.href = "{{ Route::has('landing-editor.index') ? route('landing-editor.index') : url('/landing-editor') }}";
            }, 600);
        } catch (err) {
            clearTimeout(stepTimer1);
            clearTimeout(stepTimer2);

            const msg = err.message || 'Gagal memverifikasi koneksi FTP.';
            headerIcon.className = 'fas fa-times-circle text-red-600';
            headerTitle.textContent = 'Verifikasi / Pengunduhan Gagal';

            if (msg.toLowerCase().includes('tidak ditemukan') || msg.toLowerCase().includes('index.html')) {
                setStepState(1, 'done', '1. Login FTP/FTPS/SFTP Berhasil');
                setStepState(2, 'error', '2. File yang diminta tidak ditemukan di folder tujuan');
            } else {
                setStepState(1, 'error', '1. Gagal Login / Terhubung ke Server FTP');
            }

            if (errBox && errText) {
                errText.textContent = msg;
                errBox.classList.remove('hidden');
            }

            btn.disabled = false;
            if (cancelBtn) cancelBtn.style.pointerEvents = 'auto';
            btnText.textContent = 'Coba Login & Ambil Asset Lagi';
        }

        return false;
    }

    // Tab Navigation
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.getAttribute('data-tab');
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('active', 'btn-primary', 'shadow-md');
                b.classList.add('btn-secondary');
            });
            btn.classList.add('active', 'btn-primary', 'shadow-md');
            btn.classList.remove('btn-secondary');

            document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
            const target = document.getElementById(tabId);
            if (target) target.classList.remove('hidden');
        });
    });

    function markDirty() {
        hasUnsavedChanges = true;
        const badge = document.getElementById('unsavedBadge');
        if (badge) badge.classList.remove('hidden');
    }

    function submitMasterForm() {
        const host = document.getElementById('inline_ftp_host').value.trim();
        const user = document.getElementById('inline_ftp_username').value.trim();
        if (!host || !user) {
            openModal('ftpSetupModal');
            alert('Konfigurasi FTP / FTPS / SFTP wajib diisi terlebih dahulu.');
            return;
        }
        isSubmittingForm = true;
        hasUnsavedChanges = false;
        document.getElementById('landingEditorMasterForm').submit();
    }

    // Intercept sidebar & menu navigation if there are unsaved changes
    document.addEventListener('click', function(e) {
        if (!hasUnsavedChanges || isSubmittingForm) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

        const proceed = window.confirm('Perubahan belum disimpan (Save Changes). Jika Anda pindah menu sekarang, seluruh progress perubahan akan hilang. Lanjutkan pindah menu?');
        if (!proceed) {
            e.preventDefault();
            e.stopPropagation();
        } else {
            hasUnsavedChanges = false;
        }
    }, true);

    window.addEventListener('beforeunload', function(e) {
        if (hasUnsavedChanges && !isSubmittingForm) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    function selectProtocol(proto) {
        const cleanProto = ['ftp', 'ftps', 'sftp'].includes(proto) ? proto : 'ftp';
        const inlineInput = document.getElementById('inline_ftp_protocol');
        const modalInput = document.getElementById('modal_ftp_protocol');
        if (inlineInput) inlineInput.value = cleanProto;
        if (modalInput) modalInput.value = cleanProto;

        document.querySelectorAll('.proto-toggle-btn').forEach(btn => {
            if (btn.getAttribute('data-proto-btn') === cleanProto) {
                btn.classList.add('active-proto');
            } else {
                btn.classList.remove('active-proto');
            }
        });

        const inlinePort = document.getElementById('inline_ftp_port');
        const modalPort = document.getElementById('modal_ftp_port');
        const currentPort = inlinePort ? inlinePort.value.trim() : '21';

        if (cleanProto === 'sftp' && (currentPort === '' || currentPort === '21')) {
            if (inlinePort) inlinePort.value = '22';
            if (modalPort) modalPort.value = '22';
        } else if ((cleanProto === 'ftp' || cleanProto === 'ftps') && (currentPort === '' || currentPort === '22')) {
            if (inlinePort) inlinePort.value = '21';
            if (modalPort) modalPort.value = '21';
        }

        const inlinePassive = document.getElementById('inline_passive_wrap');
        const modalPassive = document.getElementById('modal_passive_wrap');
        if (inlinePassive) inlinePassive.style.display = cleanProto === 'sftp' ? 'none' : 'block';
        if (modalPassive) modalPassive.style.display = cleanProto === 'sftp' ? 'none' : 'block';
    }

    function syncField(field, value) {
        const inlineEl = document.getElementById('inline_' + field);
        const modalEl = document.getElementById('modal_' + field);
        if (inlineEl && inlineEl.value !== value) inlineEl.value = value;
        if (modalEl && modalEl.value !== value) modalEl.value = value;
    }

    function syncCheckbox(field, checked) {
        const inlineEl = document.getElementById('inline_' + field);
        const modalEl = document.getElementById('modal_' + field);
        if (inlineEl) inlineEl.checked = checked;
        if (modalEl) modalEl.checked = checked;
    }

    function updateTop3Preview(idx, val) {
        if (!val) return;
        const filename = val.split('/').pop().split('\\').pop();
        const imgEl = document.getElementById('top3_preview_' + idx);
        if (imgEl) {
            imgEl.src = "{{ asset('landing-assets') }}/" + filename + "?v=" + Date.now();
        }
    }

    function refreshGalleryBadges() {
        const grid = document.getElementById('galleryGrid');
        if (!grid) return;
        const items = grid.querySelectorAll('.gallery-item');
        items.forEach((card, i) => {
            const badge = card.querySelector('.gallery-index-badge');
            if (badge) badge.textContent = '#' + (i + 1);
        });
        const countLabel = document.getElementById('galleryCountLabel');
        if (countLabel) countLabel.textContent = items.length;
    }

    function moveGalleryItem(btn, direction) {
        const card = btn.closest('.gallery-item');
        const grid = document.getElementById('galleryGrid');
        if (!card || !grid) return;

        if (direction === -1 && card.previousElementSibling) {
            grid.insertBefore(card, card.previousElementSibling);
            markDirty();
        } else if (direction === 1 && card.nextElementSibling) {
            grid.insertBefore(card.nextElementSibling, card);
            markDirty();
        }
        refreshGalleryBadges();
    }

    function removeGalleryCard(btn) {
        const grid = document.getElementById('galleryGrid');
        if (grid && grid.querySelectorAll('.gallery-item').length <= 1) {
            alert('Minimal harus ada 1 foto di galeri.');
            return;
        }
        const card = btn.closest('.gallery-item');
        if (card) {
            card.remove();
            refreshGalleryBadges();
            markDirty();
        }
    }

    async function stageUploadPhoto() {
        const fileInput = document.getElementById('stagePhotoInput');
        const nameInput = document.getElementById('stagePhotoName');
        const btn = document.getElementById('btnStageUpload');

        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert('Pilih file foto terlebih dahulu.');
            return;
        }

        const formData = new FormData();
        formData.append('photo', fileInput.files[0]);
        if (nameInput && nameInput.value.trim() !== '') {
            formData.append('custom_name', nameInput.value.trim());
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Memuat...</span>';

        try {
            const stageUrl = "{{ Route::has('landing-editor.gallery.stage') ? route('landing-editor.gallery.stage') : url('/landing-editor/gallery/stage-upload') }}";
            const response = await fetch(stageUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const rawText = await response.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (jsonErr) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = rawText;
                const cleanError = tempDiv.textContent.replace(/\s+/g, ' ').trim();
                throw new Error(cleanError ? `Server Error: ${cleanError}` : 'Ukuran file foto melebihi batas server atau respon tidak valid.');
            }

            if (!response.ok || !data.success) {
                let errorMsg = data.message || 'Gagal mengunggah foto.';
                if (data.errors) {
                    const firstErr = Object.values(data.errors)[0];
                    if (Array.isArray(firstErr) && firstErr.length > 0) {
                        errorMsg = firstErr[0];
                    }
                }
                throw new Error(errorMsg);
            }

            // Append card to Gallery Grid draft
            const grid = document.getElementById('galleryGrid');
            const card = document.createElement('div');
            card.className = 'gallery-item group border border-blue-400 dark:border-blue-500 rounded-xl overflow-hidden bg-white dark:bg-gray-800 shadow-sm flex flex-col';
            card.innerHTML = `
                <input type="hidden" name="images[]" value="${data.path}">
                <input type="hidden" name="staged_uploads[]" value="${data.path}">
                <div class="h-40 bg-gray-100 dark:bg-gray-700 relative overflow-hidden">
                    <img src="${data.preview_url}" alt="${data.path}" class="w-full h-full object-cover">
                    <span class="gallery-index-badge absolute top-2 left-2 px-2 py-0.5 rounded bg-blue-600 text-white text-[10px] font-bold">#New</span>
                </div>
                <div class="p-2.5 flex items-center justify-between gap-1 bg-gray-50 dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                    <span class="text-xs font-mono font-bold text-gray-600 dark:text-gray-300 truncate" title="${data.path}">${data.filename}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick="moveGalleryItem(this, -1)" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 text-xs"><i class="fas fa-arrow-left"></i></button>
                        <button type="button" onclick="moveGalleryItem(this, 1)" class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 text-xs"><i class="fas fa-arrow-right"></i></button>
                        <button type="button" onclick="removeGalleryCard(this)" class="p-1.5 rounded hover:bg-red-100 dark:hover:bg-red-900/40 text-red-500 text-xs"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
            grid.appendChild(card);

            // Also add to Top 3 dropdowns
            document.querySelectorAll('.top3-select').forEach(sel => {
                const opt = document.createElement('option');
                opt.value = data.path;
                opt.textContent = data.filename;
                sel.appendChild(opt);
            });

            fileInput.value = '';
            if (nameInput) nameInput.value = '';
            refreshGalleryBadges();
            markDirty();
        } catch (err) {
            alert(err.message || 'Gagal menambahkan foto ke draft.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        selectProtocol("{{ $settings['ftp_protocol'] ?? 'ftp' }}");

        @if(!$settings['is_ftp_configured'] || !session('skip_ftp_modal'))
            openModal('ftpSetupModal');
        @endif
    });
</script>
@endpush
