<?php
$can_add = false; $can_edit = false; $can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'units') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-ruler-combined me-2"></i>Units</h4>
        <p class="text-muted">Manage unit types used in inventory</p>
    </div>
    <?php if ($can_add): ?>
    <button class="btn btn-primary" onclick="openModal()">
        <i class="fas fa-plus me-1"></i>Add Unit
    </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="unitTable" class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Unit Name</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($units as $i => $u): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($u->name) ?></td>
                <td><?= htmlspecialchars($u->description) ?></td>
                <td><span class="badge <?= $u->status ? 'bg-success' : 'bg-secondary' ?>"><?= $u->status ? 'Active' : 'Inactive' ?></span></td>
                <td><?= date('d M Y', strtotime($u->created_at)) ?></td>
                <td>
                    <?php if ($can_edit): ?>
                    <button class="btn btn-sm btn-warning" onclick="editUnit(<?= $u->id ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($can_delete): ?>
                    <button class="btn btn-sm btn-danger" onclick="deleteUnit(<?= $u->id ?>)">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="unitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="unitModalTitle"><i class="fas fa-ruler-combined me-2"></i>Add Unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="unitForm">
                    <input type="hidden" name="id" id="unitId">
                    <div class="mb-3">
                        <label class="form-label">Unit Name</label>
                        <input type="text" name="name" id="unitName" class="form-control" placeholder="Enter unit name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="unitDesc" class="form-control" rows="3" placeholder="Optional description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="unitStatus" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveUnit()">
                    <i class="fas fa-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#unitTable').DataTable({ pageLength: 10 });
});

function openModal() {
    $('#unitForm')[0].reset();
    $('#unitId').val('');
    $('#unitModalTitle').html('<i class="fas fa-ruler-combined me-2"></i>Add Unit');
    $('#unitModal').modal('show');
}

function editUnit(id) {
    $.ajax({
        url: '<?= site_url("units/edit/") ?>' + id,
        dataType: 'json',
        success: function(u) {
            $('#unitId').val(u.id);
            $('#unitName').val(u.name);
            $('#unitDesc').val(u.description);
            $('#unitStatus').val(u.status);
            $('#unitModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Unit');
            $('#unitModal').modal('show');
        }
    });
}

function saveUnit() {
    $.ajax({
        url: '<?= site_url("units/save") ?>',
        method: 'POST',
        data: $('#unitForm').serialize(),
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#unitModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteUnit(id) {
    if (confirm('Delete this unit?')) {
        $.ajax({
            url: '<?= site_url("units/delete/") ?>' + id,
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
