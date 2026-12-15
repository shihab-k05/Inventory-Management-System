<?php
$can_add = false;
$can_edit = false;
$can_delete = false;
foreach ($permissions as $p) {
    if ($p->module == 'customers') {
        $can_add    = $p->can_add;
        $can_edit   = $p->can_edit;
        $can_delete = $p->can_delete;
    }
}
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4><i class="fas fa-user-friends me-2"></i>Customers</h4>
        <p class="text-muted">Manage customer records and contact details</p>
    </div>
    <?php if ($can_add): ?>
        <button class="btn btn-primary" onclick="openModal()">
            <i class="fas fa-plus me-1"></i>Add Customer
        </button>
    <?php endif; ?>
</div>

<div class="card-box">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>GST Status</th>
                <th>GST Number</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $i => $c): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($c->name) ?></td>
                    <td>
                        <?php if (!empty($c->has_gst)): ?>
                            <span class="badge bg-success">GST Enabled</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">No GST</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $c->gst_number ?></td>
                    <td><?= htmlspecialchars($c->email) ?></td>
                    <td><?= htmlspecialchars($c->phone) ?></td>
                    <td><?= nl2br(htmlspecialchars($c->address)) ?></td>
                    <td><span class="badge <?= $c->status ? 'bg-success' : 'bg-secondary' ?>"><?= $c->status ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <?php if ($can_edit): ?>
                            <button class="btn btn-sm btn-warning" onclick="editCustomer(<?= $c->id ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                        <?php endif; ?>
                        <?php if ($can_delete): ?>
                            <button class="btn btn-sm btn-danger" onclick="deleteCustomer(<?= $c->id ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="customerModalTitle"><i class="fas fa-user-friends me-2"></i>Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="customerForm">
                    <input type="hidden" name="id" id="customerId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" id="customerName" class="form-control" placeholder="Customer name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="customerEmail" class="form-control" placeholder="Email address">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" id="customerPhone" class="form-control" placeholder="Phone number">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="customerHasGst" name="has_gst" value="1">
                                <label class="form-check-label" for="customerHasGst">
                                    Has GST
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6" id="gstNumberGroup" style="display:none;">
                            <label class="form-label">GST Number</label>
                            <input type="text" name="gst_number" id="customerGstNumber" class="form-control" placeholder="GST number" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="customerStatus" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="customerAddress" class="form-control" rows="3" placeholder="Customer address"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCustomer()">
                    <i class="fas fa-save me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {

    $('#customerTable').DataTable({
        pageLength: 10
    });

    $(document).on('change', '#customerHasGst', function() {
        toggleGstField();
    });

});

function toggleGstField() {
    const isChecked = $('#customerHasGst').is(':checked');
    $('#gstNumberGroup').toggle(isChecked);
    if (!isChecked) {
        $('#customerGstNumber').val('');
    }
}

function openModal() {
    $('#customerForm')[0].reset();
    $('#customerId').val('');
    $('#customerHasGst').prop('checked', false);
    toggleGstField();
    $('#customerModalTitle').html('<i class="fas fa-user-friends me-2"></i>Add Customer');
    $('#customerModal').modal('show');
}

function editCustomer(id) {
    $.ajax({
        url: '<?= site_url("customers/edit/") ?>' + id,
        dataType: 'json',
        success: function(c) {
            $('#customerId').val(c.id);
            $('#customerName').val(c.name);
            $('#customerEmail').val(c.email);
            $('#customerPhone').val(c.phone);
            $('#customerAddress').val(c.address);
            $('#customerStatus').val(c.status);
            $('#customerHasGst').prop('checked', parseInt(c.has_gst) === 1);
            $('#customerGstNumber').val(c.gst_number || '');
            toggleGstField();
            $('#customerModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Customer');
            $('#customerModal').modal('show');
        }
    });
}

function saveCustomer() {
    toggleGstField();
    $.ajax({
        url: '<?= site_url("customers/save") ?>',
        method: 'POST',
        data: $('#customerForm').serialize(),
        dataType: 'json',
        success: function(res) {
            showAlert(res.status, res.message);
            if (res.status === 'success') {
                $('#customerModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            }
        }
    });
}

function deleteCustomer(id) {
    if (confirm('Delete this customer record?')) {
        $.ajax({
            url: '<?= site_url("customers/delete/") ?>' + id,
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