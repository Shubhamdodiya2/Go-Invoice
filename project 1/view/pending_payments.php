<?php
/* ── Auth Guard ── */
if (session_status() == PHP_SESSION_NONE) {
  session_start();
}
if (!isset($_SESSION['user_id'])) {
  header('Location: ../front/login.html');
  exit;
}

$page_title = 'Pending Payments - GoInvoice';
$additional_css = ['main.css'];
include '../includes/header.php';
?>
<div class="section1">
  <div class="title">Pending Credit Payments</div>
  <div class="button-group">
    <a href="dashbord.php" class="btn btn-secondary me-2">
      <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
    <input type="text" id="pendingSearchInput" class="form-control form-control-sm d-inline-block" placeholder="Search..." style="width: 150px; vertical-align: middle;">
    <button class="btn light" id="btnPendingSearch">
      <span class="invoice-icon"><i class="fa-solid fa-magnifying-glass"></i></span> Search
    </button>
  </div>
</div>

<!-- Verification Section -->
<div id="verificationSection" style="display: none; padding: 0 20px; margin-bottom: 30px;">
  <div class="card border-warning shadow-sm" style="border: 1px solid #ffc107; border-left: 5px solid #ffc107; border-radius: 4px; background: #fffdf6; box-shadow: 0 .125rem .25rem rgba(0,0,0,0.075);">
    <div class="card-header bg-warning-subtle text-warning-emphasis fw-bold d-flex align-items-center justify-content-between py-3" style="background-color: #fff3cd; border-bottom: 1px solid #ffeeba; display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; font-weight: bold;">
      <span style="color: #856404; font-size: 15px;">
        <i class="fa-solid fa-clock-rotate-left text-warning" style="margin-right: 8px; color: #ffc107;"></i>
        Payment Confirmations Awaiting Verification
      </span>
      <span class="badge bg-warning text-dark rounded-pill" id="verificationBadgeCount" style="background-color: #ffc107; color: #212529; border-radius: 50rem; padding: 5px 10px; font-size: 12px;">0</span>
    </div>
    <div class="card-body" style="padding: 0;">
      <div style="width: 100%; overflow-x: auto;">
        <table class="table table-hover align-middle" style="font-size: 13px; width: 100%; margin-bottom: 0; border-collapse: collapse;">
          <thead style="background: #f8f9fa;">
            <tr>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Invoice No</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Customer</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Date Reported</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Amount Paid</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Reference / UTR</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Method</th>
              <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left;">Customer Notes</th>
              <th style="width: 220px; padding: 12px; border-bottom: 2px solid #dee2e6; text-align: center;">Actions</th>
            </tr>
          </thead>
          <tbody id="verificationBody">
            <!-- Populated via Javascript -->
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="invoice-table">
  <table class="table table-hover">
    <thead>
      <tr>
        <th>Invoice No</th>
        <th>Customer Name</th>
        <th>Date</th>
        <th>Total Amount</th>
        <th>Paid Amount</th>
        <th>Balance</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody id="pendingBody">
      <tr><td colspan="7" class="text-center">Loading pending payments...</td></tr>
    </tbody>
  </table>
</div>

