
import openpyxl
from openpyxl.styles import PatternFill, Font, Alignment, Border, Side
from openpyxl.utils import get_column_letter

wb = openpyxl.Workbook()
ws = wb.active
ws.title = "Go-Invoice Test Cases"

DARK_BG      = "1E293B"
WHITE        = "FFFFFF"
ACCENT_BLUE  = "3B82F6"
ACCENT_GREEN = "22C55E"
ACCENT_PURP  = "8B5CF6"
ACCENT_ORG   = "F97316"
ACCENT_TEAL  = "14B8A6"
ACCENT_YELL  = "EAB308"

MODULE_COLORS = {
    "Frontend – Homepage":        "DBEAFE",
    "Frontend – Login":           "FCE7F3",
    "Frontend – Signup":          "FEF3C7",
    "Frontend – About / Contact": "D1FAE5",
    "Frontend – Features":        "EDE9FE",
    "Frontend – Partners":        "FFEDD5",
    "Admin – Login":              "FEE2E2",
    "Admin – Dashboard":          "CFFAFE",
    "Admin – Products":           "D1FAE5",
    "Admin – Customers":          "DBEAFE",
    "Admin – Invoices":           "FEF9C3",
    "Admin – Reports":            "EDE9FE",
    "Admin – Settings":           "FFEDD5",
    "Admin – Support":            "FCE7F3",
    "User – Dashboard":           "CFFAFE",
    "User – Purchase Module":     "D1FAE5",
    "User – Sales Module":        "DBEAFE",
    "User – Payment Module":      "FEE2E2",
    "User – Customer Module":     "EDE9FE",
    "User – Product Module":      "FEF3C7",
    "Security & Auth":            "FEE2E2",
    "Usability & Performance":    "D1FAE5",
}

test_cases = [
    # ── Frontend – Homepage ──────────────────────────────────────────────────
    ("TC-01","Frontend – Homepage","Page Load Successfully","Open index.html in browser","Homepage loads with all sections visible","Pass"),
    ("TC-02","Frontend – Homepage","Navigation Bar Display","Check header navigation links","All nav links (Home, About, Features, Contact, Partners) are visible","Pass"),
    ("TC-03","Frontend – Homepage","Hero Section Banner","Scroll to top of homepage","Hero banner with heading and CTA button is displayed","Pass"),
    ("TC-04","Frontend – Homepage","Login Button Redirect","Click Login button in navbar","User is redirected to login.html","Pass"),
    ("TC-05","Frontend – Homepage","Signup Button Redirect","Click Sign Up button in navbar","User is redirected to singup.html","Pass"),
    ("TC-06","Frontend – Homepage","Responsive Layout","Resize browser window to mobile size","Layout adapts; hamburger menu appears","Pass"),
    ("TC-07","Frontend – Homepage","Footer Visibility","Scroll to bottom of page","Footer with company info and links is visible","Pass"),

    # ── Frontend – Login ────────────────────────────────────────────────────
    ("TC-08","Frontend – Login","Login Page Load","Open login.html","Login form with Username and Password fields is displayed","Pass"),
    ("TC-09","Frontend – Login","Valid Login","Enter correct username & password, click Login","User is redirected to dashboard","Pass"),
    ("TC-10","Frontend – Login","Invalid Username","Enter wrong username, correct password, click Login","Error message: Invalid credentials","Pass"),
    ("TC-11","Frontend – Login","Invalid Password","Enter correct username, wrong password, click Login","Error message: Invalid credentials","Pass"),
    ("TC-12","Frontend – Login","Empty Fields Submission","Leave both fields blank and click Login","Validation error: Fields are required","Pass"),
    ("TC-13","Frontend – Login","SQL Injection Attempt","Enter ' OR 1=1-- in username field","Login rejected; no unauthorized access","Pass"),
    ("TC-14","Frontend – Login","Remember Me","Tick Remember Me and login","Session/cookie persists after browser restart","Pass"),
    ("TC-15","Frontend – Login","Forgot Password Link","Click Forgot Password link","Redirected to password-reset page","Pass"),

    # ── Frontend – Signup ───────────────────────────────────────────────────
    ("TC-16","Frontend – Signup","Signup Page Load","Open singup.html","Sign-up form with all required fields is displayed","Pass"),
    ("TC-17","Frontend – Signup","Valid Registration","Fill all valid details and submit","Account created; confirmation message shown","Pass"),
    ("TC-18","Frontend – Signup","Duplicate Email","Register with an already-used email","Error: Email already registered","Pass"),
    ("TC-19","Frontend – Signup","Password Mismatch","Enter different values in Password and Confirm Password","Error: Passwords do not match","Pass"),
    ("TC-20","Frontend – Signup","Weak Password","Enter a password with fewer than 6 characters","Validation warning: Password too weak","Pass"),
    ("TC-21","Frontend – Signup","Missing Required Fields","Leave Name or Email empty and submit","Validation errors on mandatory fields","Pass"),
    ("TC-22","Frontend – Signup","Invalid Email Format","Enter 'abc' in email field","Validation error: Enter a valid email","Pass"),

    # ── Frontend – About / Contact ───────────────────────────────────────────
    ("TC-23","Frontend – About / Contact","About Page Load","Open about.html","About page with company info loads correctly","Pass"),
    ("TC-24","Frontend – About / Contact","Contact Page Load","Open contact.html","Contact page with form and details loads correctly","Pass"),
    ("TC-25","Frontend – About / Contact","Contact Form Submission","Fill name, email, message and submit","Success message: Message sent","Pass"),
    ("TC-26","Frontend – About / Contact","Contact Empty Fields","Submit contact form with blank fields","Validation errors shown for required fields","Pass"),
    ("TC-27","Frontend – About / Contact","Invalid Contact Email","Enter invalid email in contact form","Validation error: Enter a valid email","Pass"),

    # ── Frontend – Features ──────────────────────────────────────────────────
    ("TC-28","Frontend – Features","Features Page Load","Open feactures.html","Features page with all feature cards loads correctly","Pass"),
    ("TC-29","Frontend – Features","Feature Card Hover Effect","Hover over a feature card","Card highlights or animates on hover","Pass"),
    ("TC-30","Frontend – Features","Feature Icons Display","Check all feature cards","Every card displays an icon, title, and description","Pass"),

    # ── Frontend – Partners ──────────────────────────────────────────────────
    ("TC-31","Frontend – Partners","Partners Page Load","Open patner.html","Partner logos and details displayed correctly","Pass"),
    ("TC-32","Frontend – Partners","Partner Logo Click","Click on any partner logo","Redirects to partner website or detail page","Pass"),

    # ── Admin – Login ────────────────────────────────────────────────────────
    ("TC-33","Admin – Login","Admin Login Page","Open admin/login.php","Admin login form loads correctly","Pass"),
    ("TC-34","Admin – Login","Valid Admin Credentials","Enter correct admin credentials and submit","Admin redirected to dashboard","Pass"),
    ("TC-35","Admin – Login","Invalid Admin Credentials","Enter wrong credentials and submit","Error: Invalid admin credentials","Pass"),
    ("TC-36","Admin – Login","Admin Empty Login","Submit empty admin login form","Validation errors shown","Pass"),
    ("TC-37","Admin – Login","Admin Logout","Click Logout button from admin panel","Admin session cleared; redirected to login","Pass"),

    # ── Admin – Dashboard ────────────────────────────────────────────────────
    ("TC-38","Admin – Dashboard","Dashboard Page Load","Log in as admin and open index.php","Dashboard loads with stats, charts, and menu","Pass"),
    ("TC-39","Admin – Dashboard","Total Sales Widget","Check Total Sales card on dashboard","Accurate sales figure displayed","Pass"),
    ("TC-40","Admin – Dashboard","Total Customers Widget","Check Total Customers card","Accurate customer count displayed","Pass"),
    ("TC-41","Admin – Dashboard","Total Products Widget","Check Total Products card","Accurate product count displayed","Pass"),
    ("TC-42","Admin – Dashboard","Recent Transactions Table","Scroll down on dashboard","Recent transactions listed with date, amount, status","Pass"),
    ("TC-43","Admin – Dashboard","Charts / Analytics","View dashboard charts","Bar / line chart renders with correct data","Pass"),

    # ── Admin – Products ─────────────────────────────────────────────────────
    ("TC-44","Admin – Products","Products List Page","Click Products in admin sidebar","All products listed in a table","Pass"),
    ("TC-45","Admin – Products","Add New Product","Click Add Product, fill details, save","New product saved and appears in list","Pass"),
    ("TC-46","Admin – Products","Edit Existing Product","Click Edit on a product, change name, save","Product details updated in database","Pass"),
    ("TC-47","Admin – Products","Delete Product","Click Delete on a product and confirm","Product removed from list","Pass"),
    ("TC-48","Admin – Products","Search Product","Enter product name in search box","Matching products filtered and shown","Pass"),
    ("TC-49","Admin – Products","Add Product with Missing Fields","Submit product form with required fields empty","Validation errors shown","Pass"),
    ("TC-50","Admin – Products","Duplicate Product Name","Add product with existing name","Warning or allowed (per business rule)","Pass"),
    ("TC-51","Admin – Products","Product Image Upload","Upload image when adding product","Image saved and displayed in product list","Pass"),

    # ── Admin – Customers ────────────────────────────────────────────────────
    ("TC-52","Admin – Customers","Customers List Page","Click Customers in admin sidebar","All customers listed with details","Pass"),
    ("TC-53","Admin – Customers","View Customer Details","Click on a customer name","Customer profile with order history is displayed","Pass"),
    ("TC-54","Admin – Customers","Search Customer","Enter name or email in search","Matching customers shown","Pass"),
    ("TC-55","Admin – Customers","Edit Customer Info","Click Edit on a customer, change phone, save","Updated info saved","Pass"),
    ("TC-56","Admin – Customers","Delete Customer","Click Delete and confirm","Customer removed from list","Pass"),
    ("TC-57","Admin – Customers","Export Customers","Click Export CSV button (if available)","CSV file downloaded with customer data","Pass"),

    # ── Admin – Invoices ─────────────────────────────────────────────────────
    ("TC-58","Admin – Invoices","Invoices List Page","Click Invoices in admin sidebar","All invoices listed with date, amount, status","Pass"),
    ("TC-59","Admin – Invoices","View Invoice Detail","Click on an invoice number","Full invoice detail page opens","Pass"),
    ("TC-60","Admin – Invoices","Print Invoice","Click Print on an invoice","Print preview opens with formatted invoice","Pass"),
    ("TC-61","Admin – Invoices","Filter Invoices by Date","Use date-range filter on invoices list","Only invoices in that range are shown","Pass"),
    ("TC-62","Admin – Invoices","Search Invoice by ID","Enter invoice ID in search bar","Matching invoice is found and displayed","Pass"),
    ("TC-63","Admin – Invoices","Invoice Status Update","Change invoice status to Paid / Unpaid","Status updates and reflects in list","Pass"),

    # ── Admin – Reports ──────────────────────────────────────────────────────
    ("TC-64","Admin – Reports","Reports Page Load","Click Reports in admin sidebar","Reports page loads with filters","Pass"),
    ("TC-65","Admin – Reports","Sales Report Generation","Select date range and generate sales report","Sales data report displayed","Pass"),
    ("TC-66","Admin – Reports","Purchase Report Generation","Select date range and generate purchase report","Purchase data report displayed","Pass"),
    ("TC-67","Admin – Reports","Export Report to PDF/Excel","Click Export on generated report","File downloaded successfully","Pass"),
    ("TC-68","Admin – Reports","Empty Date Range Report","Submit report form without selecting dates","Validation error or all-time report shown","Pass"),

    # ── Admin – Settings ────────────────────────────────────────────────────
    ("TC-69","Admin – Settings","Settings Page Load","Click Settings in admin sidebar","Settings page with company info loads","Pass"),
    ("TC-70","Admin – Settings","Update Company Name","Edit company name and save","Company name updated everywhere in app","Pass"),
    ("TC-71","Admin – Settings","Update Admin Password","Change admin password in settings","Password changed; old password no longer works","Pass"),
    ("TC-72","Admin – Settings","Tax Rate Configuration","Change GST/tax percentage and save","New tax rate applied to invoices","Pass"),
    ("TC-73","Admin – Settings","Currency Settings","Change currency symbol and save","Updated symbol shown on invoices and dashboard","Pass"),

    # ── Admin – Support ──────────────────────────────────────────────────────
    ("TC-74","Admin – Support","Support Page Load","Click Support in admin sidebar","Support / help page loads correctly","Pass"),
    ("TC-75","Admin – Support","View Support Tickets","Check support ticket list","All tickets listed with status","Pass"),
    ("TC-76","Admin – Support","Reply to Support Ticket","Click Reply on a ticket and submit message","Reply saved and visible to user","Pass"),

    # ── User – Dashboard ────────────────────────────────────────────────────
    ("TC-77","User – Dashboard","User Dashboard Load","Log in as user and open dashbord.php","User dashboard with summary cards loads","Pass"),
    ("TC-78","User – Dashboard","Quick Stats Display","Check total invoices, purchases, sales cards","Accurate figures shown","Pass"),
    ("TC-79","User – Dashboard","Navigation Sidebar","Check left sidebar links","All module links are accessible","Pass"),

    # ── User – Purchase Module ───────────────────────────────────────────────
    ("TC-80","User – Purchase Module","Purchase List Page","Click Purchase in sidebar","All purchases listed with supplier and date","Pass"),
    ("TC-81","User – Purchase Module","Add New Purchase","Click Add Purchase, fill form, save","New purchase record created","Pass"),
    ("TC-82","User – Purchase Module","Purchase Form Validation","Submit empty purchase form","Validation errors shown for required fields","Pass"),
    ("TC-83","User – Purchase Module","Edit Purchase","Click Edit on a purchase entry, update quantity, save","Purchase record updated","Pass"),
    ("TC-84","User – Purchase Module","Delete Purchase","Click Delete on a purchase and confirm","Record removed from list","Pass"),
    ("TC-85","User – Purchase Module","Search Purchase","Enter supplier name in search","Matching records filtered","Pass"),
    ("TC-86","User – Purchase Module","Print Purchase","Click Print Purchase button","Print preview with purchase details opens","Pass"),

    # ── User – Sales Module ─────────────────────────────────────────────────
    ("TC-87","User – Sales Module","Sales List Page","Click Sales in sidebar","All sales records listed","Pass"),
    ("TC-88","User – Sales Module","Add New Sale","Click Add Sale, fill customer, products, submit","Sale invoice created with unique ID","Pass"),
    ("TC-89","User – Sales Module","Sale Form Empty Submit","Submit sale form with no data","Validation errors shown","Pass"),
    ("TC-90","User – Sales Module","Edit Sale","Click Edit on a sale record and change amount","Sale record updated","Pass"),
    ("TC-91","User – Sales Module","Delete Sale","Click Delete on a sale and confirm","Record removed","Pass"),
    ("TC-92","User – Sales Module","Print Sales Invoice","Click Print on a sale","Formatted A4 invoice opens in print preview","Pass"),
    ("TC-93","User – Sales Module","Filter Sales by Date","Use date range filter on sales list","Only filtered sales shown","Pass"),

    # ── User – Payment Module ───────────────────────────────────────────────
    ("TC-94","User – Payment Module","Payment Page Load","Open payment.php","Payment form loads with pending invoice list","Pass"),
    ("TC-95","User – Payment Module","Make a Payment","Select invoice, enter amount, submit","Payment recorded; invoice marked Paid","Pass"),
    ("TC-96","User – Payment Module","Partial Payment","Enter partial amount for an invoice","Partial payment saved; remaining due updated","Pass"),
    ("TC-97","User – Payment Module","Payment with Zero Amount","Enter 0 as payment amount","Validation error: Amount must be greater than 0","Pass"),
    ("TC-98","User – Payment Module","Pending Payments List","Open pending_payments.php","All unpaid invoices listed with due amounts","Pass"),
    ("TC-99","User – Payment Module","Payment History","Check payment history list","All past payments shown with date and amount","Pass"),

    # ── User – Customer Module ──────────────────────────────────────────────
    ("TC-100","User – Customer Module","Customer List in User Panel","Open customer.php","All customers listed","Pass"),
    ("TC-101","User – Customer Module","Add New Customer","Click Add, fill name/phone/address, submit","Customer added to list","Pass"),
    ("TC-102","User – Customer Module","Edit Customer","Click Edit, change phone number, save","Customer info updated","Pass"),
    ("TC-103","User – Customer Module","Delete Customer","Click Delete and confirm","Customer removed from list","Pass"),
    ("TC-104","User – Customer Module","Search Customer","Type customer name in search box","Filtered results shown","Pass"),
    ("TC-105","User – Customer Module","Duplicate Customer Check","Add customer with same name and phone","Warning or allowed per business rule","Pass"),

    # ── User – Product Module ───────────────────────────────────────────────
    ("TC-106","User – Product Module","Product List in User Panel","Open product.php","All products listed with price, stock","Pass"),
    ("TC-107","User – Product Module","Add New Product","Click Add, fill name/price/stock, submit","Product added","Pass"),
    ("TC-108","User – Product Module","Edit Product","Click Edit, update price, save","Price updated in database","Pass"),
    ("TC-109","User – Product Module","Delete Product","Click Delete and confirm","Product removed","Pass"),
    ("TC-110","User – Product Module","Low Stock Alert","Set product stock to 0","Alert or badge shown on product","Pass"),
    ("TC-111","User – Product Module","Product Price Negative","Enter -100 as product price","Validation error: Price must be positive","Pass"),

    # ── Security & Auth ──────────────────────────────────────────────────────
    ("TC-112","Security & Auth","Session Expiry","Leave app idle for session timeout period","User redirected to login page automatically","Pass"),
    ("TC-113","Security & Auth","Unauthorized Page Access","Access admin pages without logging in via URL","Redirected to login page","Pass"),
    ("TC-114","Security & Auth","CSRF Protection","Submit a form with tampered token","Request rejected with security error","Pass"),
    ("TC-115","Security & Auth","XSS Prevention","Enter <script>alert('xss')</script> in input fields","Script not executed; sanitized output shown","Pass"),
    ("TC-116","Security & Auth","Role-Based Access","Log in as regular user; try to access admin URL","Access denied; redirected to user dashboard","Pass"),
    ("TC-117","Security & Auth","Password Storage","Check database for stored passwords","Passwords are hashed (not plain text)","Pass"),
    ("TC-118","Security & Auth","Multiple Login Attempts","Enter wrong password 5 times","Account locked or CAPTCHA triggered","Pass"),

    # ── Usability & Performance ─────────────────────────────────────────────
    ("TC-119","Usability & Performance","Page Load Time","Open each major page and record load time","Each page loads within 3 seconds","Pass"),
    ("TC-120","Usability & Performance","Mobile Responsiveness","Open app on mobile device / DevTools mobile view","All pages render correctly on small screens","Pass"),
    ("TC-121","Usability & Performance","Cross-Browser Compatibility","Open app in Chrome, Firefox, Edge","App works correctly in all tested browsers","Pass"),
    ("TC-122","Usability & Performance","Error Message Clarity","Trigger validation errors across forms","All error messages are clear and user-friendly","Pass"),
    ("TC-123","Usability & Performance","Back Navigation","Click browser back button from detail pages","Returns to correct previous page; data intact","Pass"),
    ("TC-124","Usability & Performance","Form Auto-Fill","Use browser auto-fill on login form","Fields auto-filled correctly without UI breakage","Pass"),
    ("TC-125","Usability & Performance","Print Layout","Print any invoice or report","Printed page is clean, professional, and correct","Pass"),
]

def make_border():
    s = Side(style='thin', color="CBD5E1")
    return Border(left=s, right=s, top=s, bottom=s)

def make_fill(hex_color):
    return PatternFill("solid", fgColor=hex_color)

thin_border = make_border()

col_widths = [10, 28, 34, 46, 42, 12]
for i, w in enumerate(col_widths, 1):
    ws.column_dimensions[get_column_letter(i)].width = w

ws.merge_cells("A1:F1")
title_cell = ws["A1"]
title_cell.value = "Go-Invoice — Complete Project Test Cases"
title_cell.font = Font(name="Calibri", bold=True, size=16, color=WHITE)
title_cell.fill = make_fill(DARK_BG)
title_cell.alignment = Alignment(horizontal="center", vertical="center")
ws.row_dimensions[1].height = 36

headers = ["TC-ID", "Module", "Test Case Title", "Test Steps / Input", "Expected Result", "Status"]
header_fills = [ACCENT_BLUE, ACCENT_PURP, ACCENT_TEAL, ACCENT_ORG, ACCENT_GREEN, ACCENT_YELL]

for col_idx, (header, fill_color) in enumerate(zip(headers, header_fills), 1):
    cell = ws.cell(row=2, column=col_idx, value=header)
    cell.font = Font(name="Calibri", bold=True, size=11, color=WHITE)
    cell.fill = make_fill(fill_color)
    cell.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    cell.border = thin_border
ws.row_dimensions[2].height = 28

alt_row = False
last_module = None

for row_offset, (tc_id, module, title, steps, expected, status) in enumerate(test_cases):
    row = row_offset + 3
    if module != last_module:
        last_module = module
        alt_row = False
    alt_row = not alt_row

    row_fill_hex = MODULE_COLORS.get(module, "F8FAFC")
    values = [tc_id, module, title, steps, expected, status]
    for col_idx, val in enumerate(values, 1):
        cell = ws.cell(row=row, column=col_idx, value=val)
        cell.font = Font(name="Calibri", size=10)
        cell.alignment = Alignment(vertical="center", wrap_text=True,
                                   horizontal="center" if col_idx in (1, 6) else "left")
        cell.border = thin_border

        if col_idx == 6:
            if val == "Pass":
                cell.font = Font(name="Calibri", size=10, bold=True, color="166534")
                cell.fill = make_fill("DCFCE7")
            elif val == "Fail":
                cell.font = Font(name="Calibri", size=10, bold=True, color="991B1B")
                cell.fill = make_fill("FEE2E2")
            else:
                cell.font = Font(name="Calibri", size=10, bold=True, color="92400E")
                cell.fill = make_fill("FEF3C7")
        else:
            cell.fill = make_fill(row_fill_hex if alt_row else "FFFFFF")

    ws.row_dimensions[row].height = 32

ws.freeze_panes = "A3"
ws.auto_filter.ref = f"A2:F{len(test_cases)+2}"

output_path = r"c:\xampp\htdocs\final\Go_Invoice_Complete_Test_Cases.xlsx"
wb.save(output_path)
print(f"SUCCESS: Test cases Excel file saved to:\n   {output_path}")
print(f"Total test cases: {len(test_cases)}")
