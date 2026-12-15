<?php
$can_add = false; $can_edit = false; $can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'categories') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-layer-group me-2"></i>Categories</h4>
        <p class="text-muted">Manage top-level categories</p>
    </div>
    <?php if ($can_add): ?>
    <button class="btn btn-primary" onclick="openModal()">
        <i class="fas fa-plus me-1"></i>Add Category
    </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="catTable" class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $i => $c): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($c->name) ?></td>
                <td><?= htmlspecialchars($c->description) ?></td>
                <td><span class="badge <?= $c->status ? 'bg-success' : 'bg-secondary' ?>"><?= $c->status ? 'Active' : 'Inactive' ?></span></td>
                <td><?= date('d M Y', strtotime($c->created_at)) ?></td>
                <td>
                    <?php if ($can_edit): ?>
                    <button class="btn btn-sm btn-warning" onclick="editCat(<?= $c->id ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($can_delete): ?>
                    <button class="btn btn-sm btn-danger" onclick="deleteCat(<?= $c->id ?>)">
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
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="catModalTitle"><i class="fas fa-layer-group me-2"></i>Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="catForm">
                    <input type="hidden" name="id" id="catId">
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" id="catName" class="form-control" placeholder="Enter category name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="catDesc" class="form-control" rows="3" placeholder="Optional description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="catStatus" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCat()">
                    <i class="fas fa-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#catTable').DataTable({ pageLength: 10 });
});

function openModal() {
    $('#catForm')[0].reset();
    $('#catId').val('');
    $('#catModalTitle').html('<i class="fas fa-layer-group me-2"></i>Add Category');
    $('#catModal').modal('show');
}

function editCat(id) {
    $.ajax({
        url: '<?= site_url("categories/edit/") ?>' + id,
        dataType: 'json',
        success: function(c) {
            $('#catId').val(c.id);
            $('#catName').val(c.name);
            $('#catDesc').val(c.description);
            $('#catStatus').val(c.status);
            $('#catModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Category');
            $('#catModal').modal('show');
        }
    });
}

function saveCat() {
    $.ajax({
        url: '<?= site_url("categories/save") ?>',
        method: 'POST',
        data: $('#catForm').serialize(),
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#catModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteCat(id) {
    if (confirm('Delete this category? All subcategories and items will also be deleted.')) {
        $.ajax({
            url: '<?= site_url("categories/delete/") ?>' + id,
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
