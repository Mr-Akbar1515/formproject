<?php
require_once 'auth.php';

// Inisialisasi variabel
$user = [
    'id' => '',
    'full_name' => '',
    'username' => '',
    'role' => 'inspector',
    'is_active' => 1
];
$page_title = 'Add New User';
$is_edit_mode = false;

// Cek apakah ini mode edit (ada ID di URL)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_edit_mode = true;
    $user_id = $_GET['id'];
    $page_title = 'Edit User';

    // Ambil data pengguna yang ada dari database
    try {
        $stmt = $pdo->prepare("SELECT id, full_name, username, role, is_active FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            // Jika pengguna tidak ditemukan, kembali ke halaman utama
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'User not found.'];
            header('Location: manage_users.php');
            exit;
        }
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Proses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'inspector';
    $is_active = $_POST['is_active'] ?? 0;

    // Validasi sederhana
    if (empty($full_name) || empty($username)) {
        $error = 'Full Name and Username are required.';
    } else {
        try {
            if ($is_edit_mode) {
                // --- UPDATE PENGGUNA ---
                $user_id = $_POST['id'];
                if (!empty($password)) {
                    // Jika password baru dimasukkan, update password juga
                    // CATATAN: Di dunia nyata, hash passwordnya!
                    $sql = "UPDATE users SET full_name = ?, username = ?, password = ?, role = ?, is_active = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$full_name, $username, $password, $role, $is_active, $user_id]);
                } else {
                    // Jika password kosong, jangan update password
                    $sql = "UPDATE users SET full_name = ?, username = ?, role = ?, is_active = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$full_name, $username, $role, $is_active, $user_id]);
                }
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'User updated successfully.'];
            } else {
                // --- TAMBAH PENGGUNA BARU ---
                if (empty($password)) {
                    $error = 'Password is required for new users.';
                } else {
                    // CATATAN: Di dunia nyata, hash passwordnya!
                    $sql = "INSERT INTO users (full_name, username, password, role, is_active) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$full_name, $username, $password, $role, $is_active]);
                    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'User added successfully.'];
                }
            }

            if (!isset($error)) {
                 header('Location: manage_users.php');
                 exit;
            }

        } catch (PDOException $e) {
            // Tangani error duplikat username
            if ($e->getCode() == 23000) {
                $error = 'Username already exists. Please choose a different one.';
            } else {
                $error = 'Database error: ' . $e->getMessage();
            }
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
        .sidebar ul li a { display: block; padding: 12px 15px; color: #adb5bd; text-decoration: none; border-radius: 4px; transition: background-color 0.3s, color 0.3s; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #495057; color: #fff; }
        .main-content { flex-grow: 1; padding: 30px; box-sizing: border-box; }
        .header { display: flex; justify-content: space-between; align-items: center; background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 24px; }
        .content-card { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], input[type="password"], select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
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
            <li><a href="manage_users.php" class="active">Manage Users</a></li>
            <li><a href="manage_checklist.php">Manage Checklist</a></li>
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

            <form action="edit_user.php<?php echo $is_edit_mode ? '?id=' . $user['id'] : ''; ?>" method="post">
                <?php if ($is_edit_mode): ?>
                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password">
                    <?php if ($is_edit_mode): ?>
                        <small>Leave blank to keep the current password.</small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="inspector" <?php echo ($user['role'] === 'inspector') ? 'selected' : ''; ?>>Inspector</option>
                        <option value="supervisor" <?php echo ($user['role'] === 'supervisor') ? 'selected' : ''; ?>>Supervisor</option>
                        <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <label><input type="radio" name="is_active" value="1" <?php echo ($user['is_active'] == 1) ? 'checked' : ''; ?>> Active</label>
                    <label><input type="radio" name="is_active" value="0" <?php echo ($user['is_active'] == 0) ? 'checked' : ''; ?>> Inactive</label>
                </div>

                <button type="submit" class="btn btn-success">Save User</button>
                <a href="manage_users.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>
