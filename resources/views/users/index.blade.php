@extends('layouts.app')

@section('title', 'User | SimplePOS')
@section('page-heading', 'User')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Master data</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">User</h1>
                <p class="mt-1 text-sm text-[#53677d]">Kelola akun pengguna dan hak akses untuk operasional toko.</p>
            </div>

            <button
                type="button"
                id="btn-open-create-user"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
            >
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Tambah User</span>
            </button>
        </section>

        <section class="simplepos-dt-wrap rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-3 border-b border-[#e7edf3] pb-3">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Daftar User</h2>
            </div>

            <div class="overflow-x-auto">
                <table id="users-table" class="w-full">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Jumlah Transaksi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Modal Tambah / Edit User -->
    <div id="user-form-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="user-modal-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="user-form-modal"></div>

        <div class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-lg overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white shadow-xl sm:max-h-[calc(100dvh-2rem)]">
            <div class="sticky top-0 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <h2 id="user-modal-title" class="text-base font-semibold text-[#263e56]">Tambah User</h2>
                <button type="button" data-close-modal="user-form-modal" aria-label="Tutup modal" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    &times;
                </button>
            </div>

            <form id="user-form" action="{{ route('users.store') }}" method="POST" class="space-y-4 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="_method" id="user-form-method" value="POST">
                <input type="hidden" name="_edit_id" id="user-edit-id" value="{{ old('_edit_id') }}">

                <div>
                    <label for="user-username" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Username
                    </label>
                    <input
                        id="user-username"
                        name="username"
                        type="text"
                        required
                        value="{{ old('username') }}"
                        placeholder="Contoh: budi"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div>
                    <label for="user-email" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Email
                    </label>
                    <input
                        id="user-email"
                        name="email"
                        type="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="Contoh: kasir@simplepos.local"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div>
                    <label for="user-role" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Role
                    </label>
                    <select
                        id="user-role"
                        name="role"
                        required
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        <option value="">Pilih role</option>
                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role') === \App\Models\User::ROLE_ADMIN)>Super Admin</option>
                        <option value="{{ \App\Models\User::ROLE_MANAGER }}" @selected(old('role') === \App\Models\User::ROLE_MANAGER)>Manager</option>
                        <option value="{{ \App\Models\User::ROLE_CASHIER }}" @selected(old('role') === \App\Models\User::ROLE_CASHIER)>Kasir</option>
                    </select>
                </div>

                <div>
                    <label for="user-password" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Password <span id="user-password-hint" class="font-normal text-[#53677d]">(wajib diisi)</span>
                    </label>
                    <input
                        id="user-password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 6 karakter"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div>
                    <label for="user-password-confirmation" class="mb-1.5 block text-xs font-semibold text-[#344d65]">
                        Konfirmasi Password
                    </label>
                    <input
                        id="user-password-confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                </div>

                <div class="flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                    <button type="button" data-close-modal="user-form-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Batal
                    </button>
                    <button type="submit" id="user-submit-btn" class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] active:bg-[#102d4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus User -->
    <div id="user-delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="user-delete-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="user-delete-modal"></div>

        <div class="relative z-10 my-auto w-full max-w-lg rounded-lg border border-[#dbe3ec] bg-white p-5 shadow-xl sm:p-6">
            <h2 id="user-delete-title" class="text-base font-semibold text-[#263e56]">Hapus User</h2>
            <p class="mt-3 text-sm leading-6 text-[#53677d]">
                Apakah kamu yakin ingin menghapus user <strong id="delete-user-name" class="text-[#20354a]"></strong>?
            </p>

            <form id="user-delete-form" action="#" method="POST" class="mt-6 flex flex-col gap-2 border-t border-[#e7edf3] pt-5 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-close-modal="user-delete-modal" class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-md bg-[#b91c1c] px-4 text-xs font-semibold text-white transition-colors hover:bg-red-800 active:bg-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
@endsection

@php
    $roleLabels = [
        'admin' => 'Super Admin',
        'manager' => 'Manager',
        'cashier' => 'Kasir',
    ];
@endphp

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const storeUrl = @json(route('users.store'));
            const updateUrlTpl = @json(route('users.update', ':id'));
            const destroyUrlTpl = @json(route('users.destroy', ':id'));
            const currentUserId = @json((int) auth()->id());
            const roleLabels = @json($roleLabels);

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            new DataTable('#users-table', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: @json(route('users.index')),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                },
                order: [],
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    {
                        data: 'username',
                        name: 'username',
                        render: (data) => `<span class="font-semibold text-[#20354a]">${esc(data)}</span>`
                    },
                    {
                        data: 'email',
                        name: 'email',
                        render: (data) => `<span class="text-[#53677d]">${esc(data)}</span>`
                    },
                    {
                        data: 'role',
                        name: 'role',
                        render: (data) => {
                            const label = roleLabels[data] || data || '-';
                            const className = data === 'admin'
                                ? 'bg-[#e9f1f9] text-[#163a63]'
                                : data === 'manager'
                                    ? 'bg-amber-50 text-amber-800'
                                    : 'bg-slate-100 text-[#344d65]';
                            return `<span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold ${className}">${esc(label)}</span>`;
                        }
                    },
                    {
                        data: 'transaction_count',
                        name: 'transaction_count',
                        searchable: false,
                        render: (data) => `<span class="text-[#53677d]">${Number(data || 0).toLocaleString('id-ID')} transaksi</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (data, type, row) => {
                            const canDelete = Number(row.id) !== currentUserId;
                            const deleteBtn = canDelete
                                ? `<button type="button"
                                        class="btn-delete-user rounded-md border border-red-300 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50"
                                        data-id="${esc(row.id)}" data-username="${esc(row.username)}">Hapus</button>`
                                : '';

                            return `
                                <div class="inline-flex gap-2">
                                    <button type="button"
                                        class="btn-edit-user rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#53677d] hover:bg-[#f3f7fb]"
                                        data-id="${esc(row.id)}"
                                        data-username="${esc(row.username)}"
                                        data-email="${esc(row.email)}"
                                        data-role="${esc(row.role)}">Edit</button>
                                    ${deleteBtn}
                                </div>
                            `;
                        }
                    }
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ data)',
                    zeroRecords: 'Data tidak ditemukan',
                    emptyTable: 'Belum ada user',
                    processing: 'Memuat...',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            const formModal = document.getElementById('user-form-modal');
            const deleteModal = document.getElementById('user-delete-modal');
            const form = document.getElementById('user-form');
            const deleteForm = document.getElementById('user-delete-form');
            const modalTitle = document.getElementById('user-modal-title');
            const submitBtn = document.getElementById('user-submit-btn');
            const methodInput = document.getElementById('user-form-method');
            const editIdInput = document.getElementById('user-edit-id');
            const usernameInput = document.getElementById('user-username');
            const emailInput = document.getElementById('user-email');
            const roleInput = document.getElementById('user-role');
            const passwordInput = document.getElementById('user-password');
            const passwordConfirmInput = document.getElementById('user-password-confirmation');
            const passwordHint = document.getElementById('user-password-hint');
            const deleteNameText = document.getElementById('delete-user-name');

            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function setCreateMode() {
                modalTitle.textContent = 'Tambah User';
                submitBtn.textContent = 'Simpan';
                form.action = storeUrl;
                methodInput.value = 'POST';
                editIdInput.value = '';
                passwordInput.required = true;
                passwordHint.textContent = '(wajib diisi)';
            }

            function setEditMode(id) {
                modalTitle.textContent = 'Edit User';
                submitBtn.textContent = 'Simpan Perubahan';
                form.action = updateUrlTpl.replace(':id', id);
                methodInput.value = 'PUT';
                editIdInput.value = id;
                passwordInput.required = false;
                passwordHint.textContent = '(kosongkan jika tidak diubah)';
            }

            document.querySelectorAll('[data-close-modal]').forEach((el) => {
                el.addEventListener('click', () => closeModal(document.getElementById(el.dataset.closeModal)));
            });

            document.getElementById('btn-open-create-user')?.addEventListener('click', () => {
                setCreateMode();
                usernameInput.value = '';
                emailInput.value = '';
                roleInput.value = '';
                passwordInput.value = '';
                passwordConfirmInput.value = '';
                openModal(formModal);
                usernameInput.focus();
            });

            document.querySelector('#users-table tbody')?.addEventListener('click', (e) => {
                const editBtn = e.target.closest('.btn-edit-user');
                if (editBtn) {
                    setEditMode(editBtn.dataset.id);
                    usernameInput.value = editBtn.dataset.username || '';
                    emailInput.value = editBtn.dataset.email || '';
                    roleInput.value = editBtn.dataset.role || '';
                    passwordInput.value = '';
                    passwordConfirmInput.value = '';
                    openModal(formModal);
                    usernameInput.focus();
                    return;
                }

                const deleteBtn = e.target.closest('.btn-delete-user');
                if (deleteBtn) {
                    deleteForm.action = destroyUrlTpl.replace(':id', deleteBtn.dataset.id);
                    deleteNameText.textContent = deleteBtn.dataset.username || '';
                    openModal(deleteModal);
                }
            });

            // Jika validasi gagal, buka lagi modal dengan isian lama
            @if ($errors->any())
                const oldEditId = @json(old('_edit_id'));
                oldEditId ? setEditMode(oldEditId) : setCreateMode();
                openModal(formModal);
            @endif
        });
    </script>
@endpush
