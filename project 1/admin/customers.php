<?php
/**
 * Admin Customer Management
 * Responsibility: Displays registered users and provides administrative actions (view, delete).
 */

require_once 'includes/auth_session.php';
require_once 'includes/db.php';

ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Process Customer Deletion Request
if (isset($_GET['delete'])) {
  try {
    $targetUserId = (int)$_GET['delete'];
    $deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $deleteStmt->execute([$targetUserId]);
    header("Location: customers.php?msg=deleted");
    exit;
  }
  catch (PDOException $dbException) {
    error_log("Admin Customer Delete Error: " . $dbException->getMessage());
    $operationError = "Unable to remove this customer. They may have linked records.";
  }
}

// Process Status Toggle Request
if (isset($_GET['toggle_status']) && isset($_GET['new_status'])) {
  try {
    $targetUserId = (int)$_GET['toggle_status'];
    $newStatus = $_GET['new_status'] === 'active' ? 'active' : 'inactive';
    
    $statusStmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
    $statusStmt->execute([$newStatus, $targetUserId]);
    
    header("Location: customers.php?msg=status_updated");
    exit;
  }
  catch (PDOException $statusError) {
    error_log("Admin Customer Status Toggle Error: " . $statusError->getMessage());
    $operationError = "Failed to update user status.";
  }
}

// Retrieve Full User Directory
try {
  $search = isset($_GET['search']) ? trim($_GET['search']) : '';
  $status = isset($_GET['status']) ? trim($_GET['status']) : 'all';

  $sql = "SELECT * FROM users";
  $whereConditions = [];
  $queryParams = [];

  if ($search !== '') {
    $whereConditions[] = "(name LIKE ? OR email LIKE ?)";
    $queryParams[] = "%$search%";
    $queryParams[] = "%$search%";
  }

  if ($status !== 'all') {
    $whereConditions[] = "status = ?";
    $queryParams[] = $status;
  }

  if (!empty($whereConditions)) {
    $sql .= " WHERE " . implode(" AND ", $whereConditions);
  }

  $sql .= " ORDER BY created_at DESC";

  $directoryStmt = $pdo->prepare($sql);
  $directoryStmt->execute($queryParams);
  $userDirectory = $directoryStmt->fetchAll();
}
catch (PDOException $dbException) {
  error_log("Admin Customer List Error: " . $dbException->getMessage());
  $userDirectory = [];
  $operationError = "Unable to load the customer directory at this time.";
}

$adminDisplayName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Go Invoice - Customers</title>
  <link rel="stylesheet" href="dashboard.css" />
  <link rel="stylesheet" href="customers.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app">
    <!-- Navigation Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-logo">
        <span class="logo-dot"></span>
        <span class="logo-text">Go Invoice</span>
      </div>
      <nav class="sidebar-nav">
        <a class="nav-item" href="index.php"><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a>
        <a class="nav-item" href="invoices.php"><i class="fa-solid fa-file-invoice"></i><span>Invoices</span></a>
        <a class="nav-item active" href="customers.php"><i class="fa-solid fa-users"></i><span>Customers</span></a>
        <a class="nav-item" href="products.php"><i class="fa-solid fa-boxes-stacked"></i><span>Products</span></a>
        <a class="nav-item" href="reports.php"><i class="fa-solid fa-chart-line"></i><span>Reports</span></a>
        <a class="nav-item" href="support.php"><i class="fa-solid fa-headset"></i><span>Support</span></a>
        <a class="nav-item" href="settings.php"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
      </nav>
    </aside>

    <!-- Main Content Area -->
    <main class="main">
      <header class="topbar">
        <h1 class="page-title">Customers</h1>
        <div class="topbar-right">
          <div class="user-info">
             <div class="user-name"><?php echo $adminDisplayName; ?></div>
          </div>
          <a href="logout.php"><button class="btn small logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </div>
      </header>

      <?php if (!empty($operationError)): ?>
          <div style="background: #fef2f2; color: #b91c1c; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
              <?php echo htmlspecialchars($operationError); ?>
          </div>
      <?php
endif; ?>

      <!-- User Directory Table -->
      <section class="panel">
        <div class="panel-header" style="flex-wrap: wrap; gap: 15px;">
          <h2 class="panel-title"><i class="fa-solid fa-users" style="color: #4f46e5; margin-right: 10px;"></i> All Customers</h2>
          
          <!-- Search & Filter Form -->
          <form method="GET" action="customers.php" class="filters-bar" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <div style="position: relative;">
              <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px;"></i>
              <input type="text" name="search" placeholder="Search name or email..." value="<?php echo htmlspecialchars($search); ?>" 
                     style="padding: 8px 12px 8px 35px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; min-width: 220px;">
            </div>
            
            <select name="status" style="padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; background: white; color: #475569;">
              <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
              <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
              <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            
            <button type="submit" class="btn primary small" style="padding: 8px 20px;"><i class="fa-solid fa-filter"></i> Filter</button>
            <?php if ($search !== '' || $status !== 'all'): ?>
              <a href="customers.php" class="btn outline small" style="text-decoration: none; display: inline-flex; align-items: center;"><i class="fa-solid fa-xmark"></i> Clear</a>
            <?php
endif; ?>
          </form>
        </div>
        <div class="table-wrapper">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th><th>Name</th><th>Mobile</th><th>Email</th><th>Business</th><th>Status</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($userDirectory)): ?>
                  <?php foreach ($userDirectory as $user): ?>
                      <tr>
                        <td>#<?php echo (int)$user['id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($user['name']); ?>
                            <?php if (!empty($user['business_name'])): ?>
                                <br><small><?php echo htmlspecialchars($user['business_name']); ?></small>
                            <?php
    endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['mobile']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge"><?php echo !empty($user['business_name']) ? htmlspecialchars($user['business_name']) : 'N/A'; ?></span></td>
                        <td>
                            <span class="status <?php echo($user['status'] === 'active') ? 'completed' : 'pending'; ?>">
                                <?php echo ucfirst(htmlspecialchars($user['status'])); ?>
                            </span>
                        </td>
                        <td>
                          <a href="user_details.php?id=<?php echo (int)$user['id']; ?>">
                            <button class="btn small outline" title="View Details"><i class="fa-solid fa-id-card"></i> View</button>
                          </a>
                          
                          <?php if ($user['status'] === 'active'): ?>
                            <a href="customers.php?toggle_status=<?php echo (int)$user['id']; ?>&new_status=inactive" onclick="return confirm('Are you sure you want to de-activate this user?')">
                              <button class="btn small outline" style="margin-left: 5px; color: #f59e0b; border-color: #f59e0b;" title="Deactivate User">
                                <i class="fa-solid fa-user-slash"></i> Inactive
                              </button>
                            </a>
                          <?php else: ?>
                            <a href="customers.php?toggle_status=<?php echo (int)$user['id']; ?>&new_status=active">
                              <button class="btn small outline" style="margin-left: 5px; color: #10b981; border-color: #10b981;" title="Activate User">
                                <i class="fa-solid fa-user-check"></i> Active
                              </button>
                            </a>
                          <?php endif; ?>

                          <a href="customers.php?delete=<?php echo (int)$user['id']; ?>" onclick="return confirm('Are you sure you want to remove this user? This action cannot be undone.')">
                            <button class="btn small logout" style="margin-left: 5px;" title="Delete User"><i class="fa-solid fa-trash-can"></i> Delete</button>
                          </a>
                        </td>
                      </tr>
                  <?php
  endforeach; ?>
              <?php
else: ?>
                  <tr><td colspan="7" style="text-align:center; padding: 20px;">No customers found.</td></tr>
              <?php
endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
