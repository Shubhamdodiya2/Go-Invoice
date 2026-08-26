<?php
/**
 * Admin Financial Reports
 * Responsibility: Aggregates business metrics (revenue, expenses, taxes, profit)
 *                 and generates detailed reports for a selected date range and customer.
 */

require_once 'includes/auth_session.php';
require_once 'includes/db.php';

/* ── Initialize Report Variables ── */
$totalRevenue = 0;
$totalExpense = 0;
$taxCollectionTotal = 0;
$netProfit = 0;
$quarterlyTaxSummary = [];
$productSalesDetailed = [];
$monthSalesDetailed = [];
$allCustomers = [];
$totalInvoices = 0;
$avgInvoiceValue = 0;

// Determine Date Range
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // default to start of current month
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // default to today

// Determine Customer Filter
$selectedCustomerId = isset($_GET['customer_id']) && $_GET['customer_id'] !== '' ? (int)$_GET['customer_id'] : null;

try {
  // Retrieve list of all customers for filter dropdown
  $customersQuery = $pdo->query("SELECT id, name FROM customers ORDER BY name ASC");
  $allCustomers = $customersQuery->fetchAll(PDO::FETCH_ASSOC);

  // Get selected customer name
  $selectedCustomerName = 'All Customers';
  if ($selectedCustomerId) {
    $custNameStmt = $pdo->prepare("SELECT name FROM customers WHERE id = ?");
    $custNameStmt->execute([$selectedCustomerId]);
    $selectedCustomerName = $custNameStmt->fetch()['name'] ?? 'Selected Customer';
  }

  // 1. Total Revenue in Range (sum of all sales invoices)
  if ($selectedCustomerId) {
    $revenueStmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM sales_invoices WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?");
    $revenueStmt->execute([$startDate, $endDate, $selectedCustomerId]);
  } else {
    $revenueStmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM sales_invoices WHERE invoice_date BETWEEN ? AND ?");
    $revenueStmt->execute([$startDate, $endDate]);
  }
  $totalRevenue = $revenueStmt->fetch()['total'] ?? 0;

  // 2. Total Expense in Range (sum of all purchase invoices)
  if ($selectedCustomerId) {
    $totalExpense = 0; // Not applicable for single customer billing reports
  } else {
    $expenseStmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM purchase_invoices WHERE invoice_date BETWEEN ? AND ?");
    $expenseStmt->execute([$startDate, $endDate]);
    $totalExpense = $expenseStmt->fetch()['total'] ?? 0;
  }

  // 3. Tax Collection in Range (sum of GST from sales invoices)
  if ($selectedCustomerId) {
    $taxStmt = $pdo->prepare("SELECT SUM(gst_amount) as total FROM sales_invoices WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?");
    $taxStmt->execute([$startDate, $endDate, $selectedCustomerId]);
  } else {
    $taxStmt = $pdo->prepare("SELECT SUM(gst_amount) as total FROM sales_invoices WHERE invoice_date BETWEEN ? AND ?");
    $taxStmt->execute([$startDate, $endDate]);
  }
  $taxCollectionTotal = $taxStmt->fetch()['total'] ?? 0;

  // 4. Net Profit = Revenue − Expense
  $netProfit = $totalRevenue - $totalExpense;

  // 5. Quarterly Tax Summary for the current fiscal year
  $currentYear = date('Y', strtotime($startDate));

  $quarterDefinitions = [
    1 => ['start' => "$currentYear-01-01", 'end' => "$currentYear-03-31", 'label' => 'Q1 (Jan - Mar)'],
    2 => ['start' => "$currentYear-04-01", 'end' => "$currentYear-06-30", 'label' => 'Q2 (Apr - Jun)'],
    3 => ['start' => "$currentYear-07-01", 'end' => "$currentYear-09-30", 'label' => 'Q3 (Jul - Sep)'],
    4 => ['start' => "$currentYear-10-01", 'end' => "$currentYear-12-31", 'label' => 'Q4 (Oct - Dec)'],
  ];

  foreach ($quarterDefinitions as $quarterNumber => $quarterRange) {
    if ($selectedCustomerId) {
      $quarterTaxQuery = $pdo->prepare("
              SELECT 
                  SUM(subtotal) as taxable, 
                  SUM(gst_amount) as gst, 
                  SUM(total_amount) as total 
              FROM sales_invoices 
              WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?
          ");
      $quarterTaxQuery->execute([$quarterRange['start'], $quarterRange['end'], $selectedCustomerId]);
    } else {
      $quarterTaxQuery = $pdo->prepare("
              SELECT 
                  SUM(subtotal) as taxable, 
                  SUM(gst_amount) as gst, 
                  SUM(total_amount) as total 
              FROM sales_invoices 
              WHERE invoice_date BETWEEN ? AND ?
          ");
      $quarterTaxQuery->execute([$quarterRange['start'], $quarterRange['end']]);
    }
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

  // 6. Product-wise Sales breakdown
  if ($selectedCustomerId) {
    $productSalesStmt = $pdo->prepare("
        SELECT 
            IFNULL(p.name, 'Other') as product_name, 
            SUM(ii.qty) as quantity_sold, 
            SUM(ii.total_amount) as revenue 
        FROM sales_invoice_items ii
        JOIN sales_invoices si ON ii.sales_invoice_id = si.id
        LEFT JOIN products p ON ii.product_id = p.id
        WHERE si.invoice_date BETWEEN ? AND ? AND si.customer_id = ?
        GROUP BY product_name
        ORDER BY revenue DESC
    ");
    $productSalesStmt->execute([$startDate, $endDate, $selectedCustomerId]);
  } else {
    $productSalesStmt = $pdo->prepare("
        SELECT 
            IFNULL(p.name, 'Other') as product_name, 
            SUM(ii.qty) as quantity_sold, 
            SUM(ii.total_amount) as revenue 
        FROM sales_invoice_items ii
        JOIN sales_invoices si ON ii.sales_invoice_id = si.id
        LEFT JOIN products p ON ii.product_id = p.id
        WHERE si.invoice_date BETWEEN ? AND ?
        GROUP BY product_name
        ORDER BY revenue DESC
    ");
    $productSalesStmt->execute([$startDate, $endDate]);
  }
  $productSalesDetailed = $productSalesStmt->fetchAll(PDO::FETCH_ASSOC);

  // 7. Month-wise Revenue breakdown
  if ($selectedCustomerId) {
    $monthSalesStmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(invoice_date, '%Y-%m') as sales_month,
            COUNT(id) as invoice_count,
            SUM(total_amount) as month_revenue,
            SUM(gst_amount) as month_gst
        FROM sales_invoices
        WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?
        GROUP BY sales_month
        ORDER BY sales_month ASC
    ");
    $monthSalesStmt->execute([$startDate, $endDate, $selectedCustomerId]);
  } else {
    $monthSalesStmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(invoice_date, '%Y-%m') as sales_month,
            COUNT(id) as invoice_count,
            SUM(total_amount) as month_revenue,
            SUM(gst_amount) as month_gst
        FROM sales_invoices
        WHERE invoice_date BETWEEN ? AND ?
        GROUP BY sales_month
        ORDER BY sales_month ASC
    ");
    $monthSalesStmt->execute([$startDate, $endDate]);
  }
  $monthSalesDetailed = $monthSalesStmt->fetchAll(PDO::FETCH_ASSOC);

  // Customer Specific Extra Metrics
  if ($selectedCustomerId) {
    $invoiceCountStmt = $pdo->prepare("SELECT COUNT(id) as count FROM sales_invoices WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?");
    $invoiceCountStmt->execute([$startDate, $endDate, $selectedCustomerId]);
    $totalInvoices = $invoiceCountStmt->fetch()['count'] ?? 0;
    $avgInvoiceValue = $totalInvoices > 0 ? ($totalRevenue / $totalInvoices) : 0;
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
  <!-- Chart.js & html2pdf.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <style>
    /* ── PDF Export Styles ── */
    @media print {
      .sidebar, .topbar, #exportBtn, .dropdown-btn, .caret, .filter-bar { display: none !important; }
      .main { padding: 0 !important; margin: 0 !important; width: 100% !important; background: #fff !important; }
      .app { display: block !important; }
      .panel { break-inside: avoid; box-shadow: none !important; border: 1px solid #e5e7eb !important; background: #fff !important; }
      .cards { grid-template-columns: repeat(4, 1fr) !important; }
      .reports-grid { grid-template-columns: 1fr 1fr !important; }
    }

    /* Helper class applied during JS Export to make it look like a real document instead of a screenshot */
    .is-exporting {
      background: #ffffff !important;
      color: #111827 !important;
    }
    .is-exporting .sidebar, 
    .is-exporting .topbar,
    .is-exporting #exportBtn,
    .is-exporting .dropdown-btn,
    .is-exporting .filter-bar { 
      display: none !important; 
    }
    .is-exporting .main { 
      width: 100% !important; 
      max-width: 1100px !important; 
      margin: 0 auto !important; 
      padding: 30px !important; 
      background: #ffffff !important; 
    }
    .is-exporting .app { 
      display: block !important; 
    }
    .is-exporting .panel { 
      break-inside: avoid; 
      margin-bottom: 25px; 
      box-shadow: none !important; 
      border: 1px solid #d1d5db !important; 
      background: #ffffff !important;
    }
    .is-exporting .card {
      box-shadow: none !important;
      border: 1px solid #d1d5db !important;
      background: #f9fafb !important;
    }
    .is-exporting .table th {
      background-color: #f3f4f6 !important;
      color: #111827 !important;
      border-bottom: 2px solid #d1d5db !important;
      font-weight: 700 !important;
    }
    .is-exporting .table td {
      border-bottom: 1px solid #e5e7eb !important;
      color: #374151 !important;
    }
    
    .pdf-print-header {
      display: none;
    }
    .is-exporting .pdf-print-header {
      display: block !important;
    }
    
    .filter-bar input[type="date"],
    .filter-bar select {
      padding: 8px 12px;
      border: 1px solid #ddd;
      border-radius: 6px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
    }
    .filter-bar input[type="date"]:focus,
    .filter-bar select:focus {
      border-color: #2563eb;
    }
  </style>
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

    <main class="main" id="reportContent">
      <!-- PDF Print Header (hidden on screen, visible during PDF export) -->
      <div class="pdf-print-header" style="border-bottom: 3px solid #2563eb; padding-bottom: 15px; margin-bottom: 30px; font-family: 'Poppins', sans-serif;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end;">
          <div>
            <h1 style="font-size: 28px; font-weight: 700; color: #1e3a8a; margin: 0; letter-spacing: 0.5px;">GO INVOICE</h1>
            <p style="font-size: 13px; color: #4b5563; margin: 5px 0 0 0; text-transform: uppercase; font-weight: 500; letter-spacing: 1px;">Official Financial Performance Report</p>
          </div>
          <div style="text-align: right;">
            <p style="font-size: 12px; color: #4b5563; margin: 0;"><strong>Generated On:</strong> <?php echo date('d M Y, h:i A'); ?></p>
            <p style="font-size: 12px; color: #4b5563; margin: 3px 0 0 0;"><strong>Customer Scope:</strong> <?php echo htmlspecialchars($selectedCustomerName); ?></p>
          </div>
        </div>
        <div style="margin-top: 15px; font-size: 12px; color: #1e3a8a; background: #eff6ff; padding: 10px 15px; border-radius: 6px; font-weight: 600; display: inline-block;">
          Report Period: <?php echo date('d M Y', strtotime($startDate)); ?> to <?php echo date('d M Y', strtotime($endDate)); ?>
        </div>
      </div>

      <header class="topbar">
        <h1 class="page-title">Business Reports Detail</h1>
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

      <!-- Date Range & Customer Filter Bar -->
      <section class="panel filter-bar" style="margin-bottom: 20px; padding: 15px 20px;">
        <form method="GET" action="reports.php" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 0;">
          <div style="display: flex; flex-direction: column; gap: 5px;">
            <label style="font-size: 11px; font-weight: 600; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">From Date</label>
            <input type="date" name="start_date" value="<?php echo $startDate; ?>">
          </div>
          <div style="display: flex; flex-direction: column; gap: 5px;">
            <label style="font-size: 11px; font-weight: 600; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">To Date</label>
            <input type="date" name="end_date" value="<?php echo $endDate; ?>">
          </div>
          <div style="display: flex; flex-direction: column; gap: 5px;">
            <label style="font-size: 11px; font-weight: 600; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">Filter by Customer</label>
            <select name="customer_id" style="min-width: 180px; height: 38px; background: white;">
              <option value="">-- All Customers --</option>
              <?php foreach ($allCustomers as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $selectedCustomerId === (int)$c['id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn" style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; font-size: 14px;">
            <i class="fa-solid fa-filter"></i> Apply Filters
          </button>
          <a href="reports.php" class="btn light" style="padding: 8px 16px; border-radius: 6px; border: 1px solid #ddd; background: white; text-decoration: none; color: #333; font-weight: 600; text-align: center; font-size: 14px;">
            Clear
          </a>
          <span style="font-size: 12px; color: #666; margin-left: auto; align-self: center; font-style: italic; background: #f3f4f6; padding: 4px 10px; border-radius: 20px;">
            Active Scope: <strong><?php echo htmlspecialchars($selectedCustomerName); ?></strong>
          </span>
        </form>
      </section>

      <section class="cards">
        <?php if ($selectedCustomerId): ?>
          <div class="card">
            <div class="card-label">Customer Total Billings</div>
            <div class="card-value">₹<?php echo number_format($totalRevenue, 2); ?></div>
            <div class="card-change positive">-- <span>in selected range</span></div>
          </div>
          <div class="card">
            <div class="card-label">GST Collected</div>
            <div class="card-value">₹<?php echo number_format($taxCollectionTotal, 2); ?></div>
            <div class="card-change positive">-- <span>in selected range</span></div>
          </div>
          <div class="card">
            <div class="card-label">Invoices Generated</div>
            <div class="card-value"><?php echo number_format($totalInvoices); ?></div>
            <div class="card-change positive">-- <span>bills created</span></div>
          </div>
          <div class="card">
            <div class="card-label">Avg. Invoice Value</div>
            <div class="card-value">₹<?php echo number_format($avgInvoiceValue, 2); ?></div>
            <div class="card-change positive">-- <span>average ticket size</span></div>
          </div>
        <?php else: ?>
          <div class="card">
            <div class="card-label">Total Revenue</div>
            <div class="card-value">₹<?php echo number_format($totalRevenue, 2); ?></div>
            <div class="card-change positive">-- <span>in selected range</span></div>
          </div>
          <div class="card">
            <div class="card-label">Total Expense</div>
            <div class="card-value">₹<?php echo number_format($totalExpense, 2); ?></div>
            <div class="card-change positive">-- <span>in selected range</span></div>
          </div>
          <div class="card">
            <div class="card-label">Tax Collection</div>
            <div class="card-value">₹<?php echo number_format($taxCollectionTotal, 2); ?></div>
            <div class="card-change negative">-- <span>in selected range</span></div>
          </div>
          <div class="card">
            <div class="card-label">Net Profit</div>
            <div class="card-value">₹<?php echo number_format($netProfit, 2); ?></div>
            <div class="card-change positive">-- <span>in selected range</span></div>
          </div>
        <?php endif; ?>
      </section>

      <!-- Detailed Breakdowns Section (Month-wise & Product-wise) -->
      <div class="reports-grid" style="margin-bottom: 25px;">
        <!-- Product Sales Details Table -->
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Product-wise Sales Distribution</h2>
          </div>
          <div class="table-wrapper" style="max-height: 350px; overflow-y: auto;">
            <table class="table">
              <thead>
                <tr>
                  <th>Product Name</th>
                  <th>Quantity Sold</th>
                  <th>Total Revenue</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($productSalesDetailed)): ?>
                  <tr><td colspan="3" class="text-center text-muted" style="padding: 20px;">No product sales reported in this period.</td></tr>
                <?php else: ?>
                  <?php foreach ($productSalesDetailed as $ps): ?>
                    <tr>
                      <td class="fw-bold" style="font-weight: 600;"><?php echo htmlspecialchars($ps['product_name']); ?></td>
                      <td><?php echo number_format($ps['quantity_sold']); ?> units</td>
                      <td class="text-success fw-bold" style="color: #10b981; font-weight: 700;">₹<?php echo number_format($ps['revenue'], 2); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Month-wise Revenue Table -->
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Month-wise Sales & Revenue</h2>
          </div>
          <div class="table-wrapper" style="max-height: 350px; overflow-y: auto;">
            <table class="table">
              <thead>
                <tr>
                  <th>Month</th>
                  <th>Invoice Count</th>
                  <th>GST Collected</th>
                  <th>Total Revenue</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($monthSalesDetailed)): ?>
                  <tr><td colspan="4" class="text-center text-muted" style="padding: 20px;">No monthly sales reported in this period.</td></tr>
                <?php else: ?>
                  <?php foreach ($monthSalesDetailed as $ms): ?>
                    <tr>
                      <td class="fw-bold" style="font-weight: 600;"><?php echo date('M Y', strtotime($ms['sales_month'] . '-01')); ?></td>
                      <td><?php echo number_format($ms['invoice_count']); ?> invoices</td>
                      <td>₹<?php echo number_format($ms['month_gst'], 2); ?></td>
                      <td class="text-primary fw-bold" style="color: #2563eb; font-weight: 700;">₹<?php echo number_format($ms['month_revenue'], 2); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <section class="panel tax-summary-card" style="margin-bottom: 25px;">
        <div class="tax-summary-header">
          <div class="tax-summary-title">Quarterly Tax Summary (FY: <?php echo $currentYear; ?>)</div>
          <button class="btn icon" id="exportBtn">
            <i class="fa-solid fa-file-pdf"></i>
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

      <!-- Charts & Extra Details Section -->
      <div class="reports-grid">
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Sales Distribution by Product</h2>
            <button class="dropdown-btn">Top Products <span class="caret"></span></button>
          </div>
          <div class="chart-container" style="padding: 20px; height: 350px; display: flex; justify-content: center;">
            <canvas id="salesChart"></canvas>
          </div>
        </section>

        <?php if ($selectedCustomerId): ?>
          <!-- Customer Invoices Registry -->
          <section class="panel">
            <div class="panel-header">
              <h2 class="panel-title">Detailed Invoices List for <?php echo htmlspecialchars($selectedCustomerName); ?></h2>
            </div>
            <div class="table-wrapper" style="max-height: 350px; overflow-y: auto;">
              <table class="table">
                <thead>
                  <tr>
                    <th>Invoice No</th>
                    <th>Date</th>
                    <th>Subtotal</th>
                    <th>GST (18%)</th>
                    <th>Total Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $custInvoicesStmt = $pdo->prepare("
                      SELECT invoice_number, invoice_date, subtotal, gst_amount, total_amount 
                      FROM sales_invoices 
                      WHERE invoice_date BETWEEN ? AND ? AND customer_id = ?
                      ORDER BY invoice_date DESC
                  ");
                  $custInvoicesStmt->execute([$startDate, $endDate, $selectedCustomerId]);
                  $custInvoices = $custInvoicesStmt->fetchAll(PDO::FETCH_ASSOC);
                  ?>
                  <?php if (empty($custInvoices)): ?>
                    <tr><td colspan="5" class="text-center text-muted" style="padding: 20px;">No invoices generated for this client in this period.</td></tr>
                  <?php else: ?>
                    <?php foreach ($custInvoices as $inv): ?>
                      <tr>
                        <td class="fw-bold" style="font-weight: 600;"><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                        <td><?php echo date('d M Y', strtotime($inv['invoice_date'])); ?></td>
                        <td>₹<?php echo number_format($inv['subtotal'], 2); ?></td>
                        <td>₹<?php echo number_format($inv['gst_amount'], 2); ?></td>
                        <td class="text-primary fw-bold" style="color: #2563eb; font-weight: 700;">₹<?php echo number_format($inv['total_amount'], 2); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php else: ?>
          <!-- Business-wide Expense Summary -->
          <section class="panel">
            <div class="panel-header">
              <h2 class="panel-title">Expense Summary</h2>
            </div>
            <div class="donut-wrapper" style="display:flex; flex-direction: column; justify-content:center; align-items:center; padding: 40px;">
               <div style="text-align:center;">
                  <div style="font-size:32px; font-weight:bold; color: #2563eb;">₹<?php echo number_format($totalExpense, 0); ?></div>
                  <div style="color:#666; font-size: 14px; margin-top: 5px;">Total Business Expenses</div>
               </div>
               <div style="margin-top: 20px; width: 100%; height: 10px; background: #f3f4f6; border-radius: 5px; overflow: hidden;">
                  <div style="width: <?php echo $totalRevenue > 0 ? min(100, ($totalExpense/$totalRevenue)*100) : 0; ?>%; height: 100%; background: #ef4444;"></div>
               </div>
               <div style="margin-top: 10px; font-size: 12px; color: #888;">Expense vs Revenue Ratio</div>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script>
    // 1. Pie Chart Implementation (dynamically driven by filters!)
    const productData = <?php echo json_encode(array_map(function($d) {
      return ['name' => $d['product_name'], 'total' => (float)$d['revenue']];
    }, $productSalesDetailed)); ?>;
    
    if (productData.length > 0) {
      const ctx = document.getElementById('salesChart').getContext('2d');
      new Chart(ctx, {
        type: 'pie',
        data: {
          labels: productData.map(d => d.name),
          datasets: [{
            data: productData.map(d => d.total),
            backgroundColor: [
              '#2563eb', '#10b981', '#f59e0b', '#6366f1', '#ec4899', '#3b82f6'
            ],
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: false, // Better for PDF capture
          plugins: {
            legend: {
              position: 'bottom',
              labels: { padding: 20, usePointStyle: true, font: { family: 'Poppins', size: 12 } }
            }
          }
        }
      });
    } else {
      document.querySelector('.chart-container').innerHTML = '<div style="color: #888; padding-top: 100px; text-align: center; font-size: 14px; width: 100%;">No sales data available for chart in this period</div>';
    }

    // 2. Export PDF Implementation
    document.getElementById('exportBtn').addEventListener('click', function() {
      const element = document.getElementById('reportContent');
      
      // Target elements we want to force break properly
      const panels = element.querySelectorAll('.panel');
      panels.forEach((p, idx) => {
        if(idx > 0 && idx % 2 === 0) {
          p.style.pageBreakBefore = 'always';
        }
      });

      const opt = {
        margin: [15, 10, 15, 10], // Margins for printable documents
        filename: 'GoInvoice_Performance_Report_' + new Date().toISOString().split('T')[0] + '.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { 
          scale: 2, 
          useCORS: true,
          letterRendering: true,
          backgroundColor: '#ffffff'
        },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
        pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
      };
 
      // Apply professional print mode class
      document.body.classList.add('is-exporting');

      html2pdf().set(opt).from(element).save().then(() => {
        // Remove professional print mode class
        document.body.classList.remove('is-exporting');
      });
    });
  </script>
</body>
</html>
