    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-boxes-stacked"></i>
            <span>IMS</span>
            <button class="sidebar-close" id="sidebarClose">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <nav class="sidebar-nav">

            <?php
            $perm_map = [];
            foreach ($permissions as $p) {
                $perm_map[$p->module] = $p;
            }

            function isInventoryActive($controller)
            {
                return in_array($controller, ['categories', 'subcategories', 'items', 'units']);
            }

            function isStockActive($controller)
            {
                return in_array($controller, ['stockin', 'stockout']);
            }
            ?>

            <div class="nav-label">Main</div>

            <a href="<?= site_url('dashboard') ?>"
                class="nav-link-item <?= $controller == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>

            <?php if (!empty($perm_map['users']) && $perm_map['users']->can_view || !empty($perm_map['customers']) && $perm_map['customers']->can_view || !empty($perm_map['permissions']) && $perm_map['permissions']->can_view): ?>
                <div class="nav-label mt-2">Administration</div>

                <div class="nav-dropdown <?= in_array($controller, ['users', 'customers', 'permissions']) ? 'open' : '' ?>">

                    <button class="nav-dropdown-toggle" type="button">
                        <div>
                            <span>User Management</span>
                        </div>

                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </button>

                    <div class="nav-dropdown-menu">

                        <?php if (!empty($perm_map['users']) && $perm_map['users']->can_view): ?>
                            <a href="<?= site_url('users') ?>"
                                class="nav-link-item <?= $controller == 'users' ? 'active' : '' ?>">
                                <i class="fas fa-users"></i>
                                <span>Users</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($perm_map['customers']) && $perm_map['customers']->can_view): ?>
                            <a href="<?= site_url('customers') ?>"
                                class="nav-link-item <?= $controller == 'customers' ? 'active' : '' ?>">
                                <i class="fas fa-user-friends"></i>
                                <span>Customers</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($perm_map['permissions']) && $perm_map['permissions']->can_view): ?>
                            <a href="<?= site_url('permissions') ?>"
                                class="nav-link-item <?= $controller == 'permissions' ? 'active' : '' ?>">
                                <i class="fas fa-shield-alt"></i>
                                <span>Permissions</span>
                            </a>
                        <?php endif; ?>

                    </div>
                </div>
            <?php endif; ?>

            <div class="nav-label mt-2">Inventory</div>

            <div class="nav-dropdown <?= isInventoryActive($controller) ? 'open' : '' ?>">

                <button class="nav-dropdown-toggle" type="button">
                    <div>
                        <span>Inventory Master</span>
                    </div>

                    <i class="fas fa-chevron-down dropdown-arrow"></i>
                </button>

                <div class="nav-dropdown-menu">

                    <?php if (!empty($perm_map['categories']) && $perm_map['categories']->can_view): ?>
                        <a href="<?= site_url('categories') ?>"
                            class="nav-link-item <?= $controller == 'categories' ? 'active' : '' ?>">
                            <i class="fas fa-layer-group"></i>
                            <span>Categories</span>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($perm_map['subcategories']) && $perm_map['subcategories']->can_view): ?>
                        <a href="<?= site_url('subcategories') ?>"
                            class="nav-link-item <?= $controller == 'subcategories' ? 'active' : '' ?>">
                            <i class="fas fa-sitemap"></i>
                            <span>Subcategories</span>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($perm_map['items']) && $perm_map['items']->can_view): ?>
                        <a href="<?= site_url('items') ?>"
                            class="nav-link-item <?= $controller == 'items' ? 'active' : '' ?>">
                            <i class="fas fa-cube"></i>
                            <span>Items</span>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($perm_map['units']) && $perm_map['units']->can_view): ?>
                        <a href="<?= site_url('units') ?>"
                            class="nav-link-item <?= $controller == 'units' ? 'active' : '' ?>">
                            <i class="fas fa-ruler-combined"></i>
                            <span>Units</span>
                        </a>
                    <?php endif; ?>

                </div>
            </div>

            <div class="nav-dropdown <?= isStockActive($controller) ? 'open' : '' ?>">

                <button class="nav-dropdown-toggle" type="button">
                    <div>
                        <span>Stock Management</span>
                    </div>

                    <i class="fas fa-chevron-down dropdown-arrow"></i>
                </button>

                <div class="nav-dropdown-menu">

                    <?php if (!empty($perm_map['stockin']) && $perm_map['stockin']->can_view): ?>
                        <a href="<?= site_url('stockin') ?>"
                            class="nav-link-item <?= $controller == 'stockin' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-down"></i>
                            <span>Stock IN</span>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($perm_map['stockout']) && $perm_map['stockout']->can_view): ?>
                        <a href="<?= site_url('stockout') ?>"
                            class="nav-link-item <?= $controller == 'stockout' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-up"></i>
                            <span>Stock OUT</span>
                        </a>
                    <?php endif; ?>


                </div>
            </div>

            <?php if (!empty($perm_map['sales']) && $perm_map['sales']->can_view): ?>

                <div class="nav-dropdown <?= in_array($controller, ['sales', 'saleout']) ? 'open' : '' ?>">

                    <button class="nav-dropdown-toggle" type="button">
                        <div>
                            <span>Sales</span>
                        </div>

                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </button>

                    <div class="nav-dropdown-menu">

                        <a href="<?= site_url('sales') ?>"
                            class="nav-link-item <?= $controller == 'sales' && $currentMethod == 'index' ? 'active' : '' ?>">
                            <i class="fas fa-cart-plus"></i>
                            <span>New Sale</span>
                        </a>

                        <a href="<?= site_url('sales/history') ?>"
                            class="nav-link-item <?= $controller == 'sales' && $currentMethod == 'history' ? 'active' : '' ?>">
                            <i class="fas fa-history"></i>
                            <span>Sales History</span>
                        </a>

                        <?php if (!empty($perm_map['saleout']) && $perm_map['saleout']->can_view): ?>
                            <a href="<?= site_url('saleout') ?>"
                                class="nav-link-item <?= $controller == 'saleout' && in_array($currentMethod, ['index', 'process']) ? 'active' : '' ?>">
                                <i class="fas fa-box-open"></i>
                                <span>Sale Out</span>
                            </a>
                            <a href="<?= site_url('saleout/history') ?>"
                                class="nav-link-item <?= $controller == 'saleout' && $currentMethod == 'history' ? 'active' : '' ?>">
                                <i class="fas fa-clock"></i>
                                <span>Sale Out History</span>
                            </a>
                        <?php endif; ?>

                    </div>
                </div>

            <?php endif; ?>

        </nav>
    </aside>