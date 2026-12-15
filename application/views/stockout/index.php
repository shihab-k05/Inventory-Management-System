<?php
$can_add = false;
foreach ($permissions as $p) {
    if ($p->module == 'stockout') {
        $can_add = $p->can_add;
    }
}
?>

<div class="mb-1" class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-arrow-up me-2"></i>Stock OUT</h4>
        <p class="text-muted">Scan or type barcode, select quantity and release stock from inventory.</p>
    </div>
</div>


<div class="card-box mb-3">
    <div class="row">
        <div class="col-md-4">
            <h5>
                <i class="fas fa-camera me-2"></i>Camera Scanner
            </h5>

            <div id="reader" style="width:100%;"></div>
        </div>

        <div class="col-md-8 d-flex align-items-center">
            <div class="alert alert-info w-100 mb-0">
                Point your camera toward the barcode to scan automatically.
            </div>
        </div>
    </div>
</div>

<div class="card-box">
    <form id="stockOutForm" autocomplete="off">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Barcode</label>
                <input type="text" id="barcodeInput" class="form-control" placeholder="Scan or enter barcode" autofocus required>
            </div>
            <div class="col-md-2 align-self-end">
                <button type="button" class="btn btn-primary w-100" onclick="fetchStockBatch()">
                    <i class="fas fa-search me-1"></i>Find Batch
                </button>
            </div>
        </div>

        <div id="batchDetails" class="mt-4" style="display:none;">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" id="detailItemName" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Batch Number</label>
                        <input type="text" id="detailBatchNo" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Available Qty</label>
                        <input type="text" id="detailAvailableQty" class="form-control" readonly>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Out Quantity</label>
                    <input type="number" id="qtyOut" name="qty_out" class="form-control" min="1" value="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batch ID</label>
                    <input type="text" id="stockInId" name="stock_in_id" class="form-control" readonly>
                </div>
                <div class="col-md-4 align-self-end">
                    <?php if ($can_add): ?>
                        <button type="button" class="btn btn-success w-100" id="saveStockOutBtn" onclick="saveStockOut()">
                            <i class="fas fa-paper-plane me-1"></i>Save Stock OUT
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary w-100" disabled>
                            Permission Required
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>


<script>
    function clearBatchDetails() {
        $('#batchDetails').hide();
        $('#detailItemName').val('');
        $('#detailBatchNo').val('');
        $('#detailAvailableQty').val('');
        $('#stockInId').val('');
        $('#qtyOut').val(1);
    }

    function fetchStockBatch() {
        var barcode = $('#barcodeInput').val().trim();
        if (!barcode) {
            showAlert('error', 'Please enter a barcode to search.');
            return;
        }

        $.ajax({
            url: '<?= site_url('stockout/fetch_batch') ?>',
            method: 'POST',
            data: {
                barcode: barcode
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var batch = res.data;
                    $('#batchDetails').show();
                    $('#detailItemName').val(batch.item_name);
                    $('#detailBatchNo').val(batch.batch_no);
                    $('#detailAvailableQty').val(batch.remaining_qty);
                    $('#stockInId').val(batch.id);
                    $('#qtyOut').attr('max', batch.remaining_qty);
                } else {
                    clearBatchDetails();
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to fetch batch details. Please try again.');
            }
        });
    }

    function saveStockOut() {
        var stockInId = $('#stockInId').val();
        var qtyOut = parseInt($('#qtyOut').val(), 10);
        var available = parseInt($('#detailAvailableQty').val(), 10);

        if (!stockInId) {
            showAlert('error', 'Please identify a valid stock batch first.');
            return;
        }
        if (!qtyOut || qtyOut <= 0) {
            showAlert('error', 'Out quantity must be greater than zero.');
            return;
        }
        if (qtyOut > available) {
            showAlert('error', 'Out quantity cannot exceed available stock.');
            return;
        }

        $.ajax({
            url: '<?= site_url('stockout/save') ?>',
            method: 'POST',
            data: {
                stock_in_id: stockInId,
                qty_out: qtyOut
            },
            dataType: 'json',
            success: function(res) {
                showAlert(res.status, res.message);
                if (res.status === 'success') {
                    clearBatchDetails();
                    $('#barcodeInput').val('').focus();
                }
            },
            error: function() {
                showAlert('error', 'Unable to save stock out. Please try again.');
            }
        });
    }

    function onScanSuccess(decodedText, decodedResult) {
        $('#barcodeInput').val(decodedText);

        fetchStockBatch();

        console.log("Scanned barcode:", decodedText);
    }

    function onScanFailure(error) {
        // ignore scan errors
    }

    var html5QrcodeScanner = new Html5QrcodeScanner(
        "reader", {
            fps: 10,

            qrbox: {
                width: 280,
                height: 85
            },
            aspectRatio: 0.5
        }
    );

    html5QrcodeScanner.render(onScanSuccess, onScanFailure);


    $('#barcodeInput').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            fetchStockBatch();
        }
    });

    $('#barcodeInput').on('input', function() {
        clearBatchDetails();
    });
</script>