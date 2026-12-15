<?php
$can_view_sales = false;
$can_edit_sales = false;
foreach ($permissions as $p) {
    if ($p->module == 'sales') {
        $can_view_sales = $p->can_view;
        $can_edit_sales = $p->can_edit;
    }
}
?>

<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-history me-2"></i>Sales History</h4>
        <p class="text-muted mb-0">Review completed and pending sales orders with item details.</p>
    </div>
</div>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="salesHistoryTable">
            <thead class="table-dark">
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Total Items</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($sales)): ?>
                    <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td><?= intval($sale->id) ?></td>
                            <td><?= htmlspecialchars($sale->customer_name) ?></td>
                            <td><?= intval($sale->total_items) ?></td>
                            <td>
                                <?php if ($sale->status === 'completed'): ?>
                                    <span class="badge bg-success">Completed</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('Y-m-d H:i', strtotime($sale->created_at)) ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary" onclick="viewOrderDetails(<?= intval($sale->id) ?>)">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </button>
                                <?php if ($sale->status === 'pending' && $can_edit_sales): ?>
                                    <a href="<?= site_url('sales/edit/' . $sale->id) ?>" class="btn btn-sm btn-warning ms-1">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </a>
                                <?php elseif ($sale->status !== 'pending'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary ms-1" disabled>
                                        Completed
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div><strong>Order ID:</strong> <span id="modalOrderId"></span></div>
                    <div><strong>Customer:</strong> <span id="modalCustomer"></span></div>
                    <div><strong>Status:</strong> <span id="modalStatus"></span></div>
                    <div><strong>Date:</strong> <span id="modalDate"></span></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle" id="orderDetailsTable">
                        <thead class="table-secondary">
                            <tr>
                                <th>Category</th>
                                <th>Subcategory</th>
                                <th>Item</th>
                                <th class="text-end">Qty</th>
                            </tr>
                        </thead>
                        <tbody id="orderDetailsBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function renderOrderDetails(data) {
        $('#modalOrderId').text(data.id);
        $('#modalCustomer').text(data.customer_name);
        $('#modalDate').text(data.created_at);

        if (data.status === 'completed') {
            $('#modalStatus').html('<span class="badge bg-success">Completed</span>');
        } else {
            $('#modalStatus').html('<span class="badge bg-warning text-dark">Pending</span>');
        }

        var rows = '';
        if (data.items && data.items.length > 0) {
            data.items.forEach(function(item) {
                rows += '<tr>';
                rows += '<td>' + escapeHtml(item.category_name) + '</td>';
                rows += '<td>' + escapeHtml(item.subcategory_name) + '</td>';
                rows += '<td>' + escapeHtml(item.item_name) + '</td>';
                rows += '<td class="text-end">' + parseInt(item.qty, 10) + '</td>';
                rows += '</tr>';
            });
        } else {
            rows = '<tr><td colspan="4" class="text-center text-muted py-4">No items found for this order.</td></tr>';
        }
        $('#orderDetailsBody').html(rows);
    }

    function viewOrderDetails(saleId) {
        $('#orderDetailsModalLabel').text('Order #' + saleId + ' Details');
        $('#modalOrderId').text('Loading...');
        $('#modalCustomer').text('Loading...');
        $('#modalStatus').html('<span class="badge bg-secondary">Loading</span>');
        $('#modalDate').text('Loading...');
        $('#orderDetailsBody').html('<tr><td colspan="4" class="text-center py-4">Loading order details...</td></tr>');

        $.ajax({
            url: '<?= site_url('sales/order_details') ?>',
            method: 'POST',
            data: {
                sale_id: saleId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    renderOrderDetails(res.data);
                    var modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
                    modal.show();
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to load order details. Please try again.');
            }
        });
    }

    $(document).ready(function() {
        $('#salesHistoryTable').DataTable({
            pageLength: 10,
            order: [
                [0, 'desc']
            ]
        });
    });
</script>