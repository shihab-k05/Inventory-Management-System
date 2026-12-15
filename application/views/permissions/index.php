<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-shield-alt me-2"></i>Permissions</h4>
        <p class="text-muted mb-0">Manage user-specific permissions for all modules.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <div class="me-2">
            <label for="permissionUser" class="form-label mb-1">Select User</label>
            <select id="permissionUser" class="form-select">
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user->id ?>" <?= $user->id == $selected_user_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user->name . ' (' . $user->email . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary mt-4" id="savePermissionsBtn" <?= empty($can_edit_permissions) ? 'disabled' : '' ?>>
            <i class="fas fa-save me-1"></i>Save Permissions
        </button>
    </div> 
</div>

<div id="permissionAlert" class="mt-3"></div>

<div class="card-box mt-3">
    <div class="table-responsive">
        <table id="permissionsTable" class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Module</th>
                    <th class="text-center">View</th>
                    <th class="text-center">Add</th>
                    <th class="text-center">Edit</th>
                    <th class="text-center">Delete</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script>
    var permissionTable;

    function showAlert(type, message) {
        var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        var html = '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">'
            + '<strong>' + (type === 'success' ? 'Success:' : 'Error:') + '</strong> ' + message
            + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            + '</div>';
        $('#permissionAlert').html(html);
    }

    function renderPermissions(rows) {
        var body = '';
        rows.forEach(function(row) {
            body += '<tr class="perm-row" data-id="' + (row.id ? row.id : '') + '" data-module="' + row.module + '">';
            body += '<td><strong>' + row.module.charAt(0).toUpperCase() + row.module.slice(1) + '</strong></td>';
            body += buildCheckboxCell('can_view', row.can_view);
            body += buildCheckboxCell('can_add', row.can_add);
            body += buildCheckboxCell('can_edit', row.can_edit);
            body += buildCheckboxCell('can_delete', row.can_delete);
            body += '</tr>';
        });
        if ($.fn.DataTable.isDataTable('#permissionsTable')) {
            $('#permissionsTable').DataTable().destroy();
        }

        $('#permissionsTable tbody').html(body);

        initDataTable();
    }

    function buildCheckboxCell(field, checked) {
        return '<td class="text-center"><div class="form-check">'
            + '<input type="checkbox" class="form-check-input perm-check" data-field="' + field + '" ' + (checked ? 'checked' : '') + '>'
            + '</div></td>';
    }

    function initDataTable() {
        if ($.fn.DataTable.isDataTable('#permissionsTable')) {
            $('#permissionsTable').DataTable().destroy();
        }
        permissionTable = $('#permissionsTable').DataTable({
            paging: false,
            searching: false,
            ordering: false,
            info: false,
            responsive: true,
            columnDefs: [{ orderable: false, targets: [1,2,3,4] }]
        });
    }

    function loadPermissions(userId) {
        if (!userId) {
            showAlert('error', 'Please select a valid user.');
            return;
        }
        $.ajax({
            url: '<?= site_url('permissions/get_user_permissions') ?>/' + userId,
            method: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    renderPermissions(res.data);
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to load permissions. Please try again.');
            }
        });
    }

    function savePermissions() {
        var permissions = [];
        $('#permissionsTable tbody tr.perm-row').each(function() {
            var row = $(this);
            permissions.push({
                id: row.data('id'),
                module: row.data('module'),
                can_view: row.find('input[data-field="can_view"]').is(':checked') ? 1 : 0,
                can_add: row.find('input[data-field="can_add"]').is(':checked') ? 1 : 0,
                can_edit: row.find('input[data-field="can_edit"]').is(':checked') ? 1 : 0,
                can_delete: row.find('input[data-field="can_delete"]').is(':checked') ? 1 : 0,
            });
        });

        $.ajax({
            url: '<?= site_url('permissions/save') ?>',
            method: 'POST',
            data: {
                user_id: $('#permissionUser').val(),
                permissions: JSON.stringify(permissions)
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('success', res.message);
                    loadPermissions($('#permissionUser').val());
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function(xhr) {
                var msg = 'Unable to save permissions. Please try again.';
                try {
                    var json = JSON.parse(xhr.responseText);
                    if (json && json.message) msg = json.message;
                } catch (e) {}
                showAlert('error', msg);
            }
        });
    }

    (function waitForJQuery(){
        if (typeof jQuery === 'undefined') {
            return setTimeout(waitForJQuery, 100);
        }
        if (typeof jQuery.fn === 'undefined' || typeof jQuery.fn.DataTable === 'undefined') {
            return setTimeout(waitForJQuery, 100);
        }

        $(function() {
            $('#permissionUser').on('change', function() {
                loadPermissions($(this).val());
            });

            $('#savePermissionsBtn').on('click', function() {
                savePermissions();
            });

            var initialPermissions = <?= json_encode($permission_rows); ?>;
            renderPermissions(initialPermissions);
        });
    })();
</script>
