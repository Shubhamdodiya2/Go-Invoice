<?php
/**
 * Admin Financial Reports
 * Responsibility: Aggregates business metrics (revenue, expenses, taxes, profit)
 *                 and generates a quarterly tax summary for the current fiscal year.
 */

require_once 'includes/auth_session.php';
require_once 'includes/db.php';

/* ── Initialize Report Variables ── */
$totalRevenue = 0;
$totalExpense = 0;
$taxCollectionTotal = 0;
$netProfit = 0;
$quarterlyTaxSummary = [];

try {
  // 1. Total Revenue (sum of all sales invoices)
  $revenueQuery = $pdo->query("SELECT SUM(total_amount) as total FROM sales_invoices");
  $totalRevenue = $revenueQuery->fetch()['total'] ?? 0;

  // 2. Total Expense (sum of all purchase invoices)
  $expenseQuery = $pdo->query("SELECT SUM(total_amount) as total FROM purchase_invoices");
  $totalExpense = $expenseQuery->fetch()['total'] ?? 0;

  // 3. Tax Collection (sum of GST from sales invoices)
  $taxQuery = $pdo->query("SELECT SUM(gst_amount) as total FROM sales_invoices");
  $taxCollectionTotal = $taxQuery->fetch()['total'] ?? 0;

  // 4. Net Profit = Revenue − Expense
  $netProfit = $totalRevenue - $totalExpense;

  // 5. Quarterly Tax Summary for the current fiscal year
  $currentYear = date('Y');

  $quarterDefinitions = [
    1 => ['start' => "$currentYear-01-01", 'end' => "$currentYear-03-31", 'label' => 'Q1 (Jan - Mar)'],
    2 => ['start' => "$currentYear-04-01", 'end' => "$currentYear-06-30", 'label' => 'Q2 (Apr - Jun)'],
    3 => ['start' => "$currentYear-07-01", 'end' => "$currentYear-09-30", 'label' => 'Q3 (Jul - Sep)'],
    4 => ['start' => "$currentYear-10-01", 'end' => "$currentYear-12-31", 'label' => 'Q4 (Oct - Dec)'],
  ];

  foreach ($quarterDefinitions as $quarterNumber => $quarterRange) {
    $quarterTaxQuery = $pdo->prepare("
            SELECT 
                SUM(subtotal) as taxable, 
                SUM(gst_amount) as gst, 
                SUM(total_amount) as total 
            FROM sales_invoices 
            WHERE invoice_date BETWEEN ? AND ?
        ");
    $quarterTaxQuery->execute([$quarterRange['start'], $quarterRange['end']]);
    $quarterResult = $quarterTaxQuery->fetch();

    // Determine filing status based on today's date relative to the quarter
    $todayDate = date('Y-m-d');
    if ($todayDate > $quarterRange['end']) {
      $filingStatus = 'Filed';
      $filingStatusClass = 'filed';
    }
    elseif ($todayDate >= $quarterRange['start'] && $todayDate <= $quarterRange['end']) {
      $filingStatus = 'Pending';
      $filingStatusClass = 'pending';
    }
    else {
      $filingStatus = 'Upcoming';
      $filingStatusClass = 'upcoming';
    }

    $quarterlyTaxSummary[$quarterNumber] = [
      'label' => $quarterRange['label'],
      'taxable' => $quarterResult['taxable'] ?? 0,
      'gst' => $quarterResult['gst'] ?? 0,
      'total' => $quarterResult['total'] ?? 0,
      'status' => $filingStatus,
      'status_class' => $filingStatusClass
    ];
  }

}
catch (PDOException $dbException) {
  error_log("Admin Reports Error: " . $dbException->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Go Invoice - Reports</title>
  <link rel="stylesheet" href="reports.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="sidebar-logo">
        <span class="logo-dot"></span>
        <span class="logo-text">Go Invoice</span>
      </div>
      <nav class="sidebar-nav">
        <a class="nav-item" href="index.php"><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a>
        <a class="nav-item" href="invoices.php"><i class="fa-solid fa-file-invoice"></i><span>Invoices</span></a>
        <a class="nav-item" href="customers.php"><i class="fa-solid fa-users"></i><span>Customers</span></a>
        <a class="nav-item" href="products.php"><i class="fa-solid fa-boxes-stacked"></i><span>Products</span></a>
        <a class="nav-item active" href="reports.php"><i class="fa-solid fa-chart-line"></i><span>Reports</span></a>
        <a class="nav-item" href="support.php"><i class="fa-solid fa-headset"></i><span>Support</span></a>
        <a class="nav-item" href="settings.php"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
      </nav>
    </aside>

    <main class="main">
      <header class="topbar">
        <h1 class="page-title">Reports</h1>
        <div class="topbar-right">
          <div class="user-info">
            <div class="user-avatar">AD</div>
            <div class="user-details">
              <div class="user-name"><?php echo isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin'; ?></div>
              <div class="user-role">Administrator</div>
            </div>
          </div>
          <a href="logout.php"><button class="btn small logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </div>
      </header>

      <section class="cards">
        <div class="card">
          <div class="card-label">Total Revenue</div>
          <div class="card-value">₹<?php echo number_format($totalRevenue, 2); ?></div>
          <div class="card-change positive">-- <span>from last month</span></div>
        </div>
        <div class="card">
          <div class="card-label">Total Expense</div>
          <div class="card-value">₹<?php echo number_format($totalExpense, 2); ?></div>
          <div class="card-change positive">-- <span>from last month</span></div>
        </div>
        <div class="card">
          <div class="card-label">Tax Collection</div>
          <div class="card-value">₹<?php echo number_format($taxCollectionTotal, 2); ?></div>
          <div class="card-change negative">-- <span>from last month</span></div>
        </div>
        <div class="card">
          <div class="card-label">Net Profit</div>
          <div class="card-value">₹<?php echo number_format($netProfit, 2); ?></div>
          <div class="card-change positive">-- <span>from last month</span></div>
        </div>
      </section>

      <section class="panel tax-summary-card">
        <div class="tax-summary-header">
          <div class="tax-summary-title">Tax Summary (<?php echo $currentYear; ?>)</div>
          <button class="btn icon">
            <span class="icon-download"></span>
            Export PDF
          </button>
        </div>
        <div class="table-wrapper">
          <table class="table">
            <thead>
              <tr>
                <th>Time Period</th>
                <th>Taxable Income</th>
                <th>GST/VAT(18%)</th>
                <th>Total Collection</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($quarterlyTaxSummary as $q): ?>
              <tr>
                <td><?php echo $q['label']; ?></td>
                <td>₹<?php echo number_format($q['taxable'], 2); ?></td>
                <td>₹<?php echo number_format($q['gst'], 2); ?></td>
                <td><a class="link" href="#">₹<?php echo number_format($q['total'], 2); ?></a></td>
                <td><span class="status <?php echo $q['status_class']; ?>"><?php echo $q['status']; ?></span></td>
              </tr>
              <?php
endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Charts Section (Placeholder for now) -->
      <div class="reports-grid">
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Sales Report</h2>
            <button class="dropdown-btn">Monthly <span class="caret"></span></button>
          </div>
          <div class="sales-placeholder" style="text-align: center; padding: 40px; color: #888;">
            Chart Placeholder (Requires JS Chart Library)
          </div>
        </section>

        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Expense Summary</h2>
            <a class="link" href="#">Details</a>
          </div>
          <div class="donut-wrapper" style="display:flex; justify-content:center; align-items:center; padding: 20px;">
             <!-- Simple CSS Donut or Placeholder -->
             <div style="text-align:center;">
                <div style="font-size:24px; font-weight:bold;">₹<?php echo number_format($totalExpense, 0); ?></div>
                <div style="color:#666;">Total Expenses</div>
             </div>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
