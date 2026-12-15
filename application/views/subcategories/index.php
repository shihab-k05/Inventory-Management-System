<?php
$can_add = false; $can_edit = false; $can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'subcategories') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-list-tree me-2"></i>Subcategories</h4>
        <p class="text-muted">Manage subcategories under each category</p>
    </div>
    <?php if ($can_add): ?>
    <button class="btn btn-primary" onclick="openModal()">
        <i class="fas fa-plus me-1"></i>Add Subcategory
    </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="subTable" class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Category</th>
                <th>Subcategory Name</th>
                <th>Description</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subcategories as $i => $s): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><span class="badge bg-primary"><?= htmlspecialchars($s->category_name) ?></span></td>
                <td><?= htmlspecialchars($s->name) ?></td>
                <td><?= htmlspecialchars($s->description) ?></td>
                <td><span class="badge <?= $s->status ? 'bg-success' : 'bg-secondary' ?>"><?= $s->status ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <?php if ($can_edit): ?>
                    <button class="btn btn-sm btn-warning" onclick="editSub(<?= $s->id ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($can_delete): ?>
                    <button class="btn btn-sm btn-danger" onclick="deleteSub(<?= $s->id ?>)">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="subModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subModalTitle"><i class="fas fa-list-tree me-2"></i>Add Subcategory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="subForm">
                    <input type="hidden" name="id" id="subId">
                    <div class="mb-3">
                        <label class="form-label">Parent Category</label>
                        <select name="category_id" id="subCatId" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c->id ?>"><?= htmlspecialchars($c->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subcategory Name</label>
                        <input type="text" name="name" id="subName" class="form-control" placeholder="Enter subcategory name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="subDesc" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="subStatus" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveSub()">
                    <i class="fas fa-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#subTable').DataTable({ pageLength: 10 });
});

function openModal() {
    $('#subForm')[0].reset();
    $('#subId').val('');
    $('#subModalTitle').html('<i class="fas fa-list-tree me-2"></i>Add Subcategory');
    $('#subModal').modal('show');
}

function editSub(id) {
    $.ajax({
        url: '<?= site_url("subcategories/edit/") ?>' + id,
        dataType: 'json',
        success: function(s) {
            $('#subId').val(s.id);
            $('#subCatId').val(s.category_id);
            $('#subName').val(s.name);
            $('#subDesc').val(s.description);
            $('#subStatus').val(s.status);
            $('#subModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Subcategory');
            $('#subModal').modal('show');
        }
    });
}

function saveSub() {
    $.ajax({
        url: '<?= site_url("subcategories/save") ?>',
        method: 'POST',
        data: $('#subForm').serialize(),
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#subModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteSub(id) {
    if (confirm('Delete this subcategory? All items under it will also be deleted.')) {
        $.ajax({
            url: '<?= site_url("subcategories/delete/") ?>' + id,
            dataType: 'json',
            success: function(res) {
                showAlert(res.status, res.message);
                if (res.status === 'success') setTimeout(() => location.reload(), 1000);
            }
        });
    }
}
</script>
