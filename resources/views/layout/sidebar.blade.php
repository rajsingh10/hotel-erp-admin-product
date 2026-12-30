@php
    $user = auth()->user();
    $isStaff = $user && $user->role === 'staff';
    $settings = \App\Models\Setting::first();

    $showErpSection = tenant_has_module(['Products', 'Categories & Brands', 'Orders', 'Purchases', 'Manage Inventory', 'Inventory', 'Tables', 'Vendors']) && (
        (tenant_has_module('Products') && (app('hasPermission')(1, 'view') || app('hasPermission')(1, 'add'))) ||
        (tenant_has_module('Categories & Brands') && app('hasPermission')(8, 'view')) ||
        (tenant_has_module('Orders') && (app('hasPermission')(2, 'view') || app('hasPermission')(2, 'add'))) ||
        (tenant_has_module('Purchases') && (app('hasPermission')(3, 'view') || app('hasPermission')(3, 'add'))) ||
        (tenant_has_module(['Inventory', 'Manage Inventory']) && app('hasPermission')(17, 'view')) ||
        (tenant_has_module('Tables') && (app('hasPermission')(9, 'view') || app('hasPermission')(9, 'add') || app('hasPermission')(2, 'view'))) ||
        (tenant_has_module('Vendors') && (app('hasPermission')(10, 'view') || app('hasPermission')(10, 'add')))
    );

    $showAccountingSection = tenant_has_module(['Accounting', 'Manage Accounting', 'Expenses', 'Cash & Bank', 'Credit/Debit Notes', 'GST Reports', 'Reports']) && (
        (tenant_has_module(['Accounting', 'Manage Accounting']) && app('hasPermission')(16, 'view')) ||
        (tenant_has_module('Expenses') && (app('hasPermission')(5, 'view') || app('hasPermission')(5, 'add'))) ||
        (tenant_has_module('Cash & Bank') && app('hasPermission')(27, 'view')) ||
        (tenant_has_module('Credit/Debit Notes') && app('hasPermission')(30, 'view')) ||
        (tenant_has_module('GST Reports') && app('hasPermission')(20, 'view')) ||
        tenant_has_module('Reports')
    );

    // Staff checks
    $canAllStaff = tenant_has_sub_module(['All Staff', 'all-staff', 'Staff', 'staff', 'Staff List', 'Employees'], ['Employees', 'Staff', 'HR']);
    $canNewStaff = tenant_has_sub_module(['Add Staff', 'add-staff', 'New Staff', 'new-staff', 'Create Staff', 'Staff', 'staff', 'Employees'], ['Employees', 'Staff', 'HR']);
    if (!$canAllStaff && !$canNewStaff && tenant_has_module(['Employees', 'Staff', 'HR'])) {
        $canAllStaff = true;
        $canNewStaff = true;
    }
    $canStaffItem = in_array($user ? $user->role : '', ['admin', 'hr', 'sub-admin']) && tenant_has_module(['Employees', 'Staff', 'HR']) && app('hasPermission')(11, 'view') && ($canAllStaff || $canNewStaff);

    // Other HR checks (Attendance, Leaves, Payroll, Advance Pay)
    $canManageAttendance = tenant_has_sub_module(['Manage Attendance', 'manage-attendance', 'mark-attendance'], 'Attendance');
    $canAttendanceSummary = tenant_has_sub_module(['Attendance', 'attendance-summary', 'attendance-list'], 'Attendance');
    if (!$canManageAttendance && !$canAttendanceSummary && tenant_has_module('Attendance')) {
        $canManageAttendance = true;
        $canAttendanceSummary = true;
    }
    $canAttendanceItem = tenant_has_module('Attendance') && (app('hasPermission')(26, 'view') || app('hasPermission')(26, 'add')) && ($canManageAttendance || $canAttendanceSummary);

    $canAllLeaves = tenant_has_sub_module(['All Leaves', 'all-leaves'], 'Leaves');
    $canLeaveRequest = tenant_has_sub_module(['Leave Request', 'leave-request'], 'Leaves');
    $canAddLeave = tenant_has_sub_module(['Add Leave', 'add-leave'], 'Leaves');
    if (!$canAllLeaves && !$canLeaveRequest && !$canAddLeave && tenant_has_module('Leaves')) {
        $canAllLeaves = true;
        $canLeaveRequest = true;
        $canAddLeave = true;
    }
    $canLeavesItem = tenant_has_module('Leaves') && (app('hasPermission')(28, 'view') || app('hasPermission')(28, 'add')) && ($canAllLeaves || $canLeaveRequest || $canAddLeave);

    $canViewPayroll = tenant_has_sub_module(['View Payroll', 'view-payroll', 'payroll-list'], 'Payroll');
    $canManagePayroll = tenant_has_sub_module(['Manage Payroll', 'manage-payroll'], 'Payroll');
    $canAddPayroll = tenant_has_sub_module(['Add Payroll', 'add-payroll'], 'Payroll');
    $canGroupSalary = tenant_has_sub_module(['Group Salary', 'group-salary'], 'Payroll');
    if (!$canViewPayroll && !$canManagePayroll && !$canAddPayroll && !$canGroupSalary && tenant_has_module('Payroll')) {
        $canViewPayroll = true;
        $canManagePayroll = true;
        $canAddPayroll = true;
    }
    $canPayrollItem = tenant_has_module('Payroll') && (app('hasPermission')(29, 'view') || app('hasPermission')(29, 'add')) && ($canViewPayroll || $canManagePayroll || $canAddPayroll || $canGroupSalary);

    $canAllAdvancePay = tenant_has_sub_module(['All Advance Pay', 'all-advance-pay'], 'Advance Pay');
    $canNewAdvancePay = tenant_has_sub_module(['New Advance Pay', 'new-advance-pay'], 'Advance Pay');
    if (!$canAllAdvancePay && !$canNewAdvancePay && tenant_has_module('Advance Pay')) {
        $canAllAdvancePay = true;
        $canNewAdvancePay = true;
    }
    $canAdvancePayItem = tenant_has_module('Advance Pay') && ($user && $user->role === 'admin') && (app('hasPermission')(23, 'view') || app('hasPermission')(23, 'add')) && ($canAllAdvancePay || $canNewAdvancePay);

    $hasOtherHrItems = $canAttendanceItem || $canLeavesItem || $canPayrollItem || $canAdvancePayItem;

    // When only Staff is given from HR: show Staff in ERP after Vendor, and hide HR category
    $showStaffInErp = $canStaffItem && !$hasOtherHrItems;
    $canMyBranchItem = in_array($user ? $user->role : '', ['admin', 'hr', 'sub-admin']) && ($user && $user->role === 'admin' && canUseBranches());
    $showBranchInSettings = ($canMyBranchItem && !$hasOtherHrItems) || tenant_has_sub_module(['My Branch', 'my-branch', 'subbranch', 'sub-branch'], ['Settings', 'General Settings']);

    $showHrSection = $hasOtherHrItems;
    $showErpSection = $showErpSection || $showStaffInErp;
    $showSettingsSection = tenant_has_module(['General Settings', 'Tax Rates', 'Settings']) || $showBranchInSettings;

    $canQuickTakeaway = tenant_has_module('Orders') && app('hasPermission')(2, 'add') && \Illuminate\Support\Facades\Route::has('sales.add');
    $canQuickDineIn = tenant_has_module('Tables') && (app('hasPermission')(9, 'view') || app('hasPermission')(9, 'add') || app('hasPermission')(2, 'add') || app('hasPermission')(2, 'view')) && \Illuminate\Support\Facades\Route::has('tables.create');
    $showSidebarQuickFooter = $canQuickTakeaway || $canQuickDineIn;
