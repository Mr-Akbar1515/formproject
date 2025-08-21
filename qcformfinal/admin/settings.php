<?php
require_once 'auth.php';
$page_title = 'General Settings';

// Fungsi untuk mengupdate setting di database
function update_setting($pdo, $key, $value) {
    $sql = "UPDATE app_settings SET setting_value = ? WHERE setting_key = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$value, $key]);
}

// Proses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Update nama perusahaan dan judul laporan
        update_setting($pdo, 'company_name', $_POST['company_name']);
        update_setting($pdo, 'report_title', $_POST['report_title']);

        // Proses upload logo jika ada file baru
        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/'; // Path relatif dari folder admin ke folder uploads
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_info = pathinfo($_FILES['company_logo']['name']);
            $extension = $file_info['extension'];
            $new_filename = 'logo.' . $extension;
            $destination = $upload_dir . $new_filename;

            // Pindahkan file yang diupload
            if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $destination)) {
                // Simpan path relatif dari root proyek
                $db_path = 'uploads/' . $new_filename;
                update_setting($pdo, 'company_logo', $db_path);
            } else {
                throw new Exception("Failed to move uploaded file.");
            }
        }

        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Settings updated successfully.'];

    } catch (Exception $e) {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Error updating settings: ' . $e->getMessage()];
    }

    // Redirect untuk menghindari resubmission form
    header('Location: settings.php');
    exit;
}


// Ambil pengaturan saat ini dari database
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings");
    $settings_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $settings = [
        'company_name' => $settings_raw['company_name'] ?? '',
        'company_logo' => $settings_raw['company_logo'] ?? '',
        'report_title' => $settings_raw['report_title'] ?? '',
    ];
} catch (PDOException $e) {
    die("Error fetching settings: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - QC Form System</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; display: flex; }
        .sidebar { width: 250px; background-color: #343a40; color: #fff; height: 100vh; padding: 20px; box-sizing: border-box; }
        .sidebar h2 { color: #fff; text-align: center; border-bottom: 1px solid #495057; padding-bottom: 10px; margin-top: 0; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar ul li a { display: block; padding: 12px 15px; color: #adb5bd; text-decoration: none; border-radius: 4px; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #495057; color: #fff; }
        .main-content { flex-grow: 1; padding: 30px; box-sizing: border-box; }
        .header { display: flex; justify-content: space-between; align-items: center; background-color: #fff; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 24px; }
        .content-card { background-color: #fff; padding: 30px; border-radius: 8px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], input[type="file"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 10px 20px; border-radius: 4px; text-decoration: none; color: #fff; border: none; cursor: pointer; }
        .btn-success { background-color: #28a745; }
        .current-logo { max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 5px; margin-top: 10px; }
        .flash-message { padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #fff; }
        .flash-message.success { background-color: #28a745; }
        .flash-message.error { background-color: #dc3545; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>QC Admin</h2>
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="manage_checklist.php">Manage Checklist</a></li>
            <li><a href="settings.php" class="active">General Settings</a></li>
            <li><a href="view_reports.php">View Reports</a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="header">
            <h1><?php echo $page_title; ?></h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="flash-message <?php echo htmlspecialchars($_SESSION['flash_message']['type']); ?>">
                <?php echo htmlspecialchars($_SESSION['flash_message']['message']); unset($_SESSION['flash_message']); ?>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <form action="settings.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="company_name">Company Name</label>
                    <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="report_title">Default Report Title</label>
                    <input type="text" id="report_title" name="report_title" value="<?php echo htmlspecialchars($settings['report_title']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="company_logo">Company Logo</label>
                    <p>Current Logo:</p>
                    <?php if (!empty($settings['company_logo']) && file_exists('../' . $settings['company_logo'])): ?>
                        <img src="../<?php echo htmlspecialchars($settings['company_logo']); ?>?v=<?php echo time(); ?>" alt="Current Logo" class="current-logo">
                    <?php else: ?>
                        <p>No logo uploaded.</p>
                    <?php endif; ?>
                    <br><br>
                    <label for="company_logo">Upload New Logo (optional):</label>
                    <input type="file" id="company_logo" name="company_logo" accept="image/png, image/jpeg, image/gif">
                    <small>Upload a new file to replace the current logo. Recommended format: PNG with transparent background.</small>
                </div>

                <button type="submit" class="btn btn-success">Save Settings</button>
            </form>
        </div>
    </div>
</body>
</html>
