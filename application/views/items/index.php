<?php
$can_add = false; $can_edit = false; $can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'items') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
// Build subcategories grouped by category for JS
$subs_by_cat = [];
foreach ($subcategories as $s) {
    $subs_by_cat[$s->category_id][] = ['id' => $s->id, 'name' => $s->name];
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-cube me-2"></i>Items</h4>
        <p class="text-muted">Manage inventory items (Category → Subcategory → Item)</p>
    </div>
    <?php if ($can_add): ?>
    <button class="btn btn-primary" onclick="openModal()">
        <i class="fas fa-plus me-1"></i>Add Item
    </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="itemsTable" class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Category</th>
                <th>Subcategory</th>
                <th>Item Name</th>
                <th>SKU</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><span class="badge bg-primary"><?= htmlspecialchars($item->category_name) ?></span></td>
                <td><span class="badge bg-info"><?= htmlspecialchars($item->subcategory_name) ?></span></td>
                <td><?= htmlspecialchars($item->name) ?></td>
                <td><code><?= htmlspecialchars($item->sku) ?></code></td>
                <td>
                    <span class="<?= $item->quantity < 5 ? 'text-danger fw-bold' : '' ?>">
                        <?= $item->quantity ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($item->unit_name ?? '—') ?></td>
                <td><span class="badge <?= $item->status ? 'bg-success' : 'bg-secondary' ?>"><?= $item->status ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <?php if ($can_edit): ?>
                    <button class="btn btn-sm btn-warning" onclick="editItem(<?= $item->id ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($can_delete): ?>
                    <button class="btn btn-sm btn-danger" onclick="deleteItem(<?= $item->id ?>)">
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
<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="itemModalTitle"><i class="fas fa-cube me-2"></i>Add Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="itemForm">
                    <input type="hidden" name="id" id="itemId">

                    <!-- Category → Subcategory chain -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select id="itemCatId" class="form-select" onchange="loadSubcats(this.value)" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= $c->id ?>"><?= htmlspecialchars($c->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subcategory</label>
                            <select name="subcategory_id" id="itemSubId" class="form-select" required>
                                <option value="">-- Select Subcategory --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label">Item Name</label>
                            <input type="text" name="name" id="itemName" class="form-control" placeholder="Enter item name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SKU</label>
                            <input type="text" name="sku" id="itemSku" class="form-control" placeholder="e.g. ITM-001">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="itemDesc" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" id="itemQty" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unit</label>
                            <select name="unit_id" id="itemUnitId" class="form-select" required>
                                <option value="">-- Select Unit --</option>
                                <?php foreach ($units as $u): ?>
                                <option value="<?= $u->id ?>"><?= htmlspecialchars($u->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" id="itemStatus" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveItem()">
                    <i class="fas fa-save me-1"></i>Save Item
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Subcategories data from PHP
var subsByCategory = <?= json_encode($subs_by_cat) ?>;

$(document).ready(function() {
    $('#itemsTable').DataTable({ pageLength: 10 });
});

// When user picks a category, populate the subcategory dropdown
function loadSubcats(catId, selectedSubId) {
    var $sub = $('#itemSubId');
    $sub.html('<option value="">-- Select Subcategory --</option>');
    if (catId && subsByCategory[catId]) {
        $.each(subsByCategory[catId], function(i, s) {
            var selected = (selectedSubId == s.id) ? 'selected' : '';
            $sub.append('<option value="' + s.id + '" ' + selected + '>' + s.name + '</option>');
        });
    }
}

function openModal() {
    $('#itemForm')[0].reset();
    $('#itemId').val('');
    $('#itemSubId').html('<option value="">-- Select Subcategory --</option>');
    $('#itemModalTitle').html('<i class="fas fa-cube me-2"></i>Add Item');
    $('#itemModal').modal('show');
}

function editItem(id) {
    $.ajax({
        url: '<?= site_url("items/edit/") ?>' + id,
        dataType: 'json',
        success: function(item) {
            $('#itemId').val(item.id);
            $('#itemCatId').val(item.category_id);
            loadSubcats(item.category_id, item.subcategory_id);
            $('#itemName').val(item.name);
            $('#itemSku').val(item.sku);
            $('#itemDesc').val(item.description);
            $('#itemQty').val(item.quantity);
            $('#itemUnitId').val(item.unit_id);
            $('#itemStatus').val(item.status);
            $('#itemModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Item');
            $('#itemModal').modal('show');
        }
    });
}

function saveItem() {
    $.ajax({
        url: '<?= site_url("items/save") ?>',
        method: 'POST',
        data: $('#itemForm').serialize(),
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#itemModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteItem(id) {
    if (confirm('Are you sure you want to delete this item?')) {
        $.ajax({
            url: '<?= site_url("items/delete/") ?>' + id,
            dataType: 'json',
            success: function(res) {
                showAlert(res.status, res.message);
                if (res.status === 'success') setTimeout(() => location.reload(), 1000);
            }
        });
    }
}
</script>