@endphp
<style>
    body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-menu>ul>li.menu-title {
        display: none !important;
    }

    /* Compact menu — remove extra white space / padding (old dense look) */
    #sidebar .sidebar-menu,
    #sidebar-menu.sidebar-menu {
        padding: 10px 8px !important;
    }
    #sidebar-menu .sidebar-nav-list > li {
        margin-bottom: 2px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.submenu > ul {
        padding: 4px 0 !important;
        margin: 0 0 4px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.submenu > ul > li {
        margin-bottom: 0 !important;
    }

    #sidebar-menu .sidebar-search-wrap {
        display: flex;
        align-items: center;
        box-sizing: border-box;
        width: 100%;
        height: 34px;
        margin: 0 0 8px;
        padding: 0 10px;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        box-shadow: none;
    }
    #sidebar-menu .sidebar-search-wrap:focus-within {
        border-color: #9ca3af;
    }
    #sidebar-menu .sidebar-search-icon {
        flex-shrink: 0;
        margin-right: 10px;
        color: #9ca3af;
        font-size: 14px;
        line-height: 1;
    }
    #sidebar-menu #sidebar-module-search {
        flex: 1;
        width: 100%;
        min-width: 0;
        height: 100%;
        margin: 0;
        padding: 0;
        border: none !important;
        outline: none !important;
        background: transparent !important;
        box-shadow: none !important;
        font-size: 14px;
        font-weight: 400;
        color: #374151;
        -webkit-appearance: none;
        appearance: none;
    }
    #sidebar-menu #sidebar-module-search::placeholder {
        color: #9ca3af;
        opacity: 1;
    }
    #sidebar-menu #sidebar-module-search:focus {
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
    }

    /* --- Custom Main Menu Styling --- */
    #sidebar-menu .sidebar-nav-list > li > a {
        border-radius: 5px;
        margin-bottom: 2px !important;
        padding: 6px 10px !important;
        display: flex;
        align-items: center;
        font-weight: 600;
        transition: all 0.2s;
        border: 1px solid transparent;
        min-height: 0;
        line-height: 1.25;
    }
    #sidebar-menu .sidebar-nav-list > li > a span {
        margin-left: 8px !important;
        font-size: 14px !important;
    }
    #sidebar-menu .sidebar-nav-list > li > a .menu-arrow {
        top: 50% !important;
        right: 10px !important;
        transform: translateY(-50%) !important;
        line-height: 1 !important;
    }
    #sidebar-menu .sidebar-nav-list > li > a img {
        width: 16px !important;
        height: 16px !important;
    }

    /* Dashboard */
    #sidebar-menu .sidebar-nav-list > li:first-child > a {
        background-color: #1b2942 !important;
        color: #ffffff !important;
    }
    #sidebar-menu .sidebar-nav-list > li:first-child > a i,
    #sidebar-menu .sidebar-nav-list > li:first-child > a img,
    #sidebar-menu .sidebar-nav-list > li:first-child > a span {
        color: #ffffff !important;
    }

    /* ERP Category */
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a:hover,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a.active {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #64748b;
        border-radius: 5px;
        color: #0f172a !important;
        margin-bottom: 2px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a:hover i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-erp > a.active i {
        color: #64748b !important;
    }

    /* Accounting Category */
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a:hover,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a.active {
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-left: 3px solid #22c55e;
        border-radius: 5px;
        color: #0f172a !important;
        margin-bottom: 2px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a:hover i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-accounting > a.active i {
        color: #22c55e !important;
    }

    /* HR Category */
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a:hover,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a.active {
        background-color: #fff7ed;
        border: 1px solid #fed7aa;
        border-left: 3px solid #f97316;
        border-radius: 5px;
        color: #0f172a !important;
        margin-bottom: 2px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a:hover i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-hr > a.active i {
        color: #f97316 !important;
    }

    /* Settings Category */
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a:hover,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a.active {
        background-color: #f0f9ff;
        border: 1px solid #bae6fd;
        border-left: 3px solid #0ea5e9;
        border-radius: 5px;
        color: #0f172a !important;
        margin-bottom: 2px !important;
    }
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a:hover i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-category-settings > a.active i {
        color: #0ea5e9 !important;
    }

    /* Legal policy links: no hover background change */
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a,
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a:hover,
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a.active {
        background-color: transparent !important;
        background: transparent !important;
        color: #1b2850 !important;
    }
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a:hover i,
    #sidebar-menu .sidebar-nav-list > li.sidebar-legal-item > a.active i {
        color: #1b2850 !important;
    }

    /* Prevent span and arrow from turning white on hover */
    #sidebar-menu .sidebar-nav-list > li:not(:first-child) > a:hover span,
    #sidebar-menu .sidebar-nav-list > li:not(:first-child) > a:hover .menu-arrow,
    #sidebar-menu .sidebar-nav-list > li:not(:first-child) > a.active span,
    #sidebar-menu .sidebar-nav-list > li:not(:first-child) > a.active .menu-arrow {
        color: #0f172a !important;
    }

    /* Add some spacing for icons */
    #sidebar-menu .sidebar-nav-list > li > a i {
        margin-right: 8px;
        font-size: 14px;
        width: 18px;
        text-align: center;
    }
    
    /* Ensure submenu arrow is correctly positioned and visible */
    #sidebar-menu .sidebar-nav-list ul li a .menu-arrow {
        margin-left: auto;
    }

    /* --- Submenu Icons & Perfect Alignment (Global Fix) --- */
    
    /* 1. Completely hide the theme's messy default circle bullets */
    #sidebar-menu .sidebar-nav-list > li > ul > li > a::before,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a::after,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a.active::before,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a.active::after,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a:hover::before,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a:hover::after {
        display: none !important;
        content: none !important;
        background: transparent !important;
    }

    /* 2. Standard Submenus — compact, old dense spacing */
    #sidebar-menu .sidebar-nav-list > li > ul > li > a {
        display: flex;
        align-items: center;
        padding: 5px 8px 5px 34px !important;
        color: #64748b;
        font-weight: 500;
        font-size: 13px !important;
        position: relative;
        transition: color 0.15s ease;
        line-height: 1.2;
        min-height: 0;
    }
    
    /* 3. Compact dot under parent icon */
    #sidebar-menu .sidebar-nav-list > li > ul > li > a::before {
        content: "";
        display: block !important;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background-color: #cbd5e1;
        position: absolute;
        left: 14px;
        top: 50%;
        margin-top: -2.5px;
        transition: background-color 0.15s ease;
    }

    /* Hover & Active — no padding nudge (avoids extra white gap) */
    #sidebar-menu .sidebar-nav-list > li > ul > li > a:hover,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a.active {
        color: #ff9f43 !important;
        padding-left: 34px !important;
    }

    #sidebar-menu .sidebar-nav-list > li > ul > li > a:hover::before,
    #sidebar-menu .sidebar-nav-list > li > ul > li > a.active::before {
        background-color: #ff9f43 !important;
    }

    /* 4. Submenus WITH custom icons (like in Settings/Shop) */
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > a {
        padding-left: 34px !important;
    }
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > a::before {
        display: none !important; /* Hide dot since we have an icon */
    }
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > a img,
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > a i {
        width: 15px;
        height: auto;
        font-size: 13px;
        text-align: center;
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        transition: color 0.15s ease;
    }
    /* Nested submenu under module (e.g. Reports children) */
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > ul {
        padding: 2px 0 4px !important;
        margin: 0 !important;
        background: transparent !important;
    }
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > ul > li > a {
        padding: 4px 8px 4px 42px !important;
        font-size: 12px !important;
    }
    #sidebar-menu .sidebar-nav-list > li > ul > li.sidebar-module > ul > li > a::before {
        left: 22px !important;
        width: 4px;
        height: 4px;
    }

    /* Keep sidebar scrollable, but hide scroller chrome (like before) */
    #sidebar {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        width: 260px;
    }
    #sidebar > .slimScrollDiv,
    #sidebar > .sidebar-inner.slimscroll,
    #sidebar .slimScrollDiv,
    #sidebar .sidebar-inner {
        flex: 1 1 auto;
        min-height: 0 !important;
        width: 260px !important;
        height: 100% !important;
        max-height: 100% !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
        scrollbar-width: none; /* Firefox */
        -ms-overflow-style: none; /* IE/Edge legacy */
    }
    #sidebar .slimScrollDiv::-webkit-scrollbar,
    #sidebar .sidebar-inner::-webkit-scrollbar,
    #sidebar::-webkit-scrollbar {
        width: 0 !important;
        height: 0 !important;
        display: none !important;
    }
    /* Hide slimScroll plugin bar/rail so no orange gutter appears */
    #sidebar .slimScrollBar,
    #sidebar .slimScrollRail {
        display: none !important;
        opacity: 0 !important;
        width: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
    #sidebar.has-quick-footer > .slimScrollDiv,
    #sidebar.has-quick-footer > .sidebar-inner.slimscroll,
    #sidebar.has-quick-footer .slimScrollDiv,
    #sidebar.has-quick-footer .sidebar-inner {
        max-height: calc(100% - 68px) !important;
        height: calc(100% - 68px) !important;
    }
    body.mini-sidebar:not(.expand-menu) #sidebar.has-quick-footer > .slimScrollDiv,
    body.mini-sidebar:not(.expand-menu) #sidebar.has-quick-footer > .sidebar-inner.slimscroll,
    body.mini-sidebar:not(.expand-menu) #sidebar.has-quick-footer .slimScrollDiv,
    body.mini-sidebar:not(.expand-menu) #sidebar.has-quick-footer .sidebar-inner {
        max-height: calc(100% - 96px) !important;
        height: calc(100% - 96px) !important;
        width: 80px !important;
    }

    .sidebar-quick-footer {
        display: none;
    }
    @media (min-width: 992px) {
        .sidebar-quick-footer {
            display: flex;
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 6;
            gap: 8px;
            padding: 10px 12px;
            background: var(--theme-color-4, #fff);
            border-top: 1px solid var(--theme-color-24, #ece9f1);
            box-shadow: 0 -8px 18px rgba(15, 23, 42, 0.06);
            flex-shrink: 0;
        }
        #sidebar.has-quick-footer #sidebar-menu {
            padding-bottom: 84px !important;
        }
        .sidebar-quick-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 38px;
            background: #ff9f43;
            color: #fff !important;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            padding: 0 8px;
        }
        .sidebar-quick-btn:hover,
        .sidebar-quick-btn:focus {
            background: #f08a28;
            color: #fff !important;
        }
        .sidebar-quick-btn i {
            font-size: 12px;
        }
        .sidebar-quick-btn.sidebar-quick-dinein {
            background: #1b2850;
        }
        .sidebar-quick-btn.sidebar-quick-dinein:hover,
        .sidebar-quick-btn.sidebar-quick-dinein:focus {
            background: #151e3d;
        }
        body.mini-sidebar:not(.expand-menu) .sidebar-quick-footer {
            flex-direction: column;
            padding: 8px 8px;
            gap: 6px;
        }
        body.mini-sidebar:not(.expand-menu) .sidebar-quick-btn {
            height: 34px;
            padding: 0;
        }
        body.mini-sidebar:not(.expand-menu) .sidebar-quick-btn span {
            display: none;
        }
        body.mini-sidebar:not(.expand-menu) #sidebar.has-quick-footer #sidebar-menu {
            padding-bottom: 96px !important;
        }
    }
    @media (max-width: 991px) {
        .sidebar-quick-footer {
            display: none !important;
        }
        #sidebar,
        #sidebar > .slimScrollDiv,
        #sidebar > .sidebar-inner.slimscroll,
        #sidebar .slimScrollDiv,
        #sidebar .sidebar-inner {
            width: 100% !important;
        }
        #sidebar > .slimScrollDiv,
        #sidebar > .sidebar-inner.slimscroll,
        #sidebar .slimScrollDiv,
        #sidebar .sidebar-inner {
            height: calc(100vh - 120px) !important;
            max-height: calc(100vh - 120px) !important;
        }
        #sidebar.has-quick-footer > .slimScrollDiv,
        #sidebar.has-quick-footer > .sidebar-inner.slimscroll,
        #sidebar.has-quick-footer .slimScrollDiv,
        #sidebar.has-quick-footer .sidebar-inner {
            height: calc(100vh - 120px) !important;
            max-height: calc(100vh - 120px) !important;
        }
    }

    /* Pin Quick Footer & Helpline Card at Bottom of Sidebar without overlap */
    #sidebar {
        display: flex !important;
        flex-direction: column !important;
        background: #ffffff;
        overflow: hidden !important;
    }

    #sidebar > .slimScrollDiv,
    #sidebar.has-quick-footer > .slimScrollDiv {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        height: auto !important;
        max-height: none !important;
        width: 100% !important;
        overflow: hidden !important;
    }

    #sidebar > .slimScrollDiv > .sidebar-inner,
    #sidebar > .sidebar-inner,
    #sidebar.has-quick-footer > .slimScrollDiv > .sidebar-inner,
    #sidebar.has-quick-footer > .sidebar-inner.slimscroll,
    #sidebar.has-quick-footer .sidebar-inner {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        height: 100% !important;
        max-height: 100% !important;
        width: 100% !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
    }

    #sidebar.has-quick-footer #sidebar-menu {
        padding-bottom: 12px !important;
    }

    @media (min-width: 992px) {
        #sidebar .sidebar-quick-footer {
            position: static !important;
            left: auto !important;
            right: auto !important;
            bottom: auto !important;
            flex: 0 0 auto !important;
            width: 100% !important;
            box-shadow: none !important;
        }
    }

    .sidebar-helpline-footer {
        flex: 0 0 auto;
        padding: 8px 10px 9px;
        background: #ffffff;
        border-top: 1px solid #e8ebed;
        z-index: 5;
    }

    .sidebar-helpline-box {
        margin-top: 0;
        padding: 7px 9px;
        border-radius: 9px;
        background: linear-gradient(135deg, #fffaf5 0%, #fff3e6 100%);
        border: 1px solid #fed7aa;
        border-left: 3px solid #ff9f43;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .sidebar-helpline-box:hover {
        border-color: #ff9f43;
        box-shadow: 0 4px 12px rgba(255, 159, 67, 0.16);
        transform: translateY(-1px);
    }

    .sidebar-helpline-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 5px;
        padding-bottom: 5px;
        border-bottom: 1px dashed rgba(249, 115, 22, 0.25);
    }

    .sidebar-helpline-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #1b2850;
    }

    .sidebar-helpline-title i {
        color: #f97316;
        font-size: 13.5px;
        width: 16px;
        text-align: center;
    }

    .sidebar-helpline-status {
        font-size: 9.5px;
        font-weight: 700;
        padding: 1.5px 6px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        white-space: nowrap;
    }

    .sidebar-helpline-status.is-closed {
        background: #ffedd5;
        color: #c2410c;
    }

    .sidebar-helpline-times {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        font-size: 9.8px;
        line-height: 1.3;
        color: #475569;
        white-space: nowrap;
    }

    .sidebar-helpline-time-item {
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .sidebar-helpline-time-item strong {
        color: #1e293b;
        font-weight: 600 !important;
    }

    .sidebar-helpline-sep {
        color: #fdba74;
        font-weight: 700;
    }

    @media (min-width: 991px) {
        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-footer {
            padding: 8px 10px;
        }

        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-box {
            padding: 10px 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-left-width: 1px;
        }

        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-top {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: 0;
            justify-content: center;
        }

        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-title span,
        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-status,
        body.mini-sidebar:not(.expand-menu) .sidebar-helpline-details {
            display: none !important;
        }
    }
</style>

<div class="sidebar{{ $showSidebarQuickFooter ? ' has-quick-footer' : '' }}" id="sidebar">
    <div class="sidebar-inner slimscroll">
        <div id="sidebar-menu" class="sidebar-menu">
            <div class="sidebar-search-wrap">
                <i class="fas fa-search sidebar-search-icon"></i>
                <input type="text" id="sidebar-module-search" class="sidebar-search-input"
                    placeholder="Search..." autocomplete="off">
            </div>
            <ul class="sidebar-nav-list">

                {{-- Dashboard: always available for every logged-in role (no module permission) --}}
                <li>
                    @if($isStaff)
                        <a href="{{route('auth.staff-dashboard')}}"><img
                                src="{{ image_path('admin/assets/img/icons/dashboard.svg') }}" alt="img"><span>
                                Dashboard</span> </a>
                    @else
                        <a href="{{route('auth.dashboard')}}"><img
                                src="{{ image_path('admin/assets/img/icons/dashboard.svg') }}" alt="img"><span>
                                Dashboard</span> </a>
                    @endif
                </li>

                {{-- ERP CATEGORY --}}
                @if($showErpSection)
                    <li class="submenu sidebar-category sidebar-category-erp">
                        <a href="javascript:void(0);">
                            <i class="fas fa-industry"></i>
                            <span>ERP</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            {{-- Products --}}
                            @if(tenant_has_module('Products') && (app('hasPermission')(1, 'view') || app('hasPermission')(1, 'add')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('product.list')}}"><img
                                            src="{{ image_path('admin/assets/img/icons/product.svg') }}" alt="img"><span>
                                            Product</span></a>
                                </li>
                            @endif

                            {{-- Category Setup --}}
                            @if(tenant_has_module('Categories & Brands') && app('hasPermission')(8, 'view'))
                                @php
                                    $canAllCategories = tenant_has_sub_module(['All Categories', 'all-categories'], 'Categories & Brands');
                                    $canNewCategory = tenant_has_sub_module(['New Category', 'new-category'], 'Categories & Brands');
                                    $canAllBrands = tenant_has_sub_module(['All Brands', 'all-brands'], 'Categories & Brands');
                                    $canNewBrand = tenant_has_sub_module(['New Brand', 'new-brand'], 'Categories & Brands');
                                    $canQuantityType = tenant_has_sub_module(['Quantity Type', 'quantity-type'], 'Categories & Brands');
                                @endphp
                                @if($canAllCategories || $canNewCategory || $canAllBrands || $canNewBrand || $canQuantityType)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fas fa-tags"></i>
                                            <span>Category</span>
                                            <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if($canAllCategories)
                                                <li><a href="{{route('category.list')}}">All Categories</a></li>
                                            @endif
                                            @if($canNewCategory)
                                                <li><a href="{{route('category.add')}}">New Category</a></li>
                                            @endif
                                            @if($canAllBrands)
                                                <li><a href="{{route('brand.list')}}">All Brands</a></li>
                                            @endif
                                            @if($canNewBrand)
                                                <li><a href="{{route('brand.add')}}">New Brand</a></li>
                                            @endif
                                            @if($canQuantityType)
                                                <li><a href="{{route('quantity_type.quantity')}}">Quantity Type</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Orders --}}
                            @if(tenant_has_module('Orders') && (app('hasPermission')(2, 'view') || app('hasPermission')(2, 'add')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('sales.list')}}"><img
                                            src="{{ image_path('admin/assets/img/icons/sales1.svg') }}"
                                            alt="img"><span>Orders</span> <span class="menu-arrow"></span></a>
                                </li>
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{ route('kot.board') }}">
                                        <i class="fas fa-utensils" style="width:20px;text-align:center;"></i>
                                        <span>Kitchen KOT</span>
                                    </a>
                                </li>
                            @endif

                            {{-- Products Delivery --}}
                            @if((tenant_has_module('Products Delivery') || (tenant_has_module('Orders') && tenant_has_sub_module(['Products Delivery', 'products-delivery'], 'Orders'))) && (app('hasPermission')(2, 'view') || app('hasPermission')(2, 'add')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('sales.products-delivery')}}">
                                    <i class="fas fa-truck" style="color:#4748b; width: 20px; text-align: center; font-size: 16px;"></i>    
                                    <span>Products Delivery</span> <span class="menu-arrow"></span></a>
                                </li>
                            @endif

                            {{-- Purchases --}}
                            @if(tenant_has_module('Purchases') && (app('hasPermission')(3, 'view') || app('hasPermission')(3, 'add')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('purchase.lists')}}"><img
                                            src="{{ image_path('admin/assets/img/icons/purchase1.svg') }}"
                                            alt="img"><span>Purchases</span> <span class="menu-arrow"></span></a>
                                </li>
                            @endif

                            {{-- Manage Inventory --}}
                            @if(tenant_has_module(['Inventory', 'Manage Inventory']) && app('hasPermission')(17, 'view'))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{ route('inventory.list') }}">
                                        <i class="fa fa-book"></i>
                                        <span>Manage Inventory</span>
                                    </a>
                                </li>
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{ route('inventory.stock_ledger') }}">
                                        <i class="fa fa-exchange-alt" style="width:20px;text-align:center;"></i>
                                        <span>Stock Ledger</span>
                                    </a>
                                </li>
                            @endif

                            {{-- Tables --}}
                            @if(tenant_has_module('Tables') && (app('hasPermission')(9, 'view') || app('hasPermission')(9, 'add') || app('hasPermission')(2, 'view')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('customer.list')}}"><img src="{{ image_path('admin/assets/img/icons/tab.svg') }}"
                                            alt="img"><span> Tables</span> <span class="menu-arrow"></span></a>
                                </li>
                            @endif

                            {{-- Vendors --}}
                            @if(tenant_has_module('Vendors') && (app('hasPermission')(10, 'view') || app('hasPermission')(10, 'add')))
                                <li class="sidebar-module sidebar-module-link">
                                    <a href="{{route('vendor.list')}}"><img
                                            src="{{ image_path('admin/assets/img/icons/users1.svg') }}" alt="img"><span>
                                            Vendors</span> <span class="menu-arrow"></span></a>
                                </li>
                            @endif

                            {{-- Staff (shown in ERP after Vendors when only Staff is in HR) --}}
                            @if ($showStaffInErp && $canStaffItem)
                                <li class="submenu sidebar-module">
                                    <a href="javascript:void(0);">
                                        <img src="{{ image_path('admin/assets/img/icons/users1.svg') }}" alt="img">
                                        <span>Staff</span> <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        @if ($canAllStaff)
                                             <li><a href="{{ route('staff.list') }}">All Staff</a></li>
                                        @endif
                                        @if ($canNewStaff)
                                            <li><a href="{{ route('staff.add') }}">New Staff</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                {{-- ACCOUNTING CATEGORY --}}
                @if($showAccountingSection)
                    <li class="submenu sidebar-category sidebar-category-accounting">
                        <a href="javascript:void(0);">
                            <i class="fas fa-calculator"></i>
                            <span>Accounting</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            {{-- Manage Accounting --}}
                            @if(tenant_has_module(['Accounting', 'Manage Accounting']) && app('hasPermission')(16, 'view'))
                                @php
                                    $canAccountLedger = tenant_has_sub_module(['Account Ledger', 'account-ledger'], 'Accounting');
                                    $canIncomeStatement = tenant_has_sub_module(['Income Statement', 'income-statement'], 'Accounting');
                                    $canBalanceSheet = tenant_has_sub_module(['Balance Sheet', 'balance-sheet'], 'Accounting');
                                    $canBanks = tenant_has_sub_module(['Banks', 'banks'], 'Accounting');
                                @endphp
                                @if($canAccountLedger || $canIncomeStatement || $canBalanceSheet || $canBanks)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <img src="{{ image_path('admin/assets/img/icons/purchase1.svg') }}" alt="img">
                                            <span>Manage Accounting</span>
                                            <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if($canAccountLedger && app('hasPermission')(16, 'view'))
                                                <li><a href="{{ route('account_ledger.add') }}">Account Ledger</a></li>
                                            @endif
                                            @if($canIncomeStatement && app('hasPermission')(16, 'view'))
                                                <li><a href="{{ route('income-statement.index') }}">Income Statement</a></li>
                                            @endif
                                            @if($canBalanceSheet && app('hasPermission')(16, 'view'))
                                                <li class="d-none"><a href="{{ route('accounting.balance-sheet') }}">Balance Sheet</a></li>
                                            @endif
                                            @if($canBanks && app('hasPermission')(16, 'view'))
                                                <li><a href="{{ route('banks.index') }}">Banks</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Expenses --}}
                            @if(tenant_has_module('Expenses') && (app('hasPermission')(5, 'view') || app('hasPermission')(5, 'add')))
                                @php
                                    $canAllExpenses = tenant_has_sub_module(['All Expenses', 'all-expenses'], 'Expenses');
                                    $canNewExpense = tenant_has_sub_module(['New Expense', 'new-expense'], 'Expenses');
                                    $canAllExpenseType = tenant_has_sub_module(['All Expense Type', 'all-expense-type', 'expense-types'], 'Expenses');
                                @endphp
                                @if($canAllExpenses || $canNewExpense || $canAllExpenseType)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);"><img
                                                src="{{ image_path('admin/assets/img/icons/expense1.svg') }}" alt="img"><span>
                                                Expenses</span> <span class="menu-arrow"></span></a>
                                        <ul>
                                            @if($canAllExpenses && app('hasPermission')(5, 'view'))
                                                <li><a href="{{route('expense.list')}}">All Expenses</a></li>
                                            @endif
                                            @if($canNewExpense && app('hasPermission')(5, 'add'))
                                                <li><a href="{{route('expense.add')}}">New Expense</a></li>
                                            @endif
                                            @if($canAllExpenseType && app('hasPermission')(5, 'view'))
                                                <li><a href="{{route('expensetype.list')}}">All Expense Type</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Cash & Bank --}}
                            @if(tenant_has_module('Cash & Bank') && app('hasPermission')(27, 'view'))
                                @php
                                    $canBankBook = tenant_has_sub_module(['Bank Book', 'bank-book'], 'Cash & Bank');
                                    $canCashBook = tenant_has_sub_module(['Cash Book', 'cash-book'], 'Cash & Bank');
                                @endphp
                                @if($canBankBook || $canCashBook)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fas fa-book"></i>
                                            <span>Cash & Bank</span> <span class="menu-arrow"></span></a>
                                        <ul>
                                            @if($canBankBook && app('hasPermission')(27, 'view'))
                                                <li><a href="{{ route('transaction.bankbook') }}">Bank Book</a></li>
                                            @endif
                                            @if($canCashBook && app('hasPermission')(27, 'view'))
                                                <li><a href="{{ route('transaction.cashbook') }}">Cash Book</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Credit / Debit Notes --}}
                            @if(tenant_has_module('Credit/Debit Notes') && app('hasPermission')(30, 'view'))
                                <li class="submenu sidebar-module">
                                    <a href="javascript:void(0);">
                                        <i class="fas fa-file-invoice-dollar"></i>
                                        <span>Credit/Debit Notes</span> <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        @if(app('hasPermission')(30, 'view'))
                                            <li><a href="{{ route('credit-notes-items.index') }}">Credit Notes</a></li>
                                        @endif
                                        @if(app('hasPermission')(30, 'view'))
                                            <li><a href="{{ route('debit-notes-items.index') }}">Debit Notes</a></li>
                                        @endif
                                        @if(app('hasPermission')(30, 'view'))
                                            <li><a href="{{ route('credit-notes.index') }}">Credit/Debit Notes Type</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            {{-- GST Reports --}}
                            @if(tenant_has_module('GST Reports') && app('hasPermission')(20, 'view'))
                                <li class="submenu sidebar-module">
                                    <a href="javascript:void(0);">
                                        <i class="fas fa-chart-line"></i>
                                        <span> GST Reports</span> <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        @if(app('hasPermission')(20, 'view'))
                                            <li><a href="{{ route('gst.reports.purchase') }}">GST Purchase Report</a></li>
                                        @endif
                                        @if(app('hasPermission')(20, 'view'))
                                            <li><a href="{{ route('gst.reports.sales') }}">GST Sales Report</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            {{-- Reports --}}
                            @if(tenant_has_module('Reports'))
                                @php
                                    $canSalesReport = tenant_has_sub_module(['Sales Report', 'sales-report'], 'Reports');
                                    $canSalesPoolReport = tenant_has_sub_module(['Sales Pool Report', 'sales-pool-report'], 'Reports');
                                    $canTdsReport = tenant_has_sub_module(['TDS Report', 'tds-report'], 'Reports');
                                    $canPurchaseReport = tenant_has_sub_module(['Purchase Report', 'purchase-report'], 'Reports');
                                    $canExpenseReport = tenant_has_sub_module(['Expenses Report', 'expense-report', 'Expense Report'], 'Reports');
                                    $canProfitLoss = tenant_has_sub_module(['Profit & Loss Statement', 'profit-loss-statement', 'Profit Loss Report'], 'Reports');
                                    $canOrdersReport = tenant_has_sub_module(['Orders Report', 'orders-report'], 'Reports');

                                    // If no specific sub-module filter matched (or tenancy disabled), default to true so nothing is lost
                                    $hasSpecificReportSub = $canSalesReport || $canSalesPoolReport || $canTdsReport || $canPurchaseReport || $canExpenseReport || $canProfitLoss || $canOrdersReport;
                                    if (!$hasSpecificReportSub) {
                                        $canSalesReport = true;
                                        $canSalesPoolReport = true;
                                        $canTdsReport = true;
                                        $canPurchaseReport = true;
                                        $canExpenseReport = true;
                                        $canProfitLoss = true;
                                        $canOrdersReport = true;
                                    }
                                @endphp
                                <li class="submenu sidebar-module">
                                    <a href="javascript:void(0);">
                                        <img src="{{ image_path('admin/assets/img/icons/time.svg') }}" alt="img">
                                        <span> Reports</span> <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        @if($canSalesReport)
                                            <li><a href="{{ route('sales.report') }}" class="{{ request()->routeIs('sales.report') ? 'active' : '' }}">Sales Report</a></li>
                                        @endif
                                        @if($canSalesPoolReport)
                                            <li><a href="{{ Route::has('sales.pool_report') ? route('sales.pool_report') : route('sales.report') }}" class="{{ request()->routeIs('sales.pool_report') ? 'active' : '' }}">Sales Pool Report</a></li>
                                        @endif
                                        @if($canTdsReport)
                                            <li><a href="{{ Route::has('tds.report') ? route('tds.report') : url('/tds') }}" class="{{ request()->is('tds*') ? 'active' : '' }}">TDS Report</a></li>
                                        @endif
                                        @if($canPurchaseReport)
                                            <li><a href="{{ route('purchase.report') }}" class="{{ request()->routeIs('purchase.report') ? 'active' : '' }}">Purchase Report</a></li>
                                        @endif
                                        @if($canExpenseReport)
                                            <li><a href="{{ route('expense.report') }}" class="{{ request()->routeIs('expense.report') ? 'active' : '' }}">Expenses Report</a></li>
                                        @endif
                                        @if($canProfitLoss)
                                            <li><a href="{{ Route::has('profit-loss-statement.index') ? route('profit-loss-statement.index') : (Route::has('income-statement.index') ? route('income-statement.index') : url('/income-statement')) }}" class="{{ request()->routeIs('profit-loss-statement.index', 'income-statement.index') ? 'active' : '' }}">Profit &amp; Loss Statement</a></li>
                                        @endif
                                        @if($canOrdersReport)
                                            <li><a href="{{ route('sales.report') }}">Orders Report</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                {{-- HR CATEGORY --}}
                @if($showHrSection)
                    <li class="submenu sidebar-category sidebar-category-hr">
                        <a href="javascript:void(0);">
                            <i class="fas fa-id-badge"></i>
                            <span>HR</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            {{-- Staff (only in HR if not moved to ERP) --}}
                            @if(!$showStaffInErp && $canStaffItem)
                                @if($canAllStaff || $canNewStaff)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <img src="{{ image_path('admin/assets/img/icons/users1.svg') }}" alt="img">
                                            <span> Staff</span> <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if($canAllStaff)
                                                <li><a href="{{route('staff.list')}}">All Staff</a></li>
                                            @endif
                                            @if($canNewStaff)
                                                <li><a href="{{route('staff.add')}}">New Staff</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Attendance --}}
                            @if(tenant_has_module('Attendance') && (app('hasPermission')(26, 'view') || app('hasPermission')(26, 'add')))
                                @php
                                    $canManageAttendance = tenant_has_sub_module(['Manage Attendance', 'manage-attendance', 'mark-attendance'], 'Attendance');
                                    $canAttendanceSummary = tenant_has_sub_module(['Attendance', 'attendance-summary', 'attendance-list'], 'Attendance');
                                @endphp
                                @if($canManageAttendance || $canAttendanceSummary)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fa fa-clock"></i>
                                            <span> Attendance</span> <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if($canManageAttendance && (app('hasPermission')(26, 'add') || app('hasPermission')(26, 'view')))
                                                <li><a href="{{ route('attendence.calendar') }}">Manage Attendance</a></li>
                                            @endif
                                            @if($canAttendanceSummary && (app('hasPermission')(26, 'add') || app('hasPermission')(26, 'view')))
                                                <li><a href="{{ route('attendence.summary') }}">Attendance</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Leaves --}}
                            @if(tenant_has_module('Leaves') && (app('hasPermission')(28, 'view') || app('hasPermission')(28, 'add')))
                                @php
                                    $canAllLeaves = tenant_has_sub_module(['All Leaves', 'all-leaves'], 'Leaves');
                                    $canLeaveRequest = tenant_has_sub_module(['Leave Request', 'leave-request'], 'Leaves');
                                    $canAddLeave = tenant_has_sub_module(['Add Leave', 'add-leave'], 'Leaves');
                                @endphp
                                @if($canAllLeaves || $canLeaveRequest || $canAddLeave)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fa fa-calendar-alt"></i>
                                            <span> Leaves</span> <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if(in_array(auth()->user()->role, ['admin', 'sub-admin', 'hr']))
                                                @if($canAllLeaves && app('hasPermission')(28, 'view'))
                                                    <li><a href="{{ route('leave.view') }}">All Leaves</a></li>
                                                @endif
                                            @endif
                                            @if($canLeaveRequest && app('hasPermission')(28, 'view'))
                                                <li><a href="{{ route('leave.request') }}">Leave Request</a></li>
                                            @endif
                                            @if($canAddLeave && app('hasPermission')(28, 'add'))
                                                <li><a href="{{ route('leave.add') }}">Add Leave </a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Payroll --}}
                            @if(tenant_has_module('Payroll') && (app('hasPermission')(29, 'view') || app('hasPermission')(29, 'add')))
                                @php
                                    $canViewPayroll = tenant_has_sub_module(['View Payroll', 'view-payroll', 'payroll-list'], 'Payroll');
                                    $canManagePayroll = tenant_has_sub_module(['Manage Payroll', 'manage-payroll'], 'Payroll');
                                    $canAddPayroll = tenant_has_sub_module(['Add Payroll', 'add-payroll'], 'Payroll');
                                    $canGroupSalary = tenant_has_sub_module(['Group Salary', 'group-salary'], 'Payroll');
                                @endphp
                                @if($canViewPayroll || $canManagePayroll || $canAddPayroll || $canGroupSalary)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fa fa-money-check-alt"></i>
                                            <span> Payroll</span> <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if(in_array(auth()->user()->role, ['staff']) && $canViewPayroll)
                                                <li><a href="{{ route('payroll.list') }}">View Payroll</a></li>
                                            @endif
                                            @if(in_array(auth()->user()->role, ['hr', 'admin']))
                                                @if($canManagePayroll && app('hasPermission')(29, 'view'))
                                                    <li><a href="{{ route('payroll.list') }}">Manage Payroll</a></li>
                                                @endif
                                                @if($canAddPayroll && app('hasPermission')(29, 'add'))
                                                    <li><a href="{{ route('payroll.create') }}">Add Payroll</a></li>
                                                @endif
                                                @if($canGroupSalary && (app('hasPermission')(29, 'view') || app('hasPermission')(29, 'add')))
                                                    <li><a href="{{ route('payroll.salary-details') }}">Group Salary</a></li>
                                                @endif
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif

                            {{-- Advance Pay --}}
                            @if(tenant_has_module('Advance Pay') && auth()->user()->role === 'admin')
                                @php
                                    $canAllAdvancePay = tenant_has_sub_module(['All Advance Pay', 'all-advance-pay'], 'Advance Pay');
                                    $canNewAdvancePay = tenant_has_sub_module(['New Advance Pay', 'new-advance-pay'], 'Advance Pay');
                                @endphp
                                @if($canAllAdvancePay || $canNewAdvancePay)
                                    <li class="submenu sidebar-module">
                                        <a href="javascript:void(0);">
                                            <i class="fa fa-money-bill-wave"></i>
                                            <span>Advance Pay</span>
                                            <span class="menu-arrow"></span>
                                        </a>
                                        <ul>
                                            @if($canAllAdvancePay && app('hasPermission')(23, 'view'))
                                                <li><a href="{{ route('advance_pay.index') }}">All Advance Pay</a></li>
                                            @endif
                                            @if($canNewAdvancePay && app('hasPermission')(23, 'add'))
                                                <li><a href="{{ route('advance_pay.create') }}">New Advance Pay</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                @endif
                            @endif
                        </ul>
                    </li>
                @endif

                {{-- SETTINGS CATEGORY --}}
                @if($showSettingsSection)
                    @php
                        $canPlans = in_array(auth()->user()->role ?? '', ['admin', 'sub-admin']) && tenant_has_sub_module(['Plans', 'plans'], ['Settings', 'General Settings']);
                        $canMyPlan = in_array(auth()->user()->role ?? '', ['admin', 'sub-admin']) && (tenant_has_sub_module(['My Plan Details', 'my-plan-details', 'Plan Details'], ['Settings', 'General Settings']) || !tenant());
                        $canMyBranch = ($showBranchInSettings || tenant_has_sub_module(['My Branch', 'my-branch', 'subbranch', 'sub-branch'], ['Settings', 'General Settings'])) && in_array(auth()->user()->role ?? '', ['admin', 'sub-admin']);
                        $canChangePassword = tenant_has_sub_module(['Change Password', 'change-password'], ['Settings', 'General Settings']);
                        $canShopSettings = (tenant_has_module(['General Settings', 'Settings']) && app('hasPermission')(14, 'view')) && tenant_has_sub_module(['Shop Settings', 'shop-settings', 'Settings'], ['Settings', 'General Settings']);
                        $canFieldCustomization = in_array(auth()->user()->role ?? '', ['admin', 'sub-admin']) && tenant_has_sub_module(['Field Customization', 'field-customization'], ['Settings', 'General Settings']);
                        $canSmtpSettings = tenant_has_sub_module(['Smtp Settings', 'smtp-settings'], ['Settings', 'General Settings']) && (!$settings || $settings->send_mail);
                        $canWhatsAppConfig = tenant_has_sub_module(['WhatsApp Configuration', 'whatsapp-configuration'], ['Settings', 'General Settings']) && (!$settings || $settings->customer_whatsapp_message || $settings->admin_whatsapp_message);
                        $canCustomizeInvoice = tenant_has_sub_module(['Customize Invoice', 'customize-invoice'], ['Settings', 'General Settings'])
                            || (tenant_has_module(['General Settings', 'Settings']) && app('hasPermission')(14, 'view'))
                            || in_array(auth()->user()->role ?? '', ['admin', 'sub-admin']);
                        $canTaxRates = (tenant_has_module(['Tax Rates', 'Tax']) && app('hasPermission')(15, 'view')) || tenant_has_sub_module(['Tax Rates', 'tax-rates'], ['Settings', 'General Settings']);
                        $canDepartments = can_access_module(['Departments', 'Department'], ['Departments', 'departments'], ['Settings', 'HR', 'General Settings'], 14, 'view');
                        $canDesignations = can_access_module(['Designations', 'Designation'], ['Designations', 'designations'], ['Settings', 'HR', 'General Settings'], 14, 'view');
                        $canLeaveTypes = tenant_has_sub_module(['Leave Types', 'leave-types'], ['Settings', 'General Settings']);
                        $canManageHolidays = tenant_has_sub_module(['Manage Holidays', 'manage-holidays', 'Holidays', 'holidays'], ['Settings', 'General Settings']);
                        $canHolidayCalendar = tenant_has_sub_module(['Holiday Calendar', 'holiday-calendar', 'Holidays', 'holidays'], ['Settings', 'General Settings']);
                        $canTableTruncate = tenant_has_sub_module(['Table Truncate', 'table-truncate'], ['Settings', 'General Settings']);
                    @endphp
                    @if($canPlans || $canMyPlan || $canMyBranch || $canChangePassword || $canShopSettings || $canFieldCustomization || $canSmtpSettings || $canWhatsAppConfig || $canCustomizeInvoice || $canTaxRates || $canDepartments || $canDesignations || $canLeaveTypes || $canManageHolidays || $canHolidayCalendar || $canTableTruncate)
                    <li class="submenu sidebar-category sidebar-category-settings">
                        <a href="javascript:void(0);">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            @if($canPlans)
                                <li><a href="{{ route('plans.planlist') }}" class="{{ request()->routeIs('plans.planlist') ? 'active' : '' }}">Plans</a></li>
                            @endif
                            @if($canMyPlan)
                                <li><a href="{{ route('plans.myplan') }}" class="{{ request()->routeIs('plans.myplan') ? 'active' : '' }}">My Plan Details</a></li>
                            @endif
                            @if($canMyBranch)
                                <li><a href="{{ route('subbranch.list') }}" class="{{ request()->routeIs('subbranch.*') ? 'active' : '' }}">My Branch</a></li>
                            @endif
                            @if($canChangePassword)
                                <li><a href="{{ route('auth.change-password') }}" class="{{ request()->routeIs('auth.change-password') ? 'active' : '' }}">Change Password</a></li>
                            @endif
                            @if($canShopSettings)
                                <li><a href="{{ route('setting.generalsettings') }}" class="{{ request()->routeIs('setting.generalsettings') ? 'active' : '' }}">Shop Settings</a></li>
                            @endif
                            @if($canFieldCustomization && Route::has('setting.field-customization'))
                                <li><a href="{{ route('setting.field-customization') }}" class="{{ request()->routeIs('setting.field-customization*') ? 'active' : '' }}">Field Customization</a></li>
                            @endif
                            @if($canSmtpSettings)
                                <li><a href="{{ route('setting.smtpsettings') }}" class="{{ request()->routeIs('setting.smtpsettings') ? 'active' : '' }}">Smtp Settings</a></li>
                            @endif
                            @if($canWhatsAppConfig)
                                <li><a href="{{ route('setting.facebookappconfiguration') }}" class="{{ request()->routeIs('setting.facebookappconfiguration') ? 'active' : '' }}">WhatsApp Configuration</a></li>
                            @endif
                            @if($canCustomizeInvoice && Route::has('setting.customize-invoice'))
                                <li><a href="{{ route('setting.customize-invoice') }}" class="{{ request()->routeIs('setting.customize-invoice') ? 'active' : '' }}">Customize Invoice</a></li>
                            @endif
                            @if($canShopSettings && Route::has('setting.digital-menu'))
                                <li><a href="{{ route('setting.digital-menu') }}" class="{{ request()->routeIs('setting.digital-menu') ? 'active' : '' }}">Digital Menu + QR</a></li>
                            @endif
                            @if($canTaxRates)
                                <li><a href="{{ route('auth.taxrates') }}" class="{{ request()->routeIs('auth.taxrates') ? 'active' : '' }}">Tax Rates</a></li>
                            @endif
                            @if($canDepartments)
                                <li><a href="{{ route('department.view') }}" class="{{ request()->routeIs('department.*') ? 'active' : '' }}">Departments</a></li>
                            @endif
                            @if($canDesignations)
                                <li><a href="{{ route('designation.view') }}" class="{{ request()->routeIs('designation.*') ? 'active' : '' }}">Designations</a></li>
                            @endif
                            @if($canLeaveTypes)
                                <li><a href="{{ route('leave-type.view') }}" class="{{ request()->routeIs('leave-type.*') ? 'active' : '' }}">Leave Types</a></li>
                            @endif
                            @if($canManageHolidays)
                                <li><a href="{{ route('holidays.index') }}" class="{{ request()->routeIs('holidays.index') ? 'active' : '' }}">Manage Holidays</a></li>
                            @endif
                            @if($canHolidayCalendar)
                                <li><a href="{{ route('holidays.calendar') }}" class="{{ request()->routeIs('holidays.calendar') ? 'active' : '' }}">Holiday Calendar</a></li>
                            @endif
                            @if($canTableTruncate && Route::has('table-truncate.index'))
                                <li><a href="{{ route('table-truncate.index') }}">Table Truncate</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif
                @endif
                <li class="sidebar-category sidebar-legal-item {{ request()->routeIs('legal.terms') ? 'active' : '' }}" style="background: #f3f6f9; border-radius: 10px; margin-bottom: 6px;">
                    <a href="{{ route('legal.terms') }}" class="{{ request()->routeIs('legal.terms') ? 'active' : '' }}" style="display: flex; align-items: center; gap: 10px; padding: 10px 14px; color: #1b2850; font-weight: 600; text-decoration: none;">
                        <i class="fas fa-file-contract"></i>
                        <span>Terms &amp; Conditions</span>
                    </a>
                </li>
                <li class="sidebar-category sidebar-legal-item {{ request()->routeIs('legal.privacy') ? 'active' : '' }}" style="background: #f3f6f9; border-radius: 10px; margin-bottom: 6px;">
                    <a href="{{ route('legal.privacy') }}" class="{{ request()->routeIs('legal.privacy') ? 'active' : '' }}" style="display: flex; align-items: center; gap: 10px; padding: 10px 14px; color: #1b2850; font-weight: 600; text-decoration: none;">
                        <i class="fas fa-user-shield"></i>
                        <span>Privacy Policy</span>
                    </a>
                </li>
                <li class="sidebar-category sidebar-legal-item {{ request()->routeIs('legal.refund') ? 'active' : '' }}" style="background: #f3f6f9; border-radius: 10px; margin-bottom: 6px;">
                    <a href="{{ route('legal.refund') }}" class="{{ request()->routeIs('legal.refund') ? 'active' : '' }}" style="display: flex; align-items: center; gap: 10px; padding: 10px 14px; color: #1b2850; font-weight: 600; text-decoration: none;">
                        <i class="fas fa-ban"></i>
                        <span>Refund &amp; Cancellation Policy</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    @if ($showSidebarQuickFooter)
        <div class="sidebar-quick-footer">
            @if ($canQuickTakeaway)
                <a href="{{ route('sales.add') }}" class="sidebar-quick-btn" title="New Takeaway / Delivery order">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Takeaway / Delivery</span>
                </a>
            @endif
            @if ($canQuickDineIn)
                <a href="{{ route('tables.create') }}" class="sidebar-quick-btn sidebar-quick-dinein" title="New Dine In order">
                    <i class="fas fa-utensils"></i>
                    <span>Dine In</span>
                </a>
            @endif
        </div>
    @endif

    @php
        $sidebarHelpline = helpline_settings();
        $sidebarHelplineActive = (bool) ($sidebarHelpline['is_active'] ?? true);
    @endphp
    @if ($sidebarHelplineActive)
    <div class="sidebar-helpline-footer">
        <div class="sidebar-helpline-box" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#helplineSupportModal" title="Customer Helpline &amp; Support">
            <div class="sidebar-helpline-top">
                <div class="sidebar-helpline-title">
                    <i class="fas fa-headset"></i>
                    <span>Helpline</span>
                </div>
                <span class="sidebar-helpline-status helpline-status-badge-text">Online</span>
            </div>
            @php
                $monFriCompact = str_replace(' – ', '–', $sidebarHelpline['schedule']['mon_fri']['short_time'] ?? '10 AM–6 PM');
                $satCompact = str_replace(' – ', '–', $sidebarHelpline['schedule']['saturday']['short_time'] ?? '10 AM–1 PM');
            @endphp
            <div class="sidebar-helpline-details">
                <div class="sidebar-helpline-times">
                    <span class="sidebar-helpline-time-item">
                        <span>{{ $sidebarHelpline['schedule']['mon_fri']['short_label'] ?? 'Mon–Fri' }}:</span>
                        <strong>{{ $monFriCompact }}</strong>
                    </span>
                    <span class="sidebar-helpline-sep">|</span>
                    <span class="sidebar-helpline-time-item">
                        <span>{{ $sidebarHelpline['schedule']['saturday']['short_label'] ?? 'Sat' }}:</span>
                        <strong>{{ $satCompact }}</strong>
                    </span>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
<script>
    (function () {
        var helplineBox = document.querySelector('.sidebar-helpline-box');
        if (helplineBox) {
            helplineBox.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    helplineBox.click();
                }
            });
        }
    })();
</script>