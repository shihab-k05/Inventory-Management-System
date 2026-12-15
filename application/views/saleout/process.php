<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-truck-moving me-2"></i>Process Sale Order</h4>
        <p class="text-muted mb-0">Scan or type the batch barcode to fulfill order items and reduce stock.</p>
    </div>
    <div>
        <span class="badge <?= $sale->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' ?>" id="pageStatusBadge">
            <?= ucfirst($sale->status) ?>
        </span>
    </div>
</div>

<div class="card-box mb-4">
    <div class="row gy-3">
        <div class="col-md-4">
            <div class="border rounded p-3 h-100 bg-light">
                <h5 class="mb-3">Order Summary</h5>
                <div class="mb-2"><strong>Order ID:</strong> <?= intval($sale->id) ?></div>
                <div class="mb-2"><strong>Customer:</strong> <?= htmlspecialchars($sale->customer_name) ?></div>
                <div class="mb-2"><strong>Date:</strong> <?= date('Y-m-d H:i', strtotime($sale->created_at)) ?></div>
                <div><strong>Status:</strong> <span id="orderBadge" class="badge <?= $sale->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= ucfirst($sale->status) ?></span></div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="border rounded p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h5 class="mb-0">Barcode Scanner</h5>
                        <p class="text-muted mb-0">Use camera scanning or manual input. Physical scanner input is supported.</p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm me-2" id="startScannerBtn">Start Camera</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="stopScannerBtn">Stop Camera</button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Barcode</label>
                    <div class="input-group">
                        <input type="text" id="barcodeInput" class="form-control" placeholder="Scan or enter barcode" autocomplete="off">
                        <button type="button" class="btn btn-primary" id="lookupBatchBtn">Fetch Batch</button>
                    </div>
                    <div class="form-text">Scan from the camera, type barcode, or use a physical scanner then press Enter.</div>
                </div>

                <div id="qrReaderContainer" class="mb-3 d-none">
                    <div id="qr-reader" style="width:100%; min-height:320px;"></div>
                </div>

                <div id="batchDetailsCard" class="border rounded p-3 d-none">
                    <h6 class="mb-3">Batch Details</h6>
                    <div class="row gy-2">
                        <div class="col-sm-6"><strong>Item:</strong> <span id="batchItemName"></span></div>
                        <div class="col-sm-6"><strong>Batch:</strong> <span id="batchNumber"></span></div>
                        <div class="col-sm-6"><strong>Available Qty:</strong> <span id="batchAvailableQty"></span></div>
                        <div class="col-sm-6"><strong>Remaining Order Qty:</strong> <span id="orderRemainingQty"></span></div>
                        <div class="col-sm-6"><strong>Ordered Qty:</strong> <span id="orderOrderedQty"></span></div>
                        <div class="col-sm-6"><strong>Dispatched Qty:</strong> <span id="orderDispatchedQty"></span></div>
                    </div>

                    <div class="row g-3 align-items-end mt-3">
                        <div class="col-md-4">
                            <label class="form-label">Dispatch Quantity</label>
                            <input type="number" id="qtyDispatch" class="form-control" min="1" value="1">
                        </div>
                        <div class="col-md-8 d-flex gap-2">
                            <button type="button" class="btn btn-success" id="dispatchBtn">Dispatch Item</button>
                            <button type="button" class="btn btn-outline-secondary" id="resetBatchBtn">Reset</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-box">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Order Items</h5>
            <p class="text-muted mb-0">Monitor the pending and dispatched quantities for this order.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="orderItemsTable">
            <thead class="table-secondary">
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Subcategory</th>
                    <th class="text-end">Ordered</th>
                    <th class="text-end">Dispatched</th>
                    <th class="text-end">Remaining</th>
                </tr>
            </thead>
            <tbody id="orderItemsBody">
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Loading order items...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-1">Dispatch History</h5>
            <p class="text-muted mb-0">Review all dispatched batches for this sale order.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="dispatchHistoryTable">
            <thead class="table-secondary">
                <tr>
                    <th>Batch</th>
                    <th>Item</th>
                    <th>Barcode</th>
                    <th class="text-end">Qty</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody id="dispatchHistoryBody">
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No dispatch history yet.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.7/minified/html5-qrcode.min.js"></script>
<script>
    var saleId = <?= intval($sale->id) ?>;
    var orderStatus = '<?= $sale->status ?>';
    var currentBatch = null;
    var html5QrCode = null;
    var scannerActive = false;

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function setOrderState(status) {
        orderStatus = status;
        $('#orderBadge').text(status.charAt(0).toUpperCase() + status.slice(1));
        $('#pageStatusBadge').text(status.charAt(0).toUpperCase() + status.slice(1));
        if (status === 'completed') {
            $('#pageStatusBadge').removeClass('bg-warning text-dark').addClass('bg-success');
            $('#orderBadge').removeClass('bg-warning text-dark').addClass('bg-success');
            $('#barcodeInput, #lookupBatchBtn, #startScannerBtn, #dispatchBtn').prop('disabled', true);
            stopScanner();
        }
    }

    function renderOrderItems(items) {
        var html = '';
        if (!items || items.length === 0) {
            html = '<tr><td colspan="6" class="text-center text-muted py-4">No order items found.</td></tr>';
        } else {
            items.forEach(function(item) {
                html += '<tr>';
                html += '<td>' + escapeHtml(item.item_name) + '</td>';
                html += '<td>' + escapeHtml(item.category_name || '') + '</td>';
                html += '<td>' + escapeHtml(item.subcategory_name || '') + '</td>';
                html += '<td class="text-end">' + item.ordered_qty + '</td>';
                html += '<td class="text-end">' + item.dispatched_qty + '</td>';
                html += '<td class="text-end">' + item.remaining_qty + '</td>';
                html += '</tr>';
            });
        }
        $('#orderItemsBody').html(html);
    }

    function renderDispatchHistory(history) {
        var html = '';
        if (!history || history.length === 0) {
            html = '<tr><td colspan="5" class="text-center text-muted py-4">No dispatch history yet.</td></tr>';
        } else {
            history.forEach(function(row) {
                html += '<tr>';
                html += '<td>' + escapeHtml(row.batch_no) + '</td>';
                html += '<td>' + escapeHtml(row.order_item_name || row.batch_item_name || '') + '</td>';
                html += '<td>' + escapeHtml(row.barcode) + '</td>';
                html += '<td class="text-end">' + parseInt(row.qty, 10) + '</td>';
                html += '<td>' + escapeHtml(row.created_at) + '</td>';
                html += '</tr>';
            });
        }
        $('#dispatchHistoryBody').html(html);
    }

    function clearBatchDetails() {
        currentBatch = null;
        $('#batchDetailsCard').addClass('d-none');
        $('#batchItemName').text('');
        $('#batchNumber').text('');
        $('#batchAvailableQty').text('');
        $('#orderRemainingQty').text('');
        $('#orderOrderedQty').text('');
        $('#orderDispatchedQty').text('');
        $('#qtyDispatch').val(1).removeAttr('max');
    }

    function loadOrderData() {
        $.ajax({
            url: '<?= site_url('saleout/get_order_data') ?>/' + saleId,
            method: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    renderOrderItems(res.data.items);
                    renderDispatchHistory(res.data.history);
                    setOrderState(res.data.status);
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to load order data.');
            }
        });
    }

    function startScanner() {
        if (orderStatus === 'completed') {
            showAlert('error', 'Order is already completed.');
            return;
        }
        if (scannerActive) {
            return;
        }

        $('#qrReaderContainer').removeClass('d-none');

        html5QrCode = new Html5Qrcode('qr-reader');
        html5QrCode.start({
                facingMode: 'environment'
            }, {
                fps: 10,
                qrbox: {
                    width: 280,
                    height: 280
                }
            },
            function(decodedText) {
                if (decodedText) {
                    $('#barcodeInput').val(decodedText);
                    fetchBatch();
                    stopScanner();
                }
            },
            function(errorMessage) {
                // scanning...
            }
        ).then(function() {
            scannerActive = true;
        }).catch(function(err) {
            $('#qrReaderContainer').addClass('d-none');
            showAlert('error', 'Unable to start camera scanning.');
        });
    }

    function stopScanner() {
        if (html5QrCode && scannerActive) {
            html5QrCode.stop().then(function() {
                html5QrCode.clear();
            }).catch(function() {
                // ignore stop errors
            });
        }
        scannerActive = false;
        $('#qrReaderContainer').addClass('d-none');
    }

    function fetchBatch() {
        var barcode = $('#barcodeInput').val().trim();
        if (barcode === '') {
            showAlert('error', 'Please enter a barcode to fetch batch.');
            return;
        }

        $.ajax({
            url: '<?= site_url('saleout/fetch_batch') ?>',
            method: 'POST',
            dataType: 'json',
            data: {
                sale_id: saleId,
                barcode: barcode
            },
            success: function(res) {
                if (res.status === 'success') {
                    currentBatch = res.data;
                    $('#batchDetailsCard').removeClass('d-none');
                    $('#batchItemName').text(res.data.item_name);
                    $('#batchNumber').text(res.data.batch.batch_no);
                    $('#batchAvailableQty').text(res.data.batch.available_qty);
                    $('#orderRemainingQty').text(res.data.remaining_order_qty);
                    $('#orderOrderedQty').text(res.data.ordered_qty);
                    $('#orderDispatchedQty').text(res.data.dispatched_qty);
                    var maxQty = Math.min(res.data.batch.available_qty, res.data.remaining_order_qty);
                    $('#qtyDispatch').attr('max', maxQty).val(maxQty > 0 ? 1 : 0);
                    if (maxQty <= 0) {
                        $('#qtyDispatch').prop('disabled', true);
                    } else {
                        $('#qtyDispatch').prop('disabled', false);
                    }
                    showAlert('success', 'Batch loaded successfully.');
                } else {
                    clearBatchDetails();
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to fetch batch details.');
            }
        });
    }

    function dispatchBatch() {
        if (!currentBatch) {
            showAlert('error', 'Please load a batch before dispatching.');
            return;
        }

        var qty = parseInt($('#qtyDispatch').val(), 10);
        if (isNaN(qty) || qty <= 0) {
            showAlert('error', 'Please enter a valid dispatch quantity.');
            return;
        }

        var maxQty = parseInt($('#qtyDispatch').attr('max') || 0, 10);
        if (maxQty > 0 && qty > maxQty) {
            showAlert('error', 'Quantity cannot exceed the available or remaining order quantity.');
            return;
        }

        $.ajax({
            url: '<?= site_url('saleout/dispatch') ?>',
            method: 'POST',
            dataType: 'json',
            data: {
                sale_id: saleId,
                sale_item_id: currentBatch.sale_item_id,
                stock_in_id: currentBatch.batch.id,
                barcode: currentBatch.batch.barcode,
                qty: qty
            },
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('success', res.message);
                    clearBatchDetails();
                    $('#barcodeInput').val('');
                    loadOrderData();
                    if (res.order_completed) {
                        setOrderState('completed');
                    }
                } else {
                    showAlert('error', res.message);
                }
            },
            error: function() {
                showAlert('error', 'Unable to save dispatch.');
            }
        });
    }

    $(document).ready(function() {
        loadOrderData();

        $('#lookupBatchBtn').on('click', function() {
            fetchBatch();
        });

        $('#barcodeInput').on('keypress', function(e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                fetchBatch();
            }
        });

        $('#dispatchBtn').on('click', function() {
            dispatchBatch();
        });

        $('#resetBatchBtn').on('click', function() {
            clearBatchDetails();
            $('#barcodeInput').val('').focus();
        });

        $('#startScannerBtn').on('click', function() {
            startScanner();
        });

        $('#stopScannerBtn').on('click', function() {
            stopScanner();
        });

        if (orderStatus === 'completed') {
            setOrderState('completed');
        }
    });
</script>