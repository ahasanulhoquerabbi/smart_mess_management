<?php
/**
 * Installation Wizard UI
 * Smart House & Mess Management System
 */

$lockFile = __DIR__ . '/../config/installed.lock';
if (file_exists($lockFile)) {
    die("<!DOCTYPE html>
    <html lang='bn'>
    <head><meta charset='UTF-8'><title>ইন্সটলেশন সম্পন্ন</title>
    <link rel='stylesheet' href='../assets/css/bootstrap.min.css'>
    <style>body{font-family:sans-serif; background:#f4f6f9; display:flex; align-items:center; justify-content:center; height:100vh;}</style>
    </head>
    <body>
        <div class='card text-center p-5 shadow-sm' style='max-width:500px;'>
            <div class='text-success mb-3' style='font-size: 3rem;'>✓</div>
            <h3>সিস্টেম ইতিমধ্যে ইন্সটল করা হয়েছে!</h3>
            <p class='text-muted'>নিরাপত্তার স্বার্থে ইন্সটলেশন লক করা রয়েছে। পুনরায় ইন্সটল করতে চাইলে <code>config/installed.lock</code> ফাইলটি ডিলিট করুন।</p>
            <a href='../login.php' class='btn btn-primary mt-3'>লগইন পেজে যান</a>
        </div>
    </body>
    </html>");
}

// Check PHP requirements
$phpVersion = PHP_VERSION;
$phpPass = version_compare($phpVersion, '7.4.0', '>=');
$pdoPass = extension_loaded('pdo');
$pdoMysqlPass = extension_loaded('pdo_mysql');
$configWritable = is_writable(__DIR__ . '/../config');
$uploadsWritable = is_writable(__DIR__ . '/../uploads') || @mkdir(__DIR__ . '/../uploads', 0755, true);
$backupsWritable = is_writable(__DIR__ . '/../backups') || @mkdir(__DIR__ . '/../backups', 0755, true);

$allServerPass = ($phpPass && $pdoPass && $pdoMysqlPass && $configWritable);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ইনস্টলেশন উইজার্ড - স্মার্ট হাউস & মেস ম্যানেজমেন্ট</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/install.css">
</head>
<body>
    <div class="installer-card">
        <div class="installer-header">
            <h2><i class="fas fa-magic me-2"></i>স্মার্ট হাউস & মেস ম্যানেজমেন্ট সিস্টেম</h2>
            <small>সহজ ইনস্টলেশন উইজার্ড (InfinityFree & Localhost Compatible)</small>
        </div>

        <div class="installer-body">
            <!-- Step Indicators -->
            <div class="step-indicator mb-4">
                <div class="step-item active" id="step-dot-1">১</div>
                <div class="step-item" id="step-dot-2">২</div>
                <div class="step-item" id="step-dot-3">৩</div>
                <div class="step-item" id="step-dot-4">৪</div>
            </div>

            <!-- STEP 1: Server Requirements -->
            <div class="step-content" id="step-1">
                <h4 class="mb-3 text-primary"><i class="fas fa-server me-2"></i>ধাপ ১: সার্ভার রিকোয়ারমেন্ট যাচাই</h4>
                <div class="border rounded p-3 mb-4">
                    <div class="check-list-item">
                        <span>PHP Version (>= 7.4)</span>
                        <span class="<?php echo $phpPass ? 'status-pass' : 'status-fail'; ?>">
                            <?php echo $phpVersion; ?> <?php echo $phpPass ? '✓ Pass' : '✗ Fail'; ?>
                        </span>
                    </div>
                    <div class="check-list-item">
                        <span>PHP PDO Extension</span>
                        <span class="<?php echo $pdoPass ? 'status-pass' : 'status-fail'; ?>">
                            <?php echo $pdoPass ? '✓ Enabled' : '✗ Disabled'; ?>
                        </span>
                    </div>
                    <div class="check-list-item">
                        <span>PDO MySQL Driver</span>
                        <span class="<?php echo $pdoMysqlPass ? 'status-pass' : 'status-fail'; ?>">
                            <?php echo $pdoMysqlPass ? '✓ Enabled' : '✗ Disabled'; ?>
                        </span>
                    </div>
                    <div class="check-list-item">
                        <span>Config Directory Write Permission</span>
                        <span class="<?php echo $configWritable ? 'status-pass' : 'status-fail'; ?>">
                            <?php echo $configWritable ? '✓ Writable' : '✗ Not Writable'; ?>
                        </span>
                    </div>
                </div>

                <?php if ($allServerPass): ?>
                    <button class="btn btn-primary w-100 py-2" onclick="goToStep(2)">পরবর্তী ধাপ: ডাটাবেস কনফিগারেশন <i class="fas fa-arrow-right ms-2"></i></button>
                <?php else: ?>
                    <div class="alert alert-danger mb-0">সার্ভার রিকোয়ারমেন্ট পূরণ হয়নি। অনুগ্রহ করে হোস্টিং সেটিং থেকে PHP PDO/Permissions ঠিক করুন।</div>
                <?php endif; ?>
            </div>

            <!-- STEP 2: Database Setup -->
            <div class="step-content d-none" id="step-2">
                <h4 class="mb-3 text-primary"><i class="fas fa-database me-2"></i>ধাপ ২: ডাটাবেস সংযোগ কনফিগারেশন</h4>
                <p class="text-muted small mb-3">Localhost (XAMPP)-এর জন্য <code>Host: localhost</code>, <code>Username: root</code> এবং Password খালি রাখুন।</p>

                <form id="db-form" onsubmit="event.preventDefault(); testDatabase();">
                    <div class="mb-3">
                        <label class="form-label fw-bold">MySQL Hostname</label>
                        <input type="text" class="form-control" name="db_host" id="db_host" value="localhost" placeholder="localhost or sql200.epizy.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Database Name</label>
                        <input type="text" class="form-control" name="db_name" id="db_name" placeholder="e.g. smart_mess_db" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Database Username</label>
                        <input type="text" class="form-control" name="db_user" id="db_user" value="root" placeholder="e.g. root" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Database Password</label>
                        <input type="password" class="form-control" name="db_pass" id="db_pass" placeholder="MySQL Password (Leave empty for XAMPP default)">
                    </div>

                    <div id="db-error" class="alert alert-danger d-none mb-3"></div>

                    <div class="d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary" onclick="goToStep(1)"><i class="fas fa-arrow-left me-1"></i> পেছনে</button>
                        <button type="submit" class="btn btn-primary" id="btn-test-db">কানেকশন টেস্ট ও টেবিল তৈরি করুন <i class="fas fa-database ms-1"></i></button>
                    </div>
                </form>
            </div>

            <!-- STEP 3: Super Admin Setup -->
            <div class="step-content d-none" id="step-3">
                <h4 class="mb-3 text-primary"><i class="fas fa-user-shield me-2"></i>ধাপ ৩: সুপার এডমিন অ্যাকাউন্ট তৈরি</h4>
                <p class="text-muted small mb-3">সুপার এডমিন হিসেবে সিস্টেম লগইন করার জন্য অ্যাকাউন্ট তৈরি করুন।</p>

                <form id="admin-form" onsubmit="event.preventDefault(); createSuperAdmin();">
                    <div class="mb-3">
                        <label class="form-label fw-bold">সুপার এডমিনের নাম</label>
                        <input type="text" class="form-control" name="admin_name" required placeholder="e.g. Admin Manager">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">মোবাইল নম্বর</label>
                            <input type="text" class="form-control" name="admin_mobile" required placeholder="01700000000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">ইমেইল এড্রেস</label>
                            <input type="email" class="form-control" name="admin_email" required placeholder="admin@example.com">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ইউজারনেম (Username)</label>
                        <input type="text" class="form-control" name="admin_username" required placeholder="admin">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">পাসওয়ার্ড</label>
                            <input type="password" class="form-control" name="admin_password" required placeholder="******">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">কনফার্ম পাসওয়ার্ড</label>
                            <input type="password" class="form-control" name="admin_password_confirm" required placeholder="******">
                        </div>
                    </div>

                    <div id="admin-error" class="alert alert-danger d-none mb-3"></div>

                    <div class="d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary" onclick="goToStep(2)"><i class="fas fa-arrow-left me-1"></i> পেছনে</button>
                        <button type="submit" class="btn btn-success" id="btn-create-admin">ইনস্টলেশন সম্পূর্ণ করুন <i class="fas fa-check-circle ms-1"></i></button>
                    </div>
                </form>
            </div>

            <!-- STEP 4: Installation Finish -->
            <div class="step-content d-none text-center py-4" id="step-4">
                <div class="text-success mb-3" style="font-size: 4rem;"><i class="fas fa-check-circle"></i></div>
                <h3 class="fw-bold text-success">অভিনন্দন! ইনস্টলেশন সফলভাবে সম্পন্ন হয়েছে।</h3>
                <p class="text-muted">আপনার নতুন ড্যাশবোর্ডে রিডাইরেক্ট করা হচ্ছে...</p>
                <a href="../admin/dashboard.php" id="btn-goto-dashboard" class="btn btn-primary btn-lg px-5 mt-3"><i class="fas fa-sign-in-alt me-2"></i>ড্যাশবোর্ডে প্রবেশ করুন</a>
            </div>
        </div>
    </div>

    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <script>
        function goToStep(step) {
            document.querySelectorAll('.step-content').forEach(el => el.classList.add('d-none'));
            document.getElementById('step-' + step).classList.remove('d-none');

            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('step-dot-' + i);
                if (i < step) {
                    dot.className = 'step-item completed';
                } else if (i === step) {
                    dot.className = 'step-item active';
                } else {
                    dot.className = 'step-item';
                }
            }
        }

        function testDatabase() {
            const btn = $('#btn-test-db');
            const errBox = $('#db-error');
            errBox.addClass('d-none');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> সংযোগ যাচাই ও টেবিল তৈরি হচ্ছে...');

            $.ajax({
                url: 'process.php?action=test_and_import',
                type: 'POST',
                data: $('#db-form').serialize(),
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('কানেকশন টেস্ট ও টেবিল তৈরি করুন <i class="fas fa-database ms-1"></i>');
                    if (res.success) {
                        goToStep(3);
                    } else {
                        errBox.removeClass('d-none').text(res.message);
                    }
                },
                error: function() {
                    btn.prop('disabled', false).html('কানেকশন টেস্ট ও টেবিল তৈরি করুন <i class="fas fa-database ms-1"></i>');
                    errBox.removeClass('d-none').text('সার্ভারের সাথে সংযোগ স্থাপন সম্ভব হয়নি।');
                }
            });
        }

        function createSuperAdmin() {
            const btn = $('#btn-create-admin');
            const errBox = $('#admin-error');
            errBox.addClass('d-none');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> সেভ হচ্ছে...');

            $.ajax({
                url: 'process.php?action=create_admin',
                type: 'POST',
                data: $('#admin-form').serialize(),
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('ইনস্টলেশন সম্পূর্ণ করুন <i class="fas fa-check-circle ms-1"></i>');
                    if (res.success) {
                        goToStep(4);
                        if (res.redirect) {
                            $('#btn-goto-dashboard').attr('href', res.redirect);
                            setTimeout(function() {
                                window.location.href = res.redirect;
                            }, 1000);
                        }
                    } else {
                        errBox.removeClass('d-none').text(res.message);
                    }
                },
                error: function() {
                    btn.prop('disabled', false).html('ইনস্টলেশন সম্পূর্ণ করুন <i class="fas fa-check-circle ms-1"></i>');
                    errBox.removeClass('d-none').text('সার্ভারে সমস্যা হয়েছে।');
                }
            });
        }
    </script>
</body>
</html>
