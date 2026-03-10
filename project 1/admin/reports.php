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

  // 6. Sales Distribution by Product (for Pie Chart)
  $productSalesQuery = $pdo->query("
        SELECT 
            IFNULL(p.name, 'Other') as name, 
            SUM(ii.total_amount) as total 
        FROM sales_invoice_items ii
        LEFT JOIN products p ON ii.product_id = p.id
        GROUP BY name
        ORDER BY total DESC
        LIMIT 5
    ");
  $productSalesData = $productSalesQuery->fetchAll(PDO::FETCH_ASSOC);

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
      .sidebar, .topbar, #exportBtn, .dropdown-btn, .caret { display: none !important; }
      .main { padding: 0 !important; margin: 0 !important; width: 100% !important; }
      .app { display: block !important; }
      .panel { break-inside: avoid; box-shadow: none !important; border: 1px solid #e5e7eb !important; }
      .cards { grid-template-columns: repeat(4, 1fr) !important; }
      .reports-grid { grid-template-columns: 1fr 1fr !important; }
    }

    /* Helper class applied during JS Export */
    .is-exporting .sidebar, 
    .is-exporting .topbar-right, 
    .is-exporting #exportBtn,
    .is-exporting .dropdown-btn { 
      display: none !important; 
    }
    .is-exporting .main { width: 1000px !important; padding: 20px !important; }
    .is-exporting .app { display: block !important; }
    .is-exporting .panel { break-inside: avoid; margin-bottom: 20px; }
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

      <!-- Charts Section -->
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
      </div>
    </main>
  </div>

  <script>
    // 1. Pie Chart Implementation
    const productData = <?php echo json_encode($productSalesData); ?>;
    
    if (productData.length > 0) {
      const ctx = document.getElementById('salesChart').getContext('2d');
      new Chart(ctx, {
        type: 'pie',
        data: {
          labels: productData.map(d => d.name),
          datasets: [{
            data: productData.map(d => d.total),
            backgroundColor: [
              '#2563eb', '#3b82f6', '#60a5fa', '#93c5fd', '#bfdbfe'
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
      document.querySelector('.chart-container').innerHTML = '<div style="color: #888; padding-top: 50px;">No sales data available for chart</div>';
    }

    // 2. Export PDF Implementation
    document.getElementById('exportBtn').addEventListener('click', function() {
      const element = document.body;
      const opt = {
        margin: [10, 0],
        filename: 'GoInvoice_Business_Report_' + new Date().toISOString().split('T')[0] + '.pdf',
        image: { type: 'jpeg', quality: 1.0 },
        html2canvas: { 
          scale: 2, 
          useCORS: true,
          letterRendering: true,
          backgroundColor: '#f1f3fb'
        },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
        pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
      };

      // Apply export mode
      document.body.classList.add('is-exporting');

      html2pdf().set(opt).from(element).save().then(() => {
        // Remove export mode
        document.body.classList.remove('is-exporting');
      });
    });
  </script>
</body>
</html>
