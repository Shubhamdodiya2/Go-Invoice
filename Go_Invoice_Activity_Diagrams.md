# Go-Invoice System Activity Diagrams

This document contains technically accurate activity diagrams for the Go-Invoice management system, based on the actual implementation of the PHP backend.

## 1. User Authentication
```mermaid
activityDiagram
    start
    :Open Website;
    :Enter Email & Password;
    if (Validate Input (Empty?)) then (NO)
        :Show "Email and Password required";
        stop
    else (YES)
        :Check Super Admin Credentials;
        if (Match?) then (YES)
            :Start Admin Session;
            :Redirect to Dashboard;
            stop
        else (NO)
            :Check Database (users table);
            if (User Found & Password Correct?) then (YES)
                :Start User Session;
                :Redirect to Dashboard;
                stop
            else (NO)
                :Show "Invalid email or password";
                :Retry Login;
                stop
            endif
        endif
    endif
```

## 2. Customer Management
```mermaid
activityDiagram
    start
    :Access Customer Directory;
    :Fetch Customers from 'users' table;
    :Display Customer List;
    while (Select Action) is (Performed)
        if (Action == View Details) then (VIEW)
            :Redirect to user_details.php;
            :Display Complete Profile;
        else if (Action == Toggle Status) then (TOGGLE)
            :Update 'status' (Active/Inactive);
            :Save to Database;
            :Refresh Table;
        else if (Action == Delete) then (DELETE)
            :Confirm Deletion;
            :Delete User from 'users' table;
            :Refresh Table;
        endif
    endwhile
    stop
```

## 3. Sales Invoice Creation
```mermaid
activityDiagram
    start
    :Load Invoice Form;
    :Fetch Customers & Products;
    :Select Customer;
    repeat
        :Add Product to Line Items;
        :Enter Quantity & Rate;
        :Calculate GST (Line Amount);
    backward: Add More? (YES);
    until (NO)
    :Recalculate Subtotal, GST, and Grand Total;
    :Enter Payment Details (Date, Status, Method);
    if (Click Save) then (YES)
        :Validate Form Input;
        :Save Invoice to 'sales_invoices';
        :Save Line Items to 'sales_invoice_items';
        if (Success?) then (YES)
            :Generate Invoice PDF/View;
            :Refresh Registry;
        else (NO)
            :Show Database Error;
        endif
    endif
    stop
```

## 4. Payment Management
```mermaid
activityDiagram
    start
    :Click Record Payment;
    :Select Customer & Optional Invoice;
    :Enter Amount & Date;
    :Choose Payment Method;
    if (Input Valid?) then (YES)
        :Insert Record into 'payments' table;
        :Link to Invoice (if provided);
        :Update Invoice Payment Status;
        if (Fully Paid?) then (YES)
            :Update Invoice status to 'Paid';
        else (NO)
            :Update Invoice status to 'Partial';
        endif
        :Show Success Message;
    else (NO)
        :Show Input Error;
    endif
    stop
```

## 5. Product Management
```mermaid
activityDiagram
    start
    :Open Product Catalog;
    :Fetch Products from 'products' table;
    :Display List;
    if (Select Edit Product) then (YES)
        :Open Edit Modal;
        :Modify Price, GST Rate, or Stock;
        :Validate Input;
        :Update 'products' table;
        :Refresh Catalog;
    else if (Select Delete Product) then (DELETE)
        :Check Reference in Invoices;
        if (Found?) then (YES)
            :Show Warning (Linked Data);
        else (NO)
            :Delete Record;
        endif
    endif
    stop
```
