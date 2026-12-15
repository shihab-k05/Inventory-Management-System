<div class="page-header">
    <h4><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h4>
    <p class="text-muted">Welcome back, <?= htmlspecialchars($user_name) ?>!</p>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">

    <div class="col-xl-3 col-sm-6 col-6">
        <div class="stat-card stat-blue">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <h3><?= $total_users ?></h3>
                <p>Total Users</p>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 col-6">
        <div class="stat-card stat-green">
            <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
            <div class="stat-info">
                <h3><?= $total_categories ?></h3>
                <p>Categories</p>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 col-6">
        <div class="stat-card stat-orange">
            <div class="stat-icon"><i class="fas fa-list-tree"></i></div>
            <div class="stat-info">
                <h3><?= $total_subcategories ?></h3>
                <p>Subcategories</p>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 col-6">
        <div class="stat-card stat-purple">
            <div class="stat-icon"><i class="fas fa-cube"></i></div>
            <div class="stat-info">
                <h3><?= $total_items ?></h3>
                <p>Total Items</p>
            </div>
        </div>
    </div>

</div>

<!-- Quick Links -->
<div class="row g-4">
    <div class="col-12">
        <div class="card-box">
            <h5 class="mb-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('categories') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-plus me-1"></i>Add Category
                </a>
                <a href="<?= site_url('subcategories') ?>" class="btn btn-outline-success btn-sm">
                    <i class="fas fa-plus me-1"></i>Add Subcategory
                </a>
                <a href="<?= site_url('items') ?>" class="btn btn-outline-info btn-sm">
                    <i class="fas fa-plus me-1"></i>Add Item
                </a>
                <?php if ($user_role === 'admin'): ?>
                <a href="<?= site_url('users') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-user-plus me-1"></i>Add User
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
