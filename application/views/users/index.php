<?php
// Check what this user can do
$can_add = false; $can_edit = false; $can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'users') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-users me-2"></i>Users</h4>
        <p class="text-muted">Manage system users</p>
    </div>
    <?php if ($can_add): ?>
    <button class="btn btn-primary" onclick="openAddModal()">
        <i class="fas fa-plus me-1"></i>Add User
    </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="usersTable" class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $i => $u): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($u->name) ?></td>
                <td><?= htmlspecialchars($u->email) ?></td>
                <td><span class="badge <?= $u->role == 'admin' ? 'bg-danger' : 'bg-info' ?>"><?= ucfirst($u->role) ?></span></td>
                <td><span class="badge <?= $u->status ? 'bg-success' : 'bg-secondary' ?>"><?= $u->status ? 'Active' : 'Inactive' ?></span></td>
                <td><?= date('d M Y', strtotime($u->created_at)) ?></td>
                <td>
                    <?php if ($can_edit): ?>
                    <button class="btn btn-sm btn-warning" onclick="editUser(<?= $u->id ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($can_delete): ?>
                    <button class="btn btn-sm btn-danger" onclick="deleteUser(<?= $u->id ?>)">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addUserForm">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveUserBtn" onclick="saveUser()">
                    <i class="fas fa-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editUserForm">
                    <input type="hidden" name="id" id="editUserId">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" id="editUserName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editUserEmail" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <small class="text-muted">(leave blank to keep same)</small></label>
                        <input type="password" name="password" id="editUserPassword" class="form-control" placeholder="Leave blank to keep current">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" id="editUserRole" class="form-select">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="editUserStatus" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateUser()">
                    <i class="fas fa-save me-1"></i>Update
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#usersTable').DataTable({ pageLength: 10, order: [[0, 'asc']] });
});

function openAddModal() {
    $('#addUserForm')[0].reset();
    $('#addUserModal').modal('show');
}

function saveUser() {
    var data = $('#addUserForm').serialize();
    $.ajax({
        url: '<?= site_url("users/save") ?>',
        method: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#addUserModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function editUser(id) {
    $.ajax({
        url: '<?= site_url("users/edit/") ?>' + id,
        dataType: 'json',
        success: function(user) {
            $('#editUserId').val(user.id);
            $('#editUserName').val(user.name);
            $('#editUserEmail').val(user.email);
            $('#editUserRole').val(user.role);
            $('#editUserStatus').val(user.status);
            $('#editUserModal').modal('show');
        }
    });
}

function updateUser() {
    var data = $('#editUserForm').serialize();
    $.ajax({
        url: '<?= site_url("users/update") ?>',
        method: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#editUserModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteUser(id) {
    if (confirm('Are you sure you want to delete this user?')) {
        $.ajax({
            url: '<?= site_url("users/delete/") ?>' + id,
            dataType: 'json',
            success: function(res) {
                showAlert(res.status, res.message);
                if (res.status === 'success') {
                    setTimeout(() => location.reload(), 1000);
                }
            }
        });
    }
}
</script>
