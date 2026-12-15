<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' | IMS' : 'Inventory Management System' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>

<body>

    <!-- ===== TOP NAVBAR ===== -->
    <nav class="top-navbar">
        <div class="navbar-left">
            <!-- Hamburger: visible on mobile -->
            <button class="hamburger-btn" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <span class="brand-text">
                <i class="fas fa-boxes-stacked"></i>
                <span class="brand-label">Inventory MS</span>
            </span>
        </div>
        <div class="navbar-right">
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                <div class="user-details d-none d-sm-block">
                    <span class="user-name"><?= htmlspecialchars($user_name) ?></span>
                    <span class="user-role"><?= ucfirst($user_role) ?></span>
                </div>
            </div>
            <a href="<?= site_url('logout') ?>" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span class="d-none d-sm-inline ms-1">Logout</span>
            </a>
        </div>
    </nav>

    <!-- ===== SIDEBAR OVERLAY (mobile) ===== -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ===== SIDEBAR ===== -->
    <?php
    $controller = strtolower($this->router->class);
    $currentMethod = strtolower($this->router->method);
    ?>

    <?php $this->load->view('layouts/side_bar', get_defined_vars()); ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="page-wrapper" id="pageWrapper">
        <div class="page-content">

            <!-- Toast container -->
            <div id="toastContainer"></div>

            <!-- Actual page view is loaded here -->
            <?php $this->load->view($page_view, isset($page_data) ? $page_data : get_defined_vars()); ?>

        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="<?= base_url('assets/js/app.js') ?>"></script>

</body>

</html>