<?php
$can_add = false;
$can_edit = false;
$can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'sales') {
        $can_add = $p->can_add;
        $can_edit = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
$is_pending = ($sale->status === 'pending');
$can_edit_order = $is_pending && $can_edit;
$can_add_item = $is_pending && $can_add;
$can_remove_item = $is_pending && $can_delete;
?>

<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-edit me-2"></i>Edit Sale Order #<?= intval($sale->id) ?></h4>
        <p class="text-muted mb-0">Edit customer, item quantities, removed items, and add new items for a pending sale.</p>
    </div>
</div>

<?php if (!$is_pending): ?>
    <div class="alert alert-warning">Completed orders cannot be edited.</div>
<?php elseif (!$can_edit): ?>
    <div class="alert alert-info">You do not have permission to edit this order.</div>
<?php endif; ?>

<div class="card-box mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">Customer</label>
                <select id="customer_id" class="form-select" <?= $can_edit_order ? '' : 'disabled' ?>>
                    <option value="">Select customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= intval($customer->id) ?>" <?= $customer->id == $sale->customer_id ? 'selected' : '' ?>><?= htmlspecialchars($customer->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">Order Status</label>
                <div class="form-control bg-light">
                    <?php if ($sale->status === 'completed'): ?>
                        <span class="badge bg-success">Completed</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-box mb-4">
    <div class="row g-3">
        <div class="col-md-3">
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select id="category_id" class="form-select" <?= ($can_add_item && $can_edit_order) ? '' : 'disabled' ?>>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= intval($category->id) ?>"><?= htmlspecialchars($category->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="mb-3">
                <label class="form-label">Subcategory</label>
                <select id="subcategory_id" class="form-select" disabled>
                    <option value="">Select subcategory</option>
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="mb-3">
                <label class="form-label">Item</label>
                <select id="item_id" class="form-select" disabled>
                    <option value="">Select item</option>
                </select>
            </div>
        </div>
        <div class="col-md-2">
            <div class="mb-3">
                <label class="form-label">Qty</label>
                <input type="number" id="qty" class="form-control" min="1" value="1" <?= ($can_add_item && $can_edit_order) ? '' : 'disabled' ?>>
            </div>
        </div>
        <div class="col-md-1 d-grid align-self-end">
            <button type="button" id="addItemBtn" class="btn btn-success" <?= ($can_add_item && $can_edit_order) ? '' : 'disabled' ?>>
                <i class="fas fa-plus me-1"></i>Add
            </button>
        </div>
    </div>
</div>

<div class="card-box">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Order Items</h5>
            <p class="text-muted mb-0">Update quantities, remove items, or add new items to this pending order.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="orderItemsTable">
            <thead class="table-dark">
                <tr>
                    <th>Category</th>
                    <th>Subcategory</th>
                    <th>Item</th>
                    <th class="text-end">Qty</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <tr id="emptyRow">
                    <td colspan="5" class="text-center text-muted py-4">Loading order items...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end mb-4">
    <button type="button" id="saveOrderBtn" class="btn btn-primary" <?= $can_edit_order ? '' : 'disabled' ?>>
        <i class="fas fa-save me-1"></i>Save Changes
    </button>
</div>

<script>
    var saleId = <?= intval($sale->id) ?>;
    var canAdd = <?= ($can_add_item && $can_edit_order) ? 'true' : 'false' ?>;
    var canEdit = <?= $can_edit_order ? 'true' : 'false' ?>;
    var canDelete = <?= $can_remove_item ? 'true' : 'false' ?>;
    var existingItems = [];
    var addedItems = [];
    var removedItemIds = [];

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function renderOrderItems() {
        var tbody = '';
        var currentItems = [];

        existingItems.forEach(function(item) {
            if (removedItemIds.indexOf(item.sale_item_id) === -1) {
                currentItems.push(item);
            }
        });

        addedItems.forEach(function(item) {
            currentItems.push(item);
        });

        if (currentItems.length === 0) {
            tbody = '<tr id="emptyRow"><td colspan="5" class="text-center text-muted py-4">No items in this order.</td></tr>';
        } else {
            currentItems.forEach(function(item, index) {
                var rowId = item.sale_item_id ? 'qty_input_' + item.sale_item_id : 'qty_input_new_' + index;
                tbody += '<tr>';
                tbody += '<td>' + escapeHtml(item.category_name) + '</td>';
                tbody += '<td>' + escapeHtml(item.subcategory_name) + '</td>';
                tbody += '<td>' + escapeHtml(item.item_name) + '</td>';
                tbody += '<td class="text-end">';
                tbody += '<input type="number" id="' + rowId + '" class="form-control form-control-sm text-end" min="1" value="' + parseInt(item.qty, 10) + '" ' + (canEdit ? '' : 'disabled') + '>';
                tbody += '</td>';
                tbody += '<td class="text-center">';

                if ((item.sale_item_id && canDelete) || (!item.sale_item_id && canAdd)) {
                    var removeId = item.sale_item_id ? item.sale_item_id : index;
                    var removeType = item.sale_item_id ? 'existing' : 'new';
                    tbody += '<button type="button" class="btn btn-sm btn-danger" onclick="removeOrderItem(\'' + removeType + '\',' + removeId + ')">';
                    tbody += '<i class="fas fa-trash"></i>';
                    tbody += '</button>';
                } else {
                    tbody += '<span class="text-muted">Locked</span>';
                }

                tbody += '</td>';
                tbody += '</tr>';
            });
        }
        $('#orderItemsTable tbody').html(tbody);
    }

    function loadOrderItems() {
        $.ajax({
            url: '<?= site_url('sales/order_items') ?>',
            method: 'POST',
            data: {
                sale_id: saleId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    existingItems = res.data;
                    renderOrderItems();
                } else {
                    existingItems = [];
                    renderOrderItems();
                    showAlert('error', res.message);
                }
            },
            error: function() {
                existingItems = [];
                renderOrderItems();
                showAlert('error', 'Unable to load order items. Please try again.');
            }
        });
    }

    function loadSubcategories(categoryId) {
        $('#subcategory_id').prop('disabled', true).html('<option>Loading...</option>');
        $('#item_id').prop('disabled', true).html('<option>Select item</option>');

        $.ajax({
            url: '<?= site_url('sales/get_subcategories') ?>',
            method: 'POST',
            data: {
                category_id: categoryId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var html = '<option value="">Select subcategory</option>';
                    res.data.forEach(function(subcategory) {
                        html += '<option value="' + subcategory.id + '">' + escapeHtml(subcategory.name) + '</option>';
                    });
                    $('#subcategory_id').html(html).prop('disabled', false);
                } else {
                    $('#subcategory_id').html('<option value="">No subcategories available</option>');
                    showAlert('error', res.message);
                }
            },
            error: function() {
                $('#subcategory_id').html('<option value="">Unable to load subcategories</option>');
                showAlert('error', 'Unable to load subcategories.');
            }
        });
    }

    function loadItems(subcategoryId) {
        $('#item_id').prop('disabled', true).html('<option>Loading...</option>');

        $.ajax({
            url: '<?= site_url('sales/get_items') ?>',
            method: 'POST',
            data: {
                subcategory_id: subcategoryId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var html = '<option value="">Select item</option>';
                    res.data.forEach(function(item) {
                        html += '<option value="' + item.id + '">' + escapeHtml(item.name) + '</option>';
                    });
                    $('#item_id').html(html).prop('disabled', false);
                } else {
                    $('#item_id').html('<option value="">No items available</option>');
                    showAlert('error', res.message);
                }
            },
            error: function() {
                $('#item_id').html('<option value="">Unable to load items</option>');
                showAlert('error', 'Unable to load items.');
            }
        });
    }

    function clearAddFields() {
        $('#category_id').val('');
        $('#subcategory_id').html('<option value="">Select subcategory</option>').prop('disabled', true);
        $('#item_id').html('<option value="">Select item</option>').prop('disabled', true);
        $('#qty').val(1);
    }

    function removeOrderItem(type, id) {
        if (!canEdit) {
            showAlert('error', 'You do not have permission to remove this item.');
            return;
        }

        if (!confirm('Remove this item from the order?')) {
            return;
        }

        if (type === 'existing') {
            removedItemIds.push(id);
        } else {
            addedItems.splice(id, 1);
        }

        renderOrderItems();
    }

    function addItemToList(categoryId, subcategoryId, itemId, qty) {
        var categoryName = $('#category_id option:selected').text();
        var subcategoryName = $('#subcategory_id option:selected').text();
        var itemName = $('#item_id option:selected').text();

        addedItems.push({
            category_id: categoryId,
            subcategory_id: subcategoryId,
            item_id: itemId,
            qty: qty,
            category_name: categoryName,
            subcategory_name: subcategoryName,
            item_name: itemName
        });
        renderOrderItems();
        clearAddFields();
    }

    function saveAllChanges() {
        if (!canEdit) {
            showAlert('error', 'You do not have permission to save this order.');
            return;
        }

        var customerId = parseInt($('#customer_id').val(), 10);
        if (customerId <= 0) {
            showAlert('error', 'Customer is required.');
            return;
        }

        var existingSave = [];
        var valid = true;

        existingItems.forEach(function(item) {
            if (removedItemIds.indexOf(item.sale_item_id) !== -1) {
                return;
            }
            var qty = parseInt($('#qty_input_' + item.sale_item_id).val(), 10);
            if (!qty || qty <= 0) {
                valid = false;
            }
            existingSave.push({
                sale_item_id: item.sale_item_id,
                qty: qty
            });
        });

        if (!valid) {
            showAlert('error', 'All item quantities must be greater than zero.');
            return;
        }

        var newSave = [];
        addedItems.forEach(function(item) {
            var qty = parseInt($('#qty_input_new_' + addedItems.indexOf(item)).val(), 10);
            if (!qty || qty <= 0) {
                valid = false;
            }
            newSave.push({
                category_id: item.category_id,
                subcategory_id: item.subcategory_id,
                item_id: item.item_id,
                qty: qty
            });
        });

        if (!valid) {
            showAlert('error', 'All item quantities must be greater than zero.');
            return;
        }

        $.ajax({
            url: '<?= site_url('sales/save_edit') ?>',
            method: 'POST',
            data: {
                sale_id: saleId,
                customer_id: customerId,
                existing_items: JSON.stringify(existingSave),
                new_items: JSON.stringify(newSave),
                remove_item_ids: JSON.stringify(removedItemIds)
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('success', res.message);
                    removedItemIds = [];
                    addedItems = [];
                    loadOrderItems();
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to save order. Please try again.');
            }
        });
    }

    $(document).ready(function() {
        if (!canAdd) {
            $('#category_id').prop('disabled', true);
            $('#subcategory_id').prop('disabled', true);
            $('#item_id').prop('disabled', true);
            $('#qty').prop('disabled', true);
            $('#addItemBtn').prop('disabled', true);
        }

        loadOrderItems();

        $('#category_id').on('change', function() {
            var categoryId = parseInt($(this).val(), 10);
            if (categoryId > 0) {
                loadSubcategories(categoryId);
            } else {
                $('#subcategory_id').html('<option value="">Select subcategory</option>').prop('disabled', true);
                $('#item_id').html('<option value="">Select item</option>').prop('disabled', true);
            }
        });

        $('#subcategory_id').on('change', function() {
            var subcategoryId = parseInt($(this).val(), 10);
            if (subcategoryId > 0) {
                loadItems(subcategoryId);
            } else {
                $('#item_id').html('<option value="">Select item</option>').prop('disabled', true);
            }
        });

        $('#addItemBtn').on('click', function() {
            if (!canAdd) {
                showAlert('error', 'You do not have permission to add items.');
                return;
            }

            var categoryId = parseInt($('#category_id').val(), 10);
            var subcategoryId = parseInt($('#subcategory_id').val(), 10);
            var itemId = parseInt($('#item_id').val(), 10);
            var qty = parseInt($('#qty').val(), 10);

            if (categoryId <= 0 || subcategoryId <= 0 || itemId <= 0 || qty <= 0) {
                showAlert('error', 'Please choose category, subcategory, item, and enter a valid quantity.');
                return;
            }

            addItemToList(categoryId, subcategoryId, itemId, qty);
            showAlert('success', 'Item added to order draft. Use Save Changes to commit all edits.');
        });

        $('#saveOrderBtn').on('click', saveAllChanges);
    });
</script>