<?php
$can_add = false;
$can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'sales') {
        $can_add = $p->can_add;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-cash-register me-2"></i>Sales Orders</h4>
        <p class="text-muted mb-0">Create pending customer orders for later Stock OUT processing.</p>
    </div>
</div>

<div class="card-box mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-6 col-lg-4">
            <div class="mb-3">
                <label class="form-label">Customer</label>
                <select id="customer_id" class="form-select" <?= $can_add ? '' : 'disabled' ?> >
                    <option value="">Select customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= intval($customer->id) ?>"><?= htmlspecialchars($customer->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="mb-3">
                <label class="form-label">Current Order</label>
                <div class="form-control bg-light" id="orderInfo">No sales order created yet</div>
            </div>
        </div>
        <!-- <div class="col-md-12">
            <div class="alert alert-info mb-0">
                Customer orders are saved immediately in <strong>pending</strong> status. Stock reduction is handled later in the Stock OUT module.
            </div>
        </div> -->
    </div>
</div>

<div class="card-box mb-4">
    <div class="row g-3">
        <div class="col-md-3">
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select id="category_id" class="form-select" disabled>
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
                <label class="form-label">Quantity</label>
                <input type="number" id="qty" class="form-control" min="1" value="1" disabled>
            </div>
        </div>
        <div class="col-md-1 d-grid align-self-end">
            <button type="button" class="btn btn-success" id="addItemBtn" <?= $can_add ? '' : 'disabled' ?>>
                <i class="fas fa-plus me-1"></i>Add
            </button>
        </div>
    </div>
</div>

<div class="card-box">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Order Items</h5>
            <p class="text-muted mb-0">Order items are saved immediately as part of the pending sales order.</p>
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
                    <th class="text-center">Remove</th>
                </tr>
            </thead>
            <tbody>
                <tr id="emptyRow">
                    <td colspan="5" class="text-center text-muted py-4">No order items yet.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    var currentSaleId = 0;
    var currentCustomerId = 0;
    var canAdd = <?= $can_add ? 'true' : 'false' ?>;
    var canDelete = <?= $can_delete ? 'true' : 'false' ?>;

    function setOrderStatus(orderId) {
        currentSaleId = orderId;
        currentCustomerId = parseInt($('#customer_id').val(), 10) || 0;
        $('#orderInfo').text('Order #' + orderId + ' - pending');
        $('#category_id').prop('disabled', !canAdd ? true : false);
        $('#qty').prop('disabled', !canAdd ? true : false);
        $('#addItemBtn').prop('disabled', !canAdd ? true : false);
    }

    function resetOrderForm() {
        currentSaleId = 0;
        currentCustomerId = 0;
        $('#orderInfo').text('No sales order created yet');
        $('#category_id').prop('disabled', true).val('');
        $('#subcategory_id').prop('disabled', true).html('<option value="">Select subcategory</option>');
        $('#item_id').prop('disabled', true).html('<option value="">Select item</option>');
        $('#qty').prop('disabled', true).val(1);
        $('#addItemBtn').prop('disabled', true);
        renderOrderTable([]);
    }

    function renderOrderTable(items) {
        var tbody = '';
        if (!items || items.length === 0) {
            tbody = '<tr id="emptyRow"><td colspan="5" class="text-center text-muted py-4">No order items yet.</td></tr>';
        } else {
            items.forEach(function(item) {
                tbody += '<tr>';
                tbody += '<td>' + escapeHtml(item.category_name) + '</td>';
                tbody += '<td>' + escapeHtml(item.subcategory_name) + '</td>';
                tbody += '<td>' + escapeHtml(item.item_name) + '</td>';
                tbody += '<td class="text-end">' + parseInt(item.qty, 10) + '</td>';
                tbody += '<td class="text-center">';
                if (canDelete) {
                    tbody += '<button type="button" class="btn btn-sm btn-danger" onclick="removeOrderItem(' + item.sale_item_id + ')">';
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

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function createSalesOrder(customerId) {
        $.ajax({
            url: '<?= site_url('sales/create_order') ?>',
            method: 'POST',
            data: { customer_id: customerId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    setOrderStatus(res.sale_id);
                    loadOrderItems();
                    showAlert('success', res.message);
                } else {
                    resetOrderForm();
                    showAlert('error', res.message);
                }
            },
            error: function() {
                resetOrderForm();
                showAlert('error', 'Unable to create sales order. Please try again.');
            }
        });
    }

    function loadSubcategories(categoryId) {
        $('#subcategory_id').prop('disabled', true).html('<option value="">Loading...</option>');
        $('#item_id').prop('disabled', true).html('<option value="">Select item</option>');
        $('#qty').prop('disabled', true);
        $('#addItemBtn').prop('disabled', true);

        $.ajax({
            url: '<?= site_url('sales/get_subcategories') ?>',
            method: 'POST',
            data: { category_id: categoryId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var html = '<option value="">Select subcategory</option>';
                    res.data.forEach(function(item) {
                        html += '<option value="' + item.id + '">' + escapeHtml(item.name) + '</option>';
                    });
                    $('#subcategory_id').html(html).prop('disabled', false);
                } else {
                    $('#subcategory_id').html('<option value="">No subcategories found</option>');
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
        $('#item_id').prop('disabled', true).html('<option value="">Loading...</option>');
        $('#qty').prop('disabled', true);
        $('#addItemBtn').prop('disabled', true);

        $.ajax({
            url: '<?= site_url('sales/get_items') ?>',
            method: 'POST',
            data: { subcategory_id: subcategoryId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var html = '<option value="">Select item</option>';
                    res.data.forEach(function(item) {
                        html += '<option value="' + item.id + '">' + escapeHtml(item.name) + '</option>';
                    });
                    $('#item_id').html(html).prop('disabled', false);
                } else {
                    $('#item_id').html('<option value="">No items found</option>');
                    showAlert('error', res.message);
                }
            },
            error: function() {
                $('#item_id').html('<option value="">Unable to load items</option>');
                showAlert('error', 'Unable to load items.');
            }
        });
    }

    function addItem() {
        if (!currentSaleId) {
            showAlert('error', 'Please select a customer to start a sales order.');
            return;
        }

        var categoryId = parseInt($('#category_id').val(), 10);
        var subcategoryId = parseInt($('#subcategory_id').val(), 10);
        var itemId = parseInt($('#item_id').val(), 10);
        var qty = parseInt($('#qty').val(), 10);

        if (!categoryId || !subcategoryId || !itemId || !qty || qty <= 0) {
            showAlert('error', 'Please choose category, subcategory, item and enter a valid quantity.');
            return;
        }

        $.ajax({
            url: '<?= site_url('sales/add_item') ?>',
            method: 'POST',
            data: {
                sale_id: currentSaleId,
                category_id: categoryId,
                subcategory_id: subcategoryId,
                item_id: itemId,
                qty: qty
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('success', res.message);
                    loadOrderItems();
                    $('#item_id').val('');
                    $('#qty').val(1);
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to add item to order. Please try again.');
            }
        });
    }

    function loadOrderItems() {
        if (!currentSaleId) {
            renderOrderTable([]);
            return;
        }

        $.ajax({
            url: '<?= site_url('sales/order_items') ?>',
            method: 'POST',
            data: { sale_id: currentSaleId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    renderOrderTable(res.data);
                } else {
                    renderOrderTable([]);
                    showAlert('error', res.message);
                }
            },
            error: function() {
                renderOrderTable([]);
                showAlert('error', 'Unable to load order items.');
            }
        });
    }

    function removeOrderItem(orderItemId) {
        if (!currentSaleId) {
            showAlert('error', 'No active sales order.');
            return;
        }

        $.ajax({
            url: '<?= site_url('sales/remove_item') ?>',
            method: 'POST',
            data: {
                sale_id: currentSaleId,
                sale_item_id: orderItemId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('success', res.message);
                    loadOrderItems();
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to remove order item.');
            }
        });
    }

    $(document).ready(function() {
        resetOrderForm();

        $('#customer_id').on('change', function() {
            var selectedCustomer = parseInt($(this).val(), 10);
            if (!selectedCustomer) {
                resetOrderForm();
                return;
            }

            if (currentCustomerId === selectedCustomer && currentSaleId) {
                return;
            }

            resetOrderForm();
            createSalesOrder(selectedCustomer);
        });

        $('#category_id').on('change', function() {
            var categoryId = parseInt($(this).val(), 10);
            if (!categoryId) {
                $('#subcategory_id').prop('disabled', true).html('<option value="">Select subcategory</option>');
                $('#item_id').prop('disabled', true).html('<option value="">Select item</option>');
                $('#qty').prop('disabled', true);
                $('#addItemBtn').prop('disabled', true);
                return;
            }
            loadSubcategories(categoryId);
        });

        $('#subcategory_id').on('change', function() {
            var subcategoryId = parseInt($(this).val(), 10);
            if (!subcategoryId) {
                $('#item_id').prop('disabled', true).html('<option value="">Select item</option>');
                $('#qty').prop('disabled', true);
                $('#addItemBtn').prop('disabled', true);
                return;
            }
            loadItems(subcategoryId);
        });

        $('#item_id').on('change', function() {
            var itemId = parseInt($(this).val(), 10);
            $('#qty').prop('disabled', !itemId);
            $('#addItemBtn').prop('disabled', !itemId || !canAdd);
        });

        $('#addItemBtn').on('click', function() {
            addItem();
        });
    });
</script>