<!-- Email Reminder Modal -->
<div class="modal fade" id="emailReminderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa-solid fa-envelope"></i> Send Payment Reminder</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="reminderForm">
          <div class="mb-3">
            <label class="form-label">To (Customer Email)</label>
            <input type="email" class="form-control" id="reminderTo" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject</label>
            <input type="text" class="form-control" id="reminderSubject" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea class="form-control" id="reminderMessage" rows="8" required></textarea>
          </div>
          <div class="d-grid">
            <a id="btnRealSend" href="#" class="btn btn-primary">Send Reminder</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  /**
   * Fetches pending (credit) invoices and renders them into the table
   */
  async function loadPendingPayments(searchTerm = ''){
    var tableBody = document.getElementById('pendingBody');
    if(!tableBody) return;

    try {
      var apiEndpoint = `../api/invoices.php?type=sales&status=pending&limit=100&search=${encodeURIComponent(searchTerm)}`;
      var response = await fetch(apiEndpoint, { credentials: 'include' });
      var parsedData = await response.json();

      if(!response.ok || parsedData.success !== true){
        throw new Error(parsedData.error || 'Failed to load pending payments');
      }

      var pendingInvoices = (parsedData.data && parsedData.data.invoices) ? parsedData.data.invoices : [];

      if(pendingInvoices.length === 0){
        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">No pending credit payments found.</td></tr>';
        return;
      }

      tableBody.innerHTML = pendingInvoices.map(function(invoice){
        var invoiceNumber = invoice.invoice_number || '';
        var customerName = invoice.customer_name || '';
        var customerEmail = invoice.customer_email || '';
        var invoiceDate = invoice.invoice_date || '';
        var totalAmount = Number(invoice.total_amount || 0);
        var paidAmount = Number(invoice.paid_amount || 0);
        var outstandingBalance = (totalAmount - paidAmount).toFixed(2);
        var viewLink = 'print_sales_restored.php?id=' + encodeURIComponent(invoice.id);

        return '<tr>' +
          '<td>' + invoiceNumber + '</td>' +
          '<td>' + customerName + '</td>' +
          '<td>' + invoiceDate + '</td>' +
          '<td>₹' + totalAmount.toFixed(2) + '</td>' +
          '<td>₹' + paidAmount.toFixed(2) + '</td>' +
          '<td class="text-danger fw-bold">₹' + outstandingBalance + '</td>' +
          '<td>' +
            '<div class="btn-group">' +
              '<a class="btn btn-sm btn-outline-primary" href="' + viewLink + '" target="_blank" title="View"><i class="fa-regular fa-eye"></i></a>' +
              '<button class="btn btn-sm btn-outline-info ms-1 btn-reminder" ' +
                'data-id="' + invoice.id + '" ' +
                'data-token="' + invoice.payment_token + '" ' +
                'data-inv="' + invoiceNumber + '" ' +
                'data-name="' + customerName + '" ' +
                'data-email="' + customerEmail + '" ' +
                'data-balance="' + outstandingBalance + '" ' +
                'title="Send Reminder"><i class="fa-solid fa-envelope"></i></button>' +
            '</div>' +
          '</td>' +
        '</tr>';
      }).join('');

    } catch(loadError){
      tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error: ' + loadError.message + '</td></tr>';
    }
  }

  // Load customer confirmations awaiting verification
  async function loadPendingConfirmations() {
    var section = document.getElementById('verificationSection');
    var body = document.getElementById('verificationBody');
    var badgeCount = document.getElementById('verificationBadgeCount');
    if (!section || !body) return;

    try {
      var response = await fetch('../api/payments.php?status=pending', { credentials: 'include' });
      var data = await response.json();

      if (response.ok && data.success === true) {
        var payments = data.data.payments || [];
        if (payments.length === 0) {
          section.style.display = 'none';
          return;
        }

        section.style.display = 'block';
        if (badgeCount) badgeCount.textContent = payments.length;

        body.innerHTML = payments.map(function(p) {
          var pNotes = p.notes || '';
          if (pNotes.indexOf('Customer Self-Reported Confirmation. Customer Notes: ') === 0) {
            pNotes = pNotes.replace('Customer Self-Reported Confirmation. Customer Notes: ', '');
          }
          if (pNotes.trim() === '') {
            pNotes = '<span class="text-muted italic">No remarks</span>';
          }
          
          return '<tr>' +
            '<td class="fw-bold" style="padding: 12px; border-bottom: 1px solid #dee2e6;">' +
              '<a href="print_sales_restored.php?id=' + p.invoice_id + '" target="_blank" title="View invoice details" style="color: #4f46e5; text-decoration: none; font-weight: bold;">' +
                (p.invoice_number || 'N/A') +
              '</a>' +
            '</td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;">' + (p.customer_name || 'N/A') + '</td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;">' + p.payment_date + '</td>' +
            '<td class="fw-bold text-success" style="padding: 12px; border-bottom: 1px solid #dee2e6;">₹' + Number(p.amount).toFixed(2) + '</td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>' + p.reference_number + '</code></td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><span class="badge bg-secondary text-uppercase" style="background-color: #6c757d; color: #fff; padding: 3px 6px; border-radius: 4px;">' + p.payment_method + '</span></td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="' + (p.notes || '') + '">' + pNotes + '</td>' +
            '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; text-align: center;">' +
              '<button class="btn btn-sm btn-success text-white" style="background-color: #198754; border-color: #198754; padding: 4px 10px; font-size: 12px; margin-right: 5px;" onclick="verifyPayment(' + p.id + ', \'approve\')"><i class="fa-solid fa-check"></i> Approve</button>' +
              '<button class="btn btn-sm btn-danger text-white" style="background-color: #dc3545; border-color: #dc3545; padding: 4px 10px; font-size: 12px;" onclick="verifyPayment(' + p.id + ', \'reject\')"><i class="fa-solid fa-xmark"></i> Reject</button>' +
            '</td>' +
          '</tr>';
        }).join('');
      }
    } catch(err) {
      console.error('Failed to load confirmations:', err);
    }
  }

  // Merchant actions for pending self-reported payments
  window.verifyPayment = function(paymentId, action) {
    if (typeof Swal !== 'function') {
      // Fallback if SweetAlert2 is not loaded
      var confirmed = confirm('Are you sure you want to ' + action + ' this payment confirmation?');
      if (!confirmed) return;
      executeVerifyPayment(paymentId, action);
      return;
    }

    Swal.fire({
      title: 'Are you sure?',
      text: "Do you want to " + action + " this payment confirmation?",
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: action === 'approve' ? '#198754' : '#dc3545',
      cancelButtonColor: '#6c757d',
      confirmButtonText: action === 'approve' ? 'Yes, approve it!' : 'Yes, reject it!'
    }).then(function(result) {
      if (result.isConfirmed) {
        executeVerifyPayment(paymentId, action);
      }
    });
  };

  async function executeVerifyPayment(paymentId, action) {
    try {
      var response = await fetch('../api/verify_payment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payment_id: paymentId, action: action }),
        credentials: 'include'
      });
      var data = await response.json();

      if (response.ok && data.success === true) {
        if (typeof Swal === 'function') {
          Swal.fire(
            action === 'approve' ? 'Approved!' : 'Rejected!',
            data.message || 'Payment updated successfully.',
            'success'
          );
        } else if (typeof showSuccess === 'function') {
          showSuccess(data.message || 'Payment updated successfully!');
        } else {
          alert(data.message || 'Payment updated successfully!');
        }
        // Refresh views
        loadPendingConfirmations();
        loadPendingPayments();
        if (typeof window.refreshHeaderNotification === 'function') {
          window.refreshHeaderNotification();
        }
      } else {
        throw new Error(data.error || 'Failed to verify payment');
      }
    } catch(err) {
      if (typeof Swal === 'function') {
        Swal.fire('Error!', err.message, 'error');
      } else if (typeof showError === 'function') {
        showError(err.message);
      } else {
        alert('Error: ' + err.message);
      }
    }
  }

  // Initial data load
  loadPendingPayments();
  loadPendingConfirmations();

  // Search functionality
  var searchButton = document.getElementById('btnPendingSearch');
  var searchField = document.getElementById('pendingSearchInput');
  if (searchButton && searchField) {
    searchButton.onclick = function() { loadPendingPayments(searchField.value); };
    searchField.onkeyup = function(event) { if (event.key === 'Enter') loadPendingPayments(searchField.value); };
  }

  // Email Reminder Modal Logic
  var recipientField = document.getElementById('reminderTo');
  var subjectField = document.getElementById('reminderSubject');
  var messageField = document.getElementById('reminderMessage');
  var sendButton = document.getElementById('btnRealSend');
  var reminderModalInstance = null;

  /**
   * Updates the mailto: link on the send button whenever form fields change
   */
  function refreshMailtoLink() {
      var recipientEmail = recipientField ? recipientField.value : '';
      var emailSubject = subjectField ? subjectField.value : '';
      var emailBody = messageField ? messageField.value : '';
      if (sendButton) {
          sendButton.href = `mailto:${recipientEmail}?subject=${encodeURIComponent(emailSubject)}&body=${encodeURIComponent(emailBody)}`;
      }
  }

  [recipientField, subjectField, messageField].forEach(function(field) {
      if (field) field.addEventListener('input', refreshMailtoLink);
  });

  // Log the reminder attempt to the server
  if (sendButton) {
    sendButton.addEventListener('click', function() {
      fetch('../api/send_reminder.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ to: recipientField.value, subject: subjectField.value, message: messageField.value }),
          credentials: 'include'
      }).catch(function(logError) { console.error('Logging failed:', logError); });

      setTimeout(function() {
          if (reminderModalInstance) reminderModalInstance.hide();
      }, 1000);
    });
  }

  /**
   * Opens the email reminder modal pre-filled with customer and invoice details
   */
  window.openEmailReminderModal = function(reminderData) {
      var customerEmail = reminderData.email || '';
      var invoiceNumber = reminderData.inv || '';
      var customerName = reminderData.name || '';
      var balanceDue = reminderData.balance || '';
      var invoiceId = reminderData.id || '';
      var token = reminderData.token || '';

      if(!customerEmail) {
          alert('Customer has no email address!');
          return;
      }

      recipientField.value = customerEmail;
      subjectField.value = 'Payment Pending - Invoice #' + invoiceNumber;

      var pathParts = window.location.pathname.split('/');
      pathParts.pop(); // remove 'pending_payments.php'
      var portalLink = window.location.origin + pathParts.join('/') + '/payment_portal.php?id=' + invoiceId + '&token=' + token;

      var reminderMessage = `Hello ${customerName},\n\nThis is a friendly reminder that your payment for invoice #${invoiceNumber} is still pending. \n\nOutstanding Balance: ₹${balanceDue}\n\nYou can view the invoice details and securely make a payment online at:\n${portalLink}\n\nPlease settle the payment at your earliest convenience.\n\nThank you,\n<?php echo htmlspecialchars($user_name ?? 'Merchant'); ?>`;
      messageField.value = reminderMessage;

      refreshMailtoLink();

      if (!reminderModalInstance) {
          reminderModalInstance = new bootstrap.Modal(document.getElementById('emailReminderModal'));
      }
      reminderModalInstance.show();
  };

  // Delegate click events for dynamically generated reminder buttons
  document.addEventListener('click', function(event) {
      var reminderButton = event.target.closest('.btn-reminder');
      if (reminderButton) {
          window.openEmailReminderModal(reminderButton.dataset);
      }
  });

})();
</script>

<style>
.section1 {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #fff;
    margin-bottom: 20px;
}
.title {
    font-size: 24px;
    font-weight: 600;
    color: #333;
}
.invoice-table {
    padding: 0 20px;
}
.btn-secondary {
    background-color: #6c757d;
    color: white;
    text-decoration: none;
    padding: 5px 15px;
    border-radius: 4px;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn-secondary:hover {
    background-color: #5a6268;
    color: white;
}
.btn-group {
    display: flex;
    gap: 5px;
}
</style>

<?php include '../includes/footer.php'; ?>
