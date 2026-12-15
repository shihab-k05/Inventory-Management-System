<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-clock me-2"></i>Sale Out History</h4>
        <p class="text-muted mb-0">Review completed warehouse dispatch records and view details for each sale out.</p>
    </div>
</div>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="saleOutHistoryTable">
            <thead class="table-dark">
                <tr>
                    <th>Sale Out ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Processed By</th>
                    <th>Date</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($history)): ?>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td><?= intval($row->sale_out_id) ?></td>
                            <td><?= intval($row->sale_id) ?></td>
                            <td><?= htmlspecialchars($row->customer_name) ?></td>
                            <td><?= htmlspecialchars($row->processed_by_name ?: 'System') ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($row->created_at)) ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary" onclick="viewSaleOutDetails(<?= intval($row->sale_out_id) ?>)">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No sale out records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="saleOutDetailsModal" tabindex="-1" aria-labelledby="saleOutDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="saleOutDetailsModalLabel">Sale Out Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div><strong>Sale Out ID:</strong> <span id="detailSaleOutId"></span></div>
                    <div><strong>Order ID:</strong> <span id="detailOrderId"></span></div>
                    <div><strong>Customer:</strong> <span id="detailCustomer"></span></div>
                    <div><strong>Processed By:</strong> <span id="detailProcessedBy"></span></div>
                    <div><strong>Date:</strong> <span id="detailDate"></span></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle" id="saleOutDetailsTable">
                        <thead class="table-secondary">
                            <tr>
                                <th>Item</th>
                                <th>Batch</th>
                                <th>Barcode</th>
                                <th class="text-end">Qty</th>
                            </tr>
                        </thead>
                        <tbody id="saleOutDetailsBody">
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

<script>
    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function viewSaleOutDetails(saleOutId) {
        $('#saleOutDetailsModalLabel').text('Sale Out #' + saleOutId + ' Details');
        $('#saleOutDetailsBody').html('<tr><td colspan="4" class="text-center py-4">Loading...</td></tr>');
        $('#detailSaleOutId').text('Loading...');
        $('#detailOrderId').text('Loading...');
        $('#detailCustomer').text('Loading...');
        $('#detailProcessedBy').text('Loading...');
        $('#detailDate').text('Loading...');

        $.ajax({
            url: '<?= site_url('saleout/details') ?>',
            method: 'POST',
            dataType: 'json',
            data: {
                sale_out_id: saleOutId
            },
            success: function(res) {
                if (res.status === 'success') {
                    $('#detailSaleOutId').text(res.data.sale_out_id);
                    $('#detailOrderId').text(res.data.sale_id);
                    $('#detailCustomer').text(res.data.customer_name);
                    $('#detailProcessedBy').text(res.data.processed_by || 'System');
                    $('#detailDate').text(res.data.created_at);

                    var rows = '';
                    if (res.data.items && res.data.items.length > 0) {
                        res.data.items.forEach(function(item) {
                            rows += '<tr>';
                            rows += '<td>' + escapeHtml(item.item_name) + '</td>';
                            rows += '<td>' + escapeHtml(item.batch_no) + '</td>';
                            rows += '<td>' + escapeHtml(item.barcode) + '</td>';
                            rows += '<td class="text-end">' + parseInt(item.qty, 10) + '</td>';
                            rows += '</tr>';
                        });
                    } else {
                        rows = '<tr><td colspan="4" class="text-center text-muted py-4">No dispatched items found.</td></tr>';
                    }

                    $('#saleOutDetailsBody').html(rows);
                    var detailsModal = new bootstrap.Modal(document.getElementById('saleOutDetailsModal'));
                    detailsModal.show();
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to load sale out details.');
            }
        });
    }

    $(document).ready(function() {
        $('#saleOutHistoryTable').DataTable({
            pageLength: 10,
            order: [
                [0, 'desc']
            ],
        });
    });
</script>