<?php
$can_add = false;
foreach ($permissions as $p) {
    if ($p->module == 'stockin') {
        $can_add = $p->can_add;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-arrow-down me-2"></i>Stock IN</h4>
        <p class="text-muted">Add incoming stock batches and track quantities.</p>
    </div>
    <?php if ($can_add): ?>
        <button class="btn btn-primary" onclick="openStockInModal()">
            <i class="fas fa-plus me-1"></i>Add Stock
        </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table id="stockInTable" class="table table-striped table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Item Name</th>
                <th>Batch No</th>
                <th>Barcode</th>
                <th>Qty</th>
                <th>Remaining Qty</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stock_ins as $i => $stock): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($stock->item_name) ?></td>
                    <td><code><?= htmlspecialchars($stock->batch_no) ?></code></td>
                    <td>
                        <img src="<?= site_url('stockin/barcode/' . urlencode($stock->barcode)) ?>" alt="<?= htmlspecialchars($stock->barcode) ?>" style="max-width:200px; height:auto;" />
                    </td>
                    <td><?= intval($stock->qty) ?></td>
                    <td><?= intval($stock->remaining_qty) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($stock->created_at)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="stockInModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Stock IN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="stockInForm">
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" name="item_name" id="itemName" class="form-control" placeholder="Enter item name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="itemDescription" class="form-control" rows="3" placeholder="Optional description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="qty" id="itemQty" class="form-control" min="1" value="1" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveStockIn()">
                    <i class="fas fa-save me-1"></i>Save Stock
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#stockInTable').DataTable({
            pageLength: 10,
            responsive: true
        });
    });

    function openStockInModal() {
        $('#stockInForm')[0].reset();
        $('#stockInModal').modal('show');
    }

    function saveStockIn() {
        var itemName = $('#itemName').val().trim();
        var qty = parseInt($('#itemQty').val(), 10);

        if (!itemName) {
            showAlert('error', 'Item Name is required.');
            return;
        }
        if (!qty || qty <= 0) {
            showAlert('error', 'Quantity must be greater than zero.');
            return;
        }

        $.ajax({
            url: '<?= site_url('stockin/save') ?>',
            method: 'POST',
            data: $('#stockInForm').serialize(),
            dataType: 'json',
            success: function(res) {
                showAlert(res.status, res.message);
                if (res.status === 'success') {
                    $('#stockInModal').modal('hide');
                    setTimeout(function() {
                        location.reload();
                    }, 800);
                }
            },
            error: function() {
                showAlert('error', 'Unable to save stock. Please try again.');
            }
        });
    }
</script>