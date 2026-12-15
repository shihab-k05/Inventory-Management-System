<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="login-page">

<div class="login-wrapper">
    <div class="login-card">
        <!-- Logo / Brand -->
        <div class="login-brand">
            <div class="brand-icon">
                <i class="fas fa-boxes-stacked"></i>
            </div>
            <h2>Inventory MS</h2>
            <p>Sign in to your account</p>
        </div>

        <!-- Alert box (shown on error) -->
        <div id="alertBox" class="alert d-none" role="alert"></div>

        <!-- Login Form -->
        <form id="loginForm">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" id="email" class="form-control" placeholder="admin@ims.com" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-login" id="loginBtn">
                <span id="btnText"><i class="fas fa-sign-in-alt me-2"></i>Sign In</span>
                <span id="btnLoader" class="d-none">
                    <span class="spinner-border spinner-border-sm me-2"></span>Please wait...
                </span>
            </button>
        </form>

        <div class="login-hint mt-3 text-center">
            <small class="text-muted">
                Demo: <strong>admin@ims.com</strong> / password: <strong>password</strong>
            </small>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script>
$(document).ready(function() {
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();

        // Show loader
        $('#btnText').addClass('d-none');
        $('#btnLoader').removeClass('d-none');
        $('#alertBox').addClass('d-none');

        $.ajax({
            url: '<?= site_url("auth/login") ?>',
            method: 'POST',
            data: {
                email: $('#email').val(),
                password: $('#password').val()
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.location.href = '<?= site_url("dashboard") ?>';
                } else {
                    $('#alertBox').removeClass('d-none alert-success').addClass('alert-danger').html('<i class="fas fa-exclamation-circle me-2"></i>' + res.message);
                }
            },
            error: function() {
                $('#alertBox').removeClass('d-none').addClass('alert-danger').html('Something went wrong. Try again.');
            },
            complete: function() {
                $('#btnText').removeClass('d-none');
                $('#btnLoader').addClass('d-none');
            }
        });
    });
});
</script>
</body>
</html>
