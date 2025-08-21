<?php
require_once 'auth.php';
$page_title = 'Manage Checklist Items';

try {
    // Mengambil semua item checklist dari database, diurutkan berdasarkan display_order
    $stmt = $pdo->query("SELECT id, item_title, display_order, is_active FROM form_checklist_items ORDER BY display_order ASC");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching checklist items: " . $e->getMessage());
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
        .sidebar ul li a { display: block; padding: 12px 15px; color: #adb5bd; text-decoration: none; border-radius: 4px; transition: background-color 0.3s, color 0.3s; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #495057; color: #fff; }
        .main-content { flex-grow: 1; padding: 30px; box-sizing: border-box; }
        .header { display: flex; justify-content: space-between; align-items: center; background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 24px; }
        .logout-btn { color: #fff; background-color: #dc3545; padding: 8px 15px; border-radius: 4px; text-decoration: none; font-weight: bold; }
        .content-card { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .btn { padding: 8px 15px; border-radius: 4px; text-decoration: none; color: #fff; border: none; cursor: pointer; }
        .btn-success { background-color: #28a745; }
        .btn-primary { background-color: #007bff; }
        .btn-danger { background-color: #dc3545; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .table th { background-color: #f8f9fa; }
        .table .actions { text-align: center; }
        .table .actions a { margin: 0 5px; }
        .status-active { color: green; font-weight: bold; }
        .status-inactive { color: red; font-weight: bold; }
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

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="flash-message <?php echo htmlspecialchars($_SESSION['flash_message']['type']); ?>">
                <?php echo htmlspecialchars($_SESSION['flash_message']['message']); unset($_SESSION['flash_message']); ?>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <a href="edit_checklist_item.php" class="btn btn-success">Add New Checklist Item</a>
            <table class="table">
                <thead>
                    <tr>
                        <th>Item Title</th>
                        <th>Display Order</th>
                        <th>Status</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="4">No checklist items found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_title']); ?></td>
                                <td><?php echo htmlspecialchars($item['display_order']); ?></td>
                                <td>
                                    <span class="<?php echo $item['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $item['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="edit_checklist_item.php?id=<?php echo $item['id']; ?>" class="btn btn-primary">Edit</a>
                                    <a href="delete_checklist_item.php?id=<?php echo $item['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this item? Deleting may fail if the item is used in existing reports.');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
