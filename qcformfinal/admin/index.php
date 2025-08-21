<?php
// Sertakan skrip otentikasi untuk melindungi halaman ini.
require_once 'auth.php';

// Atur judul halaman.
$page_title = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - QC Form System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 0;
            display: flex;
        }
        .sidebar {
            width: 250px;
            background-color: #343a40;
            color: #fff;
            height: 100vh;
            padding: 20px;
            box-sizing: border-box;
        }
        .sidebar h2 {
            color: #fff;
            text-align: center;
            border-bottom: 1px solid #495057;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        .sidebar ul li a {
            display: block;
            padding: 12px 15px;
            color: #adb5bd;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s, color 0.3s;
        }
        .sidebar ul li a:hover, .sidebar ul li a.active {
            background-color: #495057;
            color: #fff;
        }
        .main-content {
            flex-grow: 1;
            padding: 30px;
            box-sizing: border-box;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .logout-btn {
            color: #fff;
            background-color: #dc3545;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
        }
        .content-card {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>QC Admin</h2>
        <ul>
            <li><a href="index.php" class="active">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="manage_checklist.php">Manage Checklist</a></li>
            <li><a href="settings.php">General Settings</a></li>
            <li><a href="view_reports.php">View Reports</a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="header">
            <h1><?php echo $page_title; ?></h1>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_user_name']); ?>!</span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
        <div class="content-card">
            <h2>Welcome to the Admin Dashboard</h2>
            <p>This is the central control panel for the QC Form System.</p>
            <p>From here, you can manage all aspects of the application:</p>
            <ul>
                <li><strong>Manage Users:</strong> Add, edit, or remove inspectors, supervisors, and other admins.</li>
                <li><strong>Manage Checklist:</strong> Customize the items that appear on the inspection form.</li>
                <li><strong>General Settings:</strong> Update the company name, logo, and report title.</li>
                <li><strong>View Reports:</strong> Browse all submitted inspection reports and print them as PDFs.</li>
            </ul>
            <p>Please use the navigation menu on the left to get started.</p>
        </div>
    </div>
</body>
</html>
