<?php
require_once 'auth.php';

// Inisialisasi variabel
$item = [
    'id' => '',
    'item_title' => '',
    'display_order' => 0,
    'is_active' => 1
];
$page_title = 'Add New Checklist Item';
$is_edit_mode = false;

// Cek apakah mode edit
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit_mode = true;
    $item_id = $_GET['id'];
    $page_title = 'Edit Checklist Item';

    // Ambil data item dari DB
    try {
        $stmt = $pdo->prepare("SELECT id, item_title, display_order, is_active FROM form_checklist_items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'Checklist item not found.'];
            header('Location: manage_checklist.php');
            exit;
        }
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Proses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_title = $_POST['item_title'] ?? '';
    $display_order = $_POST['display_order'] ?? 0;
    $is_active = $_POST['is_active'] ?? 0;

    if (empty($item_title)) {
        $error = 'Item Title is required.';
    } else {
        try {
            if ($is_edit_mode) {
                // UPDATE item
                $item_id = $_POST['id'];
                $sql = "UPDATE form_checklist_items SET item_title = ?, display_order = ?, is_active = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$item_title, $display_order, $is_active, $item_id]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Checklist item updated successfully.'];
            } else {
                // INSERT item baru
                $sql = "INSERT INTO form_checklist_items (item_title, display_order, is_active) VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$item_title, $display_order, $is_active]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Checklist item added successfully.'];
            }
            header('Location: manage_checklist.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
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
        input[type="text"], input[type="number"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 10px 20px; border-radius: 4px; text-decoration: none; color: #fff; border: none; cursor: pointer; }
        .btn-success { background-color: #28a745; }
        .btn-secondary { background-color: #6c757d; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>QC Admin</h2>
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="manage_checklist.php" class="active">Manage Checklist</a></li>
            <li><a href="settings.php">General Settings</a></li>
            <li><a href="view_reports.php">View Reports</a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="header">
            <h1><?php echo $page_title; ?></h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="content-card">
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="edit_checklist_item.php<?php echo $is_edit_mode ? '?id=' . $item['id'] : ''; ?>" method="post">
                <?php if ($is_edit_mode): ?>
                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="item_title">Item Title</label>
                    <input type="text" id="item_title" name="item_title" value="<?php echo htmlspecialchars($item['item_title']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="display_order">Display Order</label>
                    <input type="number" id="display_order" name="display_order" value="<?php echo htmlspecialchars($item['display_order']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <label><input type="radio" name="is_active" value="1" <?php echo ($item['is_active'] == 1) ? 'checked' : ''; ?>> Active</label>
                    <label><input type="radio" name="is_active" value="0" <?php echo ($item['is_active'] == 0) ? 'checked' : ''; ?>> Inactive</label>
                </div>

                <button type="submit" class="btn btn-success">Save Item</button>
                <a href="manage_checklist.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>
