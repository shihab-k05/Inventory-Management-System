<div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div>
        <h4><i class="fas fa-box-open me-2"></i>Sale Out</h4>
        <p class="text-muted mb-0">View pending sales orders and open them for warehouse dispatch.</p>
    </div>
</div>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="pendingOrdersTable">
            <thead class="table-dark">
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Total Items</th>
                    <th>Date</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= intval($order->id) ?></td>
                            <td><?= htmlspecialchars($order->customer_name) ?></td>
                            <td><?= intval($order->total_items) ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($order->created_at)) ?></td>
                            <td class="text-center">
                                <a href="<?= site_url('saleout/process/' . intval($order->id)) ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-play me-1"></i>Process Order
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No pending sale orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#pendingOrdersTable').DataTable({
            pageLength: 10,
            order: [
                [0, 'desc']
            ],
        });
    });
</script>