@extends('admin.template')

@section('title', 'Data Users')

@section('page-title', 'Data Users')

@section('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection

@section('content')

<div id="toastBox" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1100; margin-top: 70px;"></div>

<div class="container-fluid">

    <div class="d-flex justify-content-end mb-3">
        <button type="button" id="btnAdd" class="btn btn-primary">Tambah User</button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table id="usersTable" class="table table-bordered table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="formError" class="alert alert-danger d-none" style="white-space: pre-line;"></div>

                <input type="hidden" id="userId">

                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" id="name" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" id="email" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" class="form-control">
                    <div class="form-text" id="passwordHelp"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" id="phone" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea id="address" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select id="role" class="form-select">
                        <option value="">Pilih Role</option>
                        <option value="admin">admin</option>
                        <option value="user">user</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" id="btnSave" class="btn btn-primary">Save changes</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>

<script>
    const API_URL = '{{ url('/api') }}';
    const API_TOKEN = @json($token);

    const userModal = new bootstrap.Modal(document.getElementById('userModal'));

    function esc(text) {
        return $('<div>').text(text ?? '').html();
    }

    function api(method, path, data = null) {
        return $.ajax({
            url: API_URL + path,
            method: method,
            data: data ? JSON.stringify(data) : null,
            contentType: 'application/json',
            dataType: 'json',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + API_TOKEN,
            },
        });
    }

    function errorText(xhr) {
        const res = xhr.responseJSON;
        if (res && res.errors) return Object.values(res.errors).flat().join('\n');
        if (res && res.message) return res.message;
        return 'Terjadi kesalahan pada server.';
    }

    function handleError(xhr) {
        if (xhr.status === 401) {
            toast('Sesi API habis, silakan login ulang.', 'danger');
            setTimeout(() => location.href = '{{ route('admin.login') }}', 1500);
            return;
        }
        toast(errorText(xhr), 'danger');
    }

    function toast(message, type = 'success') {
        const icon = type === 'success' ? '✓' : '✕';
        const $t = $(`
            <div class="toast align-items-center text-white bg-${type} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${icon}&nbsp; ${esc(message)}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>`);
        $('#toastBox').append($t);
        $t[0].addEventListener('hidden.bs.toast', () => $t.remove());
        new bootstrap.Toast($t[0], { delay: 3000 }).show();
    }

    const textCol = (field) => ({
        data: field,
        defaultContent: '',
        render: (d, type) => type === 'display' ? esc(d) : (d ?? ''),
    });

    const table = new DataTable('#usersTable', {
        data: [],
        columns: [
            { data: null, render: (d, type, row, meta) => meta.row + 1 },
            textCol('name'),
            textCol('email'),
            textCol('phone'),
            textCol('address'),
            textCol('role'),
            {
                data: 'id',
                orderable: false,
                render: (id) => `
                    <button class="btn btn-warning btn-sm btn-edit" data-id="${id}">Edit</button>
                    <button class="btn btn-danger btn-sm btn-delete" data-id="${id}">Delete</button>`,
            },
        ],
    });

    function loadUsers(showMessage = false) {
        api('GET', '/users')
            .done((res) => {
                table.clear().rows.add(res.data).draw();
                if (showMessage) toast(res.message);
            })
            .fail(handleError);
    }

    $('#btnAdd').on('click', function () {
        $('#modalTitle').text('Tambah User');
        $('#passwordHelp').text('');
        $('#formError').addClass('d-none');
        $('#userId, #name, #email, #password, #phone, #address, #role').val('');
        userModal.show();
    });

    $('#usersTable').on('click', '.btn-edit', function () {
        const id = $(this).data('id');

        api('GET', '/users/' + id)
            .done((res) => {
                const u = res.data;
                $('#modalTitle').text('Edit User');
                $('#passwordHelp').text('Kosongkan jika password tidak ingin diubah.');
                $('#formError').addClass('d-none');

                $('#userId').val(u.id);
                $('#name').val(u.name);
                $('#email').val(u.email);
                $('#password').val('');
                $('#phone').val(u.phone);
                $('#address').val(u.address);
                $('#role').val(u.role ?? '');

                userModal.show();
            })
            .fail(handleError);
    });

    $('#btnSave').on('click', function () {
        const id = $('#userId').val();

        const payload = {
            name: $('#name').val(),
            email: $('#email').val(),
            phone: $('#phone').val(),
            address: $('#address').val(),
            role: $('#role').val(),
        };
        if ($('#password').val()) payload.password = $('#password').val();

        const request = id
            ? api('PUT', '/users/' + id, payload)
            : api('POST', '/users', payload);

        request
            .done((res) => {
                userModal.hide();
                toast(res.message);
                loadUsers();
            })
            .fail((xhr) => {
                if (xhr.status === 401) return handleError(xhr);
                $('#formError').text(errorText(xhr)).removeClass('d-none');
            });
    });

    $('#usersTable').on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        if (!confirm('Yakin ingin menghapus user ini?')) return;

        api('DELETE', '/users/' + id)
            .done((res) => {
                toast(res.message);
                loadUsers();
            })
            .fail(handleError);
    });

    loadUsers(true);
</script>
@endsection