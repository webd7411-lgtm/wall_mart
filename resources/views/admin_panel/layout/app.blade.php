{{-- @include('admin_panel.layout.header') --}}

{{-- @yield('content')
@include('admin_panel.layout.footer') --}}



<!DOCTYPE html>
<html class="no-js" lang="zxx">

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#090e1a">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <style>
        /* =========================================================
           ERP Mega Menu & Navbar Responsive Styling
           ========================================================= */
        .rt_nav_header.horizontal-layout .nav-bottom {
            position: relative;
        }

        /* Base Submenu Styling */
        .nav-item .submenu,
        .mega-menu .submenu {
            background: #ffffff;
            padding: 12px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1), 0 2px 6px rgba(0, 0, 0, 0.04);
            border: 1px solid #eef2f6;
            z-index: 1050;
        }

        .mega-menu .category-heading {
            font-size: 13px;
            font-weight: 700;
            color: #2563eb;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1.5px solid #f1f5f9;
            text-transform: capitalize;
            letter-spacing: 0.2px;
        }

        .nav-item .submenu-item li,
        .mega-menu .submenu-item li {
            margin-bottom: 3px;
            list-style: none;
        }

        .nav-item .submenu-item li a,
        .mega-menu .submenu-item li a {
            display: flex;
            align-items: center;
            font-size: 14px;
            font-weight: 500;
            color: #475569;
            padding: 5px 8px;
            border-radius: 6px;
            transition: all 0.18s ease;
            text-decoration: none;
            white-space: nowrap;
        }

        .nav-item .submenu-item li a i,
        .mega-menu .submenu-item li a i {
            font-size: 13px;
            margin-right: 8px;
            color: #3b82f6;
            min-width: 18px;
            text-align: center;
            transition: color 0.18s ease;
        }

        .nav-item .submenu-item li a:hover,
        .mega-menu .submenu-item li a:hover {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
            padding-left: 10px;
        }

        .nav-item .submenu-item li a:hover i,
        .mega-menu .submenu-item li a:hover i {
            color: #1d4ed8;
        }

        /* Desktop Mega Menu Positioning */
        @media (min-width: 768px) {
            .rt_nav_header.horizontal-layout .nav-bottom .page-navigation > .nav-item.mega-menu {
                position: static !important;
            }

            .mega-menu .submenu {
                position: absolute !important;
                top: 100% !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                width: max-content !important;
                max-width: 98vw !important;
                right: auto !important;
                padding: 16px 20px !important;
                border-radius: 10px !important;
                box-shadow: 0 14px 35px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.04) !important;
                border: 1px solid #eef2f6 !important;
            }

            .mega-menu .col-group-wrapper {
                display: flex !important;
                flex-wrap: nowrap !important;
                gap: 0 !important;
                margin: 0 !important;
                align-items: stretch !important;
            }

            .mega-menu .col-group {
                width: 215px !important;
                flex: 0 0 215px !important;
                min-width: 215px !important;
                max-width: 215px !important;
                padding: 0 16px !important;
                border-right: 1px solid #f1f5f9 !important;
                margin: 0 !important;
            }

            .mega-menu .col-group:last-child {
                border-right: none !important;
            }

            /* Regular Submenu Right Alignment for last items to prevent screen overflow */
            .rt_nav_header.horizontal-layout .nav-bottom .page-navigation > .nav-item:nth-last-child(-n+3):not(.mega-menu) .submenu {
                left: auto !important;
                right: 0 !important;
            }
        }

        /* Mobile / Tablet Responsive Navigation */
        @media (max-width: 767.98px) {
            .rt_nav_header.horizontal-layout .nav-bottom.header-toggled {
                display: block;
                max-height: calc(100vh - 70px);
                overflow-y: auto;
                padding: 10px 15px;
                background: #ffffff;
                border-bottom: 2px solid #e2e8f0;
                box-shadow: 0 10px 20px rgba(0,0,0,0.08);
            }

            .mega-menu {
                position: relative !important;
            }

            .mega-menu .submenu {
                position: relative !important;
                top: 0 !important;
                left: 0 !important;
                transform: none !important;
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border: none !important;
                padding: 6px 12px !important;
                background: #f8fafc !important;
                border-radius: 6px !important;
            }

            .mega-menu .col-group-wrapper {
                display: flex !important;
                flex-direction: column !important;
                gap: 10px !important;
                margin: 0 !important;
            }

            .mega-menu .col-group {
                width: 100% !important;
                max-width: 100% !important;
                border-right: none !important;
                border-bottom: 1px solid #e2e8f0 !important;
                padding: 0 0 8px 0 !important;
                margin: 0 !important;
            }

            .mega-menu .col-group:last-child {
                border-bottom: none !important;
            }

            .rt_nav_header.horizontal-layout .nav-bottom .page-navigation > .nav-item {
                display: block;
                width: 100%;
                border-bottom: 1px solid #f1f5f9;
            }

            .rt_nav_header.horizontal-layout .nav-bottom .page-navigation > .nav-item > .nav-link {
                padding: 12px 6px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .rt_nav_header.horizontal-layout .nav-bottom .page-navigation > .nav-item .submenu {
                position: relative;
                top: 0;
                box-shadow: none;
                background: #f8fafc;
                border-radius: 6px;
                padding: 8px 12px;
            }
        }

        /* =========================================================
           Executive Restaurant POS Horizontal Navigation Bar
           ========================================================= */
        .rt_nav_header.horizontal-layout .nav-bottom {
            background: #ffffff !important;
            border-bottom: 1px solid #e2e8f0 !important;
            box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.05) !important;
        }
        .restaurant-page-nav {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 6px 0 !important;
            margin: 0 auto !important;
            gap: 4px !important;
            position: relative !important;
        }
        .restaurant-page-nav > .nav-item {
            display: inline-block !important;
            flex-shrink: 0 !important;
            margin: 0 !important;
            border: none !important;
            position: relative !important;
        }
        .restaurant-page-nav > .nav-item > .nav-link {
            display: inline-flex !important;
            align-items: center !important;
            padding: 7px 10px !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: #475569 !important;
            border-radius: 8px !important;
            line-height: 1.2 !important;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1) !important;
            text-decoration: none !important;
            background: transparent !important;
            gap: 5px !important;
            white-space: nowrap !important;
        }
        .restaurant-page-nav > .nav-item > .nav-link .menu_icon {
            font-size: 13.5px !important;
            margin-right: 0 !important;
            transition: transform 0.15s ease !important;
        }
        .restaurant-page-nav > .nav-item > .nav-link .menu-arrow {
            font-size: 10px !important;
            margin-left: 2px !important;
            opacity: 0.65 !important;
            transition: transform 0.2s ease !important;
        }
        .restaurant-page-nav > .nav-item:hover > .nav-link .menu-arrow {
            transform: rotate(180deg) !important;
        }
        .restaurant-page-nav > .nav-item > .nav-link:hover {
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }
        .restaurant-page-nav > .nav-item > .nav-link:hover .menu_icon {
            transform: translateY(-1px);
        }
        .restaurant-page-nav > .nav-item.active > .nav-link {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
            font-weight: 700 !important;
            box-shadow: inset 0 0 0 1px rgba(37, 99, 235, 0.22) !important;
        }

        /* ── Divider between navigation groups ── */
        .restaurant-page-nav > .nav-item-divider {
            display: inline-block !important;
            width: 1px !important;
            height: 20px !important;
            background: #e2e8f0 !important;
            margin: 0 4px !important;
            flex-shrink: 0 !important;
        }

        /* ── Prominent Standout POS Counter Button ── */
        .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link {
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            border-radius: 8px !important;
            padding: 7px 13px !important;
            box-shadow: 0 3px 10px rgba(79, 70, 229, 0.3) !important;
            margin: 0 2px !important;
            letter-spacing: 0.2px !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link .menu-title,
        .restaurant-page-nav > .nav-item.nav-item-pos.active > .nav-link .menu-title,
        .restaurant-page-nav > .nav-item.nav-item-pos:hover > .nav-link .menu-title,
        .restaurant-page-nav > .nav-item.nav-item-pos.active > .nav-link:hover .menu-title {
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 13px !important;
            letter-spacing: 0.2px !important;
            display: inline-block !important;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.25) !important;
        }
        .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link .menu_icon,
        .restaurant-page-nav > .nav-item.nav-item-pos.active > .nav-link .menu_icon,
        .restaurant-page-nav > .nav-item.nav-item-pos:hover > .nav-link .menu_icon,
        .restaurant-page-nav > .nav-item.nav-item-pos.active > .nav-link:hover .menu_icon {
            color: #ffffff !important;
            font-size: 14px !important;
            margin-right: 0 !important;
            filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.25)) !important;
        }
        .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link:hover {
            background: linear-gradient(135deg, #4338ca 0%, #312e81 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 5px 14px rgba(79, 70, 229, 0.45) !important;
            transform: translateY(-1px);
        }
        .restaurant-page-nav > .nav-item.nav-item-pos.active > .nav-link {
            background: linear-gradient(135deg, #3730a3 0%, #312e81 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(55, 48, 163, 0.45), inset 0 1px 2px rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.35) !important;
        }

        /* ── Premium Dropdown Submenus ── */
        .restaurant-page-nav > .nav-item .submenu {
            position: absolute !important;
            top: 100% !important;
            margin-top: 2px !important;
            left: 0 !important;
            min-width: 220px !important;
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 14px 34px -4px rgba(15, 23, 42, 0.16), 0 4px 12px -2px rgba(15, 23, 42, 0.08) !important;
            padding: 6px !important;
            z-index: 1060 !important;
            display: none;
            opacity: 0;
            visibility: hidden;
            transform: translateY(4px);
            transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
            pointer-events: none;
        }

        /* Invisible bridge to eliminate any hover gap between parent nav-item and submenu */
        .restaurant-page-nav > .nav-item .submenu::before {
            content: '';
            position: absolute;
            top: -14px;
            left: 0;
            right: 0;
            height: 16px;
            background: transparent;
            display: block;
        }

        .restaurant-page-nav > .nav-item:hover .submenu,
        .restaurant-page-nav > .nav-item.menu-open .submenu,
        .restaurant-page-nav > .nav-item.show-submenu .submenu {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
            transform: translateY(0) !important;
            pointer-events: auto !important;
        }

        .restaurant-page-nav > .nav-item:hover > .nav-link .menu-arrow,
        .restaurant-page-nav > .nav-item.menu-open > .nav-link .menu-arrow,
        .restaurant-page-nav > .nav-item.show-submenu > .nav-link .menu-arrow {
            transform: rotate(180deg) !important;
        }
        .restaurant-page-nav > .nav-item:nth-last-child(-n+4) .submenu {
            left: auto !important;
            right: 0 !important;
        }
        .restaurant-page-nav > .nav-item .submenu-item {
            list-style: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .restaurant-page-nav > .nav-item .submenu-item li {
            margin: 2px 0 !important;
            list-style: none !important;
        }
        .restaurant-page-nav > .nav-item .submenu-item li a {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: #334155 !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            transition: all 0.15s ease !important;
        }
        .restaurant-page-nav > .nav-item .submenu-item li a:hover {
            background: #eff6ff !important;
            color: #2563eb !important;
            font-weight: 600 !important;
            padding-left: 14px !important;
        }
        .restaurant-page-nav > .nav-item .submenu-item li a i {
            font-size: 13px !important;
            width: 16px !important;
            text-align: center !important;
        }

        /* Hide mobile profile button from the horizontal desktop bar */
        .restaurant-page-nav > .nav-item.d-lg-none {
            display: none !important;
        }

        @media (max-width: 1439.98px) and (min-width: 992px) {
            .rt_nav_header.horizontal-layout .nav-bottom > .container-fluid {
                padding: 0 8px !important;
            }
            .restaurant-page-nav {
                gap: 2px !important;
            }
            .restaurant-page-nav > .nav-item > .nav-link {
                padding: 6px 7px !important;
                font-size: 11.8px !important;
                gap: 4px !important;
            }
            .restaurant-page-nav > .nav-item > .nav-link .menu_icon {
                font-size: 12px !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link {
                padding: 6px 10px !important;
                margin: 0 2px !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link .menu-title {
                font-size: 11.8px !important;
            }
            .restaurant-page-nav > .nav-item-divider {
                margin: 0 2px !important;
                height: 16px !important;
            }
        }

        @media (max-width: 1199.98px) and (min-width: 992px) {
            .restaurant-page-nav {
                gap: 1px !important;
            }
            .restaurant-page-nav > .nav-item > .nav-link {
                padding: 5px 5.5px !important;
                font-size: 11px !important;
                gap: 3px !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link {
                padding: 5px 8px !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link .menu-title {
                font-size: 11px !important;
            }
            .restaurant-page-nav > .nav-item-divider {
                display: none !important;
            }
            .header-right-actions {
                gap: 8px;
            }
            .header-company-pill {
                display: none !important;
            }
        }

        @media (max-width: 991.98px) {
            .restaurant-page-nav > .nav-item > .nav-link {
                padding: 6px 9px !important;
                font-size: 12px !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link {
                padding: 6px 11px !important;
            }
        }

        @media (max-width: 767.98px) {
            .restaurant-page-nav {
                flex-direction: column !important;
                flex-wrap: wrap !important;
                align-items: stretch !important;
                justify-content: flex-start !important;
                padding: 0 !important;
                gap: 0 !important;
            }
            .restaurant-page-nav > .nav-item {
                display: block !important;
                width: 100% !important;
                margin: 0 !important;
                border-bottom: 1px solid #f1f5f9 !important;
            }
            .restaurant-page-nav > .nav-item > .nav-link {
                display: flex !important;
                width: 100% !important;
                padding: 12px 14px !important;
                border-radius: 0 !important;
                font-size: 13.5px !important;
                justify-content: space-between !important;
            }
            .restaurant-page-nav > .nav-item.nav-item-pos > .nav-link {
                margin: 8px 12px !important;
                border-radius: 8px !important;
                width: calc(100% - 24px) !important;
                justify-content: center !important;
            }
            .restaurant-page-nav > .nav-item-divider {
                display: none !important;
            }
            .restaurant-page-nav > .nav-item .submenu {
                position: static !important;
                box-shadow: none !important;
                border: none !important;
                background: #f8fafc !important;
                padding: 4px 12px !important;
                transform: none !important;
                opacity: 1 !important;
            }
        }

        /* ── Global DataTables Sorting Fix: Eliminate double empty square boxes (tofu glyphs) ── */
        table.dataTable thead .sorting:before,
        table.dataTable thead .sorting:after,
        .dataTables_wrapper .dataTable thead .sorting:before,
        .dataTables_wrapper .dataTable thead .sorting:after {
            display: none !important;
            content: "" !important;
        }
        table.dataTable thead .sorting_asc:after,
        table.dataTable thead .sorting_desc:before,
        .dataTables_wrapper .dataTable thead .sorting_asc:after,
        .dataTables_wrapper .dataTable thead .sorting_desc:before {
            display: none !important;
            content: "" !important;
        }
        table.dataTable thead .sorting_asc:before,
        .dataTables_wrapper .dataTable thead .sorting_asc:before {
            content: "\f0de" !important;
            font-family: "Font Awesome 6 Free", "Font Awesome 5 Free", "FontAwesome", sans-serif !important;
            font-weight: 900 !important;
            font-size: 0.75rem !important;
            right: 8px !important;
            opacity: 0.85 !important;
        }
        table.dataTable thead .sorting_desc:after,
        .dataTables_wrapper .dataTable thead .sorting_desc:after {
            content: "\f0dd" !important;
            font-family: "Font Awesome 6 Free", "Font Awesome 5 Free", "FontAwesome", sans-serif !important;
            font-weight: 900 !important;
            font-size: 0.75rem !important;
            right: 8px !important;
            opacity: 0.85 !important;
        }
    </style>
    <!--=========================*
                Met Data
    *===========================-->
    <meta charset="UTF-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#090e1a">
    <meta name="description" content="Zare Bootstrap 4 Admin Template">

    <!--=========================*
              Page Title
    *===========================-->
    <title>{{ \App\Models\Setting::get('company_name', 'prowave technogies') }}</title>

    <!--=========================*
                Favicon
    *===========================-->

    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">

    {{-- Unused plugin styles removed for faster page load (owl, metis, slicknav, amcharts, morris, c3) --}}
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/font-awesome.min.css') }}"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/themify-icons.css') }}"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/ionicons.min.css') }}"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/et-line.css') }}"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/feather.css') }}"> --}}
    <link rel="stylesheet" href="{{ asset('assets/css/flag-icon.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/data-table/css/jquery.dataTables.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/data-table/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/data-table/css/responsive.bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/data-table/css/responsive.jqueryui.min.css') }}">
    {{-- Removed Duplicate External CDN Scripts (BS5/jQuery) to prevent conflicts with Template BS4 --}}
    {{-- Online Links --}}
  
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/brands.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/bootstrap-icons/css/bootstrap-icons.min.css') }}">
    {{-- Select2 CSS - Local --}}
    <link rel="stylesheet" href="{{ asset('assets/vendors/select2/css/select2.min.css') }}">

    {{-- SweetAlert2 CSS - Local --}}
    <link rel="stylesheet" href="{{ asset('assets/vendors/sweetalert2/css/sweetalert2.min.css') }}">

    {{-- Flatpickr CSS for custom date formats --}}
    <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"> -->
    <link rel="stylesheet" href="{{ asset('assets/css/flatpickr.min.css') }}">

    <style>
        .dropdown-toggle::after,
        .nav-link::after,
        .navbar-nav .nav-item .nav-link::after,
        .count-indicator::after {
            display: none !important;
            content: none !important;
        }
        .rt_nav_header.horizontal-layout .top_nav {
            background: #090e1a !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.4) !important;
            height: 66px;
            padding: 0 12px;
        }
        .header-pw-badge {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: #0d1527;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', sans-serif;
            font-weight: 900;
            font-size: 19px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            flex-shrink: 0;
            margin-right: 12px;
        }
        .header-company-pill {
            background: rgba(30, 58, 138, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.35);
            border-radius: 10px;
            padding: 6px 14px;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-left: 20px;
            white-space: nowrap;
        }
        .header-support-btn {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 10px;
            padding: 6px 14px;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .header-support-btn:hover {
            background: rgba(37, 99, 235, 0.25);
            border-color: rgba(96, 165, 250, 0.6);
            transform: translateY(-1px);
        }
        .header-online-pill {
            background: rgba(6, 78, 59, 0.6);
            border: 1px solid rgba(16, 185, 129, 0.4);
            border-radius: 10px;
            padding: 6px 14px;
            color: #34d399;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .online-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 8px #10b981;
            animation: pulseGlow 2s infinite;
        }
        @keyframes pulseGlow {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
        }

        .rt_nav_header.horizontal-layout .top_nav {
            position: relative;
            z-index: 1030;
            overflow: visible;
        }

        .profile-dropdown-container {
            position: relative;
            z-index: 1065;
        }

        #profileDropdown + .profile-dropdown-menu {
            width: 280px;
            max-width: calc(100vw - 24px);
            max-height: calc(100vh - 84px);
            overflow-y: auto;
            z-index: 1100;
        }

        /* Mobile Dropdown Fix */
        @media (max-width: 768px) {
            .rt_nav_header.horizontal-layout .top_nav {
                padding: 0 8px !important;
            }
            .top_nav .dropdown-menu {
                position: fixed !important;
                top: 60px !important;
                right: 8px !important;
                left: auto !important;
                min-width: 220px !important;
                max-width: calc(100vw - 16px) !important;
                z-index: 99999 !important;
                transform: none !important;
                box-shadow: 0 10px 35px rgba(0, 0, 0, 0.45) !important;
            }
            .header-pw-badge {
                width: 32px !important;
                height: 32px !important;
                font-size: 16px !important;
                margin-right: 6px !important;
            }
            .header-online-pill {
                padding: 5px 8px !important;
            }
        }

        /* Fix Navigation Overlapping Page Content Universally */
        .rt_nav_header.horizontal-layout {
            position: relative !important;
            z-index: 1020 !important;
            margin-bottom: 0 !important;
            width: 100% !important;
        }
        .rt_nav_header.horizontal-layout .nav-bottom,
        .rt_nav_header.horizontal-layout.fixed-on-scroll .nav-bottom {
            position: relative !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            z-index: 1020 !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        }

        /* Universal App Page Body - No extra blank gap under relative navbar */
        .app-page-body {
            position: relative;
            width: 100%;
            min-height: calc(100vh - 140px);
            padding-top: 0 !important;
            padding-bottom: 40px !important;
            box-sizing: border-box;
        }

        .main-content {
            position: relative !important;
            width: 100% !important;
            padding-top: 8px !important;
            padding-bottom: 30px !important;
            min-height: auto !important;
        }
        .main-content-inner {
            padding: 6px 0 24px 0 !important;
        }
        .sale-report-container,
        .report-page-container,
        .cat-page,
        .brand-page,
        .erp-page {
            padding-top: 10px !important;
        }
        .app-page-body > .card:first-child,
        .app-page-body > .container:first-child,
        .app-page-body > .container-fluid:first-child,
        .app-page-body > form:first-child {
            margin-top: 0;
        }
        .page-header {
            margin-top: 5px !important;
            margin-bottom: 25px !important;
        }

        /* Modal & Backdrop Stacking Fix */
        .modal {
            z-index: 1060 !important;
        }
        .modal-backdrop {
            z-index: 1040 !important;
        }
        .modal-dialog {
            z-index: 1061 !important;
            position: relative;
        }
        /* Keep page-level overflow clipped; tables scroll in their own wrappers. */
        html, body {
            max-width: 100% !important;
            overflow-x: hidden !important;
            overflow-x: clip !important;
        }
        .container-scroller {
            max-width: 100% !important;
            overflow-x: hidden !important;
            overflow-x: clip !important;
        }

        /* Top Header Styling */
        .header-brand-title {
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.15;
            letter-spacing: -0.2px;
            white-space: nowrap;
        }
        .header-right-actions {
            gap: 12px;
            flex-shrink: 0;
        }
        .header-brand-sub {
            font-size: 10.5px;
            font-weight: 700;
            color: #a1a1aa;
            letter-spacing: 1px;
            line-height: 1;
        }
        .header-branch-bell-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        @media (min-width: 992px) {
            .header-branch-bell-wrapper {
                flex-direction: row !important;
            }
            .header-branch-bell-wrapper #notificationLi {
                order: 1 !important;
            }
            .header-branch-bell-wrapper #branchSwitcherDropdownContainer,
            .header-branch-bell-wrapper .header-static-branch-badge {
                order: 2 !important;
            }
        }

        @media (max-width: 991px) {
            .rt_nav_header.horizontal-layout {
                position: relative !important;
            }
            .rt_nav_header.horizontal-layout .top_nav {
                height: 62px !important;
                padding: 0 4px !important;
            }
            .top_nav .container-fluid {
                padding-left: 4px !important;
                padding-right: 4px !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .app-page-body {
                padding-top: 0 !important;
            }
            .main-content {
                padding-top: 6px !important;
            }
            /* Brand Logo & Name - Full visibility without harsh clipping */
            .nav_logo {
                max-width: 58vw !important;
                flex-shrink: 1 !important;
                overflow: visible !important;
            }
            .header-pw-badge {
                width: 28px !important;
                height: 28px !important;
                font-size: 13px !important;
                margin-right: 5px !important;
                border-radius: 6px !important;
                flex-shrink: 0 !important;
            }
            .header-brand-info {
                min-width: 0 !important;
                overflow: visible !important;
            }
            .header-brand-title {
                font-size: 12px !important;
                font-weight: 800 !important;
                white-space: normal !important;
                overflow: visible !important;
                text-overflow: clip !important;
                line-height: 1.15 !important;
                display: block !important;
            }
            .header-brand-sub {
                font-size: 8.5px !important;
                letter-spacing: 0.5px !important;
                white-space: normal !important;
                overflow: visible !important;
                text-overflow: clip !important;
                line-height: 1.1 !important;
                display: block !important;
            }

            /* Right controls wrapper */
            .header-right-actions {
                gap: 5px !important;
                flex-shrink: 0 !important;
            }

            /* Stacked: Branch on Top, Notification Bell Underneath */
            .header-branch-bell-wrapper {
                flex-direction: column !important;
                align-items: flex-end !important;
                justify-content: center !important;
                gap: 2px !important;
                flex-shrink: 0 !important;
                margin-right: 0 !important;
            }
            .header-branch-bell-wrapper #branchSwitcherDropdownContainer,
            .header-branch-bell-wrapper .header-static-branch-badge {
                order: 1 !important;
                margin: 0 !important;
            }
            .header-branch-bell-wrapper #notificationLi {
                order: 2 !important;
                margin: 0 !important;
            }

            /* Truncated Compact Branch Switcher */
            #branchDropdown,
            .header-static-branch-badge {
                height: 23px !important;
                padding: 1px 6px !important;
                font-size: 10.5px !important;
                border-radius: 6px !important;
                display: inline-flex !important;
                align-items: center !important;
            }
            #activeBranchLabel {
                max-width: none !important;
                white-space: nowrap !important;
                overflow: visible !important;
                text-overflow: clip !important;
                display: inline-block !important;
                vertical-align: middle !important;
                font-size: 10.5px !important;
                line-height: 1 !important;
            }
            .branch-btn-icon {
                font-size: 10px !important;
            }

            /* Compact Bell Icon Underneath */
            #notificationDropdown {
                width: 24px !important;
                height: 20px !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                position: relative !important;
            }
            #notificationDropdown i {
                font-size: 12.5px !important;
                color: #94a3b8 !important;
            }
            #notificationDropdown .notification-badge {
                font-size: 8px !important;
                padding: 1px 3px !important;
                top: -3px !important;
                right: -3px !important;
            }

            /* Visible Hamburger Toggle */
            .btn-mobile-sidebar-toggle {
                width: 34px !important;
                height: 34px !important;
                font-size: 16px !important;
                flex-shrink: 0 !important;
                margin-left: 2px !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
        }

        @media (max-width: 360px) {
            .nav_logo {
                max-width: 55vw !important;
            }
            .header-brand-title {
                font-size: 11px !important;
            }
            .header-brand-sub {
                font-size: 8px !important;
                display: block !important;
            }
            #activeBranchLabel {
                max-width: none !important;
            }
        }

        /* =========================================================================
           OFF-CANVAS MOBILE SIDEBAR DRAWER CSS
           ========================================================================= */
        .mobile-nav-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(4px);
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.28s ease, visibility 0.28s ease;
        }
        .mobile-nav-backdrop.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .mobile-offcanvas-drawer {
            position: fixed;
            top: 0;
            left: 0;
            width: 300px;
            max-width: 86vw;
            height: 100vh;
            background: #090e1a;
            color: #ffffff;
            z-index: 9999;
            transform: translateX(-100%);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 10px 0 35px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        .mobile-offcanvas-drawer.is-open {
            transform: translateX(0);
        }

        .m-drawer-header {
            height: 64px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            background: #0c1322;
            flex-shrink: 0;
        }

        .m-drawer-close-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .m-drawer-close-btn:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
        }

        .m-drawer-user-card {
            padding: 12px 16px;
            background: #0f172a;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
        }
        .m-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: #ffffff;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .m-drawer-search-wrap {
            padding: 10px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            flex-shrink: 0;
            background: #090e1a;
        }
        .m-drawer-search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 12px;
        }
        .m-drawer-search-input {
            width: 100%;
            height: 34px;
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            padding-left: 32px;
            padding-right: 12px;
            color: #ffffff;
            font-size: 12px;
            outline: none;
        }
        .m-drawer-search-input:focus {
            border-color: #6366f1;
            background: #0f172a;
        }

        .m-drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 10px 12px;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
        }
        .m-drawer-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .m-nav-item {
            margin-bottom: 4px;
        }
        .m-nav-link {
            display: flex;
            align-items: center;
            padding: 11px 12px;
            border-radius: 8px;
            color: #cbd5e1 !important;
            text-decoration: none !important;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.18s;
        }
        .m-nav-link:hover, .m-nav-link.active {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc !important;
        }
        .m-nav-icon {
            width: 22px;
            font-size: 14px;
            margin-right: 10px;
            color: #818cf8;
            text-align: center;
        }
        .m-nav-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 12px;
            border-radius: 8px;
            color: #e2e8f0;
            cursor: pointer;
            font-size: 13.5px;
            font-weight: 600;
            user-select: none;
            transition: all 0.18s;
        }
        .m-nav-group-header:hover, .m-nav-group-header.active {
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }
        .m-chevron {
            font-size: 11px;
            color: #64748b;
            transition: transform 0.2s ease;
        }
        .m-chevron.rotate {
            transform: rotate(90deg);
            color: #a5b4fc;
        }
        .m-submenu {
            list-style: none;
            padding: 4px 0 6px 28px;
            margin: 0;
        }
        .m-submenu li a {
            display: flex;
            align-items: center;
            padding: 9px 10px;
            border-radius: 6px;
            color: #94a3b8 !important;
            text-decoration: none !important;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.15s;
            gap: 8px;
        }
        .m-submenu li a:hover, .m-submenu li a.active {
            background: rgba(99, 102, 241, 0.12);
            color: #ffffff !important;
            font-weight: 600;
        }
        .m-submenu li.highlight-item a {
            background: rgba(99, 102, 241, 0.15);
            color: #c7d2fe !important;
            border: 1px solid rgba(99, 102, 241, 0.3);
        }
        .m-drawer-footer {
            padding: 12px 14px;
            background: #0c1322;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        .btn-mobile-sidebar-toggle {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            cursor: pointer;
            flex-shrink: 0;
            margin-left: 4px;
            transition: all 0.2s;
        }
        .btn-mobile-sidebar-toggle:hover {
            background: #4f46e5;
            border-color: #6366f1;
        }
        body.mobile-drawer-open {
            overflow: hidden !important;
        }
    </style>

    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261219">

    {{-- Vite bundle (Alpine/axios/Tailwind) removed: the admin panel does not use
         Alpine components or axios, so loading it only slowed every page down. --}}
</head>

<body>
    <!--[if lt IE 8]>
<p class="browserupgrade">You are using an <strong>outdated</strong> browser. Please <a href="http://browsehappy.com/">upgrade your browser</a> to improve your experience.</p>
<![endif]-->

    <!--=========================*
         Page Container
*===========================-->
    <div class="container-scroller">
        <!--=========================*
              Navigation
    *===========================-->
        <nav class="rt_nav_header horizontal-layout col-lg-12 col-12 p-0">
            <div class="top_nav flex-grow-1" style="background: #090e1a !important;">
                <div class="container-fluid px-2 px-md-4 d-flex flex-row h-100 align-items-center justify-content-between">
                    
                    <!-- Left: Dynamic Brand Logo + Company Name Pill -->
                    <div class="d-flex align-items-center" style="min-width: 0; flex-shrink: 1;">
                        @php
                            $dynCompName = \App\Models\Setting::get('company_name', 'Gupshup Restaurant');
                            $init1 = strtoupper(substr($dynCompName, 0, 1));
                            $init2 = strlen($dynCompName) > 1 ? strtoupper(substr($dynCompName, 1, 1)) : '';
                        @endphp
                        <a class="nav_logo d-flex align-items-center text-decoration-none" href="{{ url('/home') }}">
                            <div class="header-pw-badge">
                                <span style="color: #ffffff;">{{ $init1 }}</span><span style="color: #a1a1aa;">{{ $init2 }}</span>
                            </div>
                            <div class="header-brand-info d-flex flex-column text-start justify-content-center">
                                <span class="header-brand-title">{{ $dynCompName }}</span>
                                <span class="header-brand-sub">Management</span>
                            </div>
                        </a>

                        <!-- Software Company Pill (Static) -->
                        <div class="header-company-pill d-none d-lg-flex">
                            <i class="far fa-user" style="color: #38bdf8; font-size: 13px;"></i>
                            <span style="color: #f1f5f9; font-weight: 600; font-size: 13px;">ProWave Technologies</span>
                        </div>
                    </div>

                    <!-- Right: Actions -->
                    <div class="d-flex align-items-center header-right-actions">
                        
                        <!-- Phone Number (WhatsApp) -->
                        <a href="https://wa.me/923173836223" target="_blank" rel="noopener noreferrer" title="Chat on WhatsApp" class="d-none d-md-flex align-items-center text-decoration-none" style="gap: 8px; color: #ffffff; font-size: 13.5px; font-weight: 600;">
                            <div style="width: 26px; height: 26px; border-radius: 50%; background: #25D366; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 13px; flex-shrink: 0;">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <span class="text-white">+92 317 3836223</span>
                        </a>

                        <!-- Vertical Divider -->
                        <div class="d-none d-md-block" style="height: 20px; width: 1px; background: rgba(255,255,255,0.18);"></div>

                        <!-- Sync to Cloud Button (Permission gated) -->
                        @auth
                            @can('sync.push')
                                <button type="button" id="btnSyncCloudNavbar" class="header-support-btn d-flex" title="Push local data to live cloud" style="cursor: pointer; border-color: rgba(99, 102, 241, 0.45); background: rgba(99, 102, 241, 0.16);">
                                    <i class="fas fa-cloud-arrow-up" style="color: #818cf8; font-size: 13.5px;"></i>
                                    <span class="d-none d-sm-inline">Sync to Cloud</span>
                                </button>
                            @endcan
                        @endauth

                        <!-- Online Status Pill -->
                        <div class="header-online-pill d-none d-md-flex" title="Local app works without internet">
                            <span class="online-dot"></span>
                            <span class="d-none d-sm-inline">Offline Ready</span>
                        </div>

                        <!-- Settings Link -->
                        @canany(['settings.view', 'settings.read'])
                            <a href="{{ route('settings.index') }}" class="d-none d-sm-flex align-items-center justify-content-center text-white-50 text-decoration-none" style="width: 28px; height: 28px; font-size: 15px;" title="Settings">
                                <i class="fas fa-cog" style="color: #94a3b8;"></i>
                            </a>
                        @endcanany

                        <!-- License Update Button -->
                        @can('license.manage')
                            <a href="{{ route('license.status') }}" class="header-support-btn d-none d-md-flex" title="License Status &amp; Update" style="text-decoration: none;">
                                <i class="fas fa-id-card" style="color: #38bdf8; font-size: 13.5px;"></i>
                                <span>License</span>
                            </a>
                        @endcan

                        <!-- Stacked on mobile: Branch Dropdown on top, Notification Bell underneath -->
                        <div class="header-branch-bell-wrapper">

                            <!-- Notification Bell (Bottom on mobile, 1st on desktop) -->
                            <div class="dropdown position-relative" id="notificationLi">
                                <a class="d-flex align-items-center justify-content-center text-white-50 p-0 text-decoration-none"
                                    id="notificationDropdown" href="#" data-toggle="dropdown" data-display="static"
                                    aria-expanded="false" style="border-radius: 8px; cursor: pointer;">
                                    <i class="fas fa-bell"></i>
                                    <span class="badge badge-danger notification-badge"
                                        style="display: none; position: absolute; font-size: 9px; padding: 2px 4px; border-radius: 50%;">0</span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list shadow-lg border-0"
                                    aria-labelledby="notificationDropdown"
                                    style="width: 320px; border-radius: 12px; margin-top: 10px; overflow: hidden;">
                                    <div class="dropdown-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center"
                                        style="border-radius: 12px 12px 0 0;">
                                        <p class="mb-0 font-weight-bold text-dark">NOTIFICATIONS</p>
                                    </div>
                                    <div id="notificationList" style="max-height: 350px; overflow-y: auto;">
                                        <div class="text-center p-4">
                                            <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                                        </div>
                                    </div>
                                    <div class="dropdown-footer text-center bg-light border-top p-2"
                                        style="position: sticky; bottom: 0; z-index: 10;">
                                        <a href="{{ route('notifications.index') }}"
                                            class="btn btn-primary btn-sm btn-block shadow-sm font-weight-bold">View
                                            All Notifications</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Dropdown (Desktop only, mobile user is inside the slide-in drawer) -->
                        <div class="dropdown position-relative d-none d-md-block profile-dropdown-container">
                            <a class="d-flex align-items-center justify-content-center p-0 text-decoration-none" 
                               href="#" data-toggle="dropdown" data-display="dynamic" data-boundary="viewport" id="profileDropdown" style="cursor: pointer;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 32px; height: 32px; border: 1.5px solid rgba(255,255,255,0.45); color: #ffffff; font-size: 14px; transition: all 0.2s;">
                                    <i class="far fa-user"></i>
                                </div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right border-0 shadow-lg p-2 profile-dropdown-menu"
                                aria-labelledby="profileDropdown" style="border-radius: 12px; min-width: 220px;">
                                <div class="px-3 py-2 border-bottom mb-2 bg-light rounded">
                                    <p class="mb-0 text-dark font-weight-bold" style="font-size: 13px;">{{ Auth::user()->name }}</p>
                                    <small class="text-muted text-break" style="font-size: 11px;">{{ Auth::user()->email ?? '' }}</small>
                                </div>
                                @canany(['settings.view', 'settings.read'])
                                    <a class="dropdown-item d-flex align-items-center text-dark font-weight-bold py-2 mb-1" href="{{ route('settings.index') }}" style="border-radius: 8px;">
                                        <i class="fas fa-cog text-secondary mr-2"></i> Settings
                                    </a>
                                @endcanany
                                @can('license.manage')
                                    <a class="dropdown-item d-flex align-items-center text-dark font-weight-bold py-2 mb-1" href="{{ route('license.status') }}" style="border-radius: 8px;">
                                        <i class="fas fa-id-card text-secondary mr-2"></i> License &amp; Update
                                    </a>
                                @endcan
                                <form method="POST" action="{{ route('logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item d-flex align-items-center text-danger font-weight-bold py-2" style="border-radius: 8px; cursor: pointer;">
                                        <i class="fas fa-power-off text-danger mr-2"></i> Logout Account
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Quick Mobile POS Shortcut -->
                        @canany(['restaurant.pos.view', 'sales.create'])
                            <a href="{{ !empty($is_restaurant_branch) ? route('restaurant.pos') : route('pos.index') }}" class="btn-mobile-quick-pos d-inline-flex d-lg-none" title="Open POS" aria-label="Open POS">
                                <i class="fas fa-cash-register"></i>
                            </a>
                        @endcanany

                        <!-- Dedicated Mobile Hamburger Button -->
                        <button class="btn-mobile-sidebar-toggle d-lg-none" type="button" id="openMobileDrawerBtn" aria-label="Open Navigation Sidebar">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Notifications Polling Script -->
            <script>
                let _notifXhr1 = null;
                let _notifXhr2 = null;
                let _notifTimer = null;

                document.addEventListener('DOMContentLoaded', function() {
                    setTimeout(function() {
                        fetchNotifications();
                        _notifTimer = setInterval(fetchNotifications, 90000);
                    }, 5000);
                });

                const _canFetchCustomerReminders = {{ (auth()->check() && (auth()->user()->can('customer.payments.reminder') || auth()->user()->can('customers.view'))) ? 'true' : 'false' }};

                function renderNotificationDropdown(notifications, count, reminders) {
                    let totalCount = count + reminders.length;
                    if (totalCount > 0) {
                        $('.notification-badge').text(totalCount).show();
                    } else {
                        $('.notification-badge').hide();
                    }

                    let html = '';
                    reminders.forEach(r => {
                        html += `
                        <div class="dropdown-item p-3 notification-item reminder-item" style="white-space: normal; background-color: #fef2f2;">
                            <div class="d-flex align-items-start">
                                <div class="me-3 mt-1" style="min-width: 36px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                         style="width:36px; height:36px; background-color: #fee2e2; color: #ef4444;">
                                        <i class="fas fa-money-bill-wave" style="font-size:14px;"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="font-weight-bold text-dark mb-1" style="font-size:14px; line-height:1.2;">Payment Due: ${r.name}</h6>
                                        <button class="btn btn-xs btn-outline-danger snooze-btn" data-id="${r.id}" title="Snooze for today" style="padding: 2px 5px; font-size: 10px;">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </div>
                                    <p class="text-danger small mb-1" style="font-size:12px; line-height:1.4;">
                                        Remaining Balance: <b>${r.balance}</b>
                                    </p>
                                    <p class="text-secondary small mb-0" style="font-size:10px; font-weight: 500;">
                                        <i class="far fa-calendar-alt me-1"></i> Due Date: ${r.date}
                                    </p>
                                </div>
                            </div>
                        </div>`;
                    });

                    if (notifications.length === 0 && reminders.length === 0) {
                        html = `
                            <div class="text-center p-5">
                                <i class="fas fa-bell-slash text-muted mb-2" style="font-size: 24px;"></i>
                                <p class="text-muted small mb-0">No new notifications</p>
                            </div>`;
                    } else {
                        notifications.forEach(n => {
                            let iconBg = '#e3f2fd'; 
                            let iconColor = '#2196f3'; 
                            let iconClass = 'fa-info';
                            if (n.type === 'sale_return') {
                                iconBg = '#fff3e0'; 
                                iconColor = '#ff9800'; 
                                iconClass = 'fa-undo';
                            }

                            html += `
                            <a class="dropdown-item p-3 notification-item" href="${n.action_url || '#'}" style="white-space: normal;">
                                <div class="d-flex align-items-start">
                                    <div class="me-3 mt-1" style="min-width: 36px;">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width:36px; height:36px; background-color: ${iconBg}; color: ${iconColor};">
                                            <i class="fas ${iconClass}" style="font-size:14px;"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="font-weight-bold text-dark mb-1" style="font-size:14px; line-height:1.2;">${n.title}</h6>
                                        <p class="text-muted small mb-1" style="font-size:12px; line-height:1.4; color: #6c757d;">
                                            ${n.message.substring(0, 60)}${n.message.length > 60 ? '...' : ''}
                                        </p>
                                        <p class="text-secondary small mb-0" style="font-size:10px; font-weight: 500;">
                                            <i class="far fa-clock me-1"></i> ${new Date(n.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                                        </p>
                                    </div>
                                </div>
                            </a>`;
                        });
                    }
                    $('#notificationList').html(html);

                    $('.snooze-btn').off('click').on('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        let id = $(this).data('id');
                        let row = $(this).closest('.reminder-item');
                        $.post("{{ url('customers/snooze-reminder') }}/" + id, { _token: "{{ csrf_token() }}" }, function(res) {
                            if (res.success) {
                                row.fadeOut(300, function() {
                                    $(this).remove();
                                    let currentCount = parseInt($('.notification-badge').text());
                                    if (currentCount > 1) {
                                        $('.notification-badge').text(currentCount - 1);
                                    } else {
                                        $('.notification-badge').hide();
                                    }
                                });
                            }
                        });
                    });
                }

                function fetchNotifications() {
                    if (typeof $ === 'undefined') return;
                    if (_notifXhr1) { try { _notifXhr1.abort(); } catch(e){} _notifXhr1 = null; }
                    if (_notifXhr2) { try { _notifXhr2.abort(); } catch(e){} _notifXhr2 = null; }

                    _notifXhr1 = $.ajax({
                        url: "{{ route('notifications.fetch') }}",
                        method: 'GET',
                        timeout: 8000,
                        success: function(data) {
                            let notifications = data.notifications || [];
                            let count = data.count || 0;

                            if (!_canFetchCustomerReminders) {
                                renderNotificationDropdown(notifications, count, []);
                                return;
                            }

                            _notifXhr2 = $.ajax({
                                url: "{{ route('customers.reminders') }}",
                                method: 'GET',
                                timeout: 8000,
                                success: function(reminderData) {
                                    renderNotificationDropdown(notifications, count, reminderData.reminders || []);
                                },
                                error: function() {
                                    renderNotificationDropdown(notifications, count, []);
                                }
                            });
                        }
                    });
                }
            </script>
            <div class="nav-bottom">
                <div class="container-fluid" style="padding: 0 12px;">
                    <ul class="nav page-navigation {{ !empty($is_restaurant_branch) ? 'restaurant-page-nav' : 'justify-content-center' }}">
                        @if(!empty($is_restaurant_branch))
                            <!-- =========================================
                                 EXECUTIVE RESTAURANT POS NAVIGATION
                                 ========================================= -->
                            
                            {{-- 1. Dashboard --}}
                            @canany(['dashboard.view', 'home.view'])
                            <li class="nav-item {{ request()->is('home*') || request()->is('dashboard*') ? 'active' : '' }}">
                                <a href="{{ url('/home') }}" class="nav-link">
                                    <i class="menu_icon fas fa-home text-primary"></i>
                                    <span class="menu-title">Dashboard</span>
                                </a>
                            </li>
                            @endcanany

                            {{-- 2. POS Counter Action Button --}}
                            @canany(['restaurant.pos.view', 'sales.create'])
                            <li class="nav-item nav-item-pos {{ request()->is('restaurant/pos*') || request()->is('pos*') ? 'active' : '' }}">
                                <a href="{{ route('restaurant.pos') }}" class="nav-link font-weight-bold" style="color: #ffffff !important;">
                                    <i class="menu_icon fas fa-cash-register" style="color: #ffffff !important;"></i>
                                    <span class="menu-title" style="color: #ffffff !important; font-weight: 700 !important;">POS Counter</span>
                                </a>
                            </li>
                            @endcanany

                            {{-- 3. Tables, Deliveries & Riders Dropdown --}}
                            @canany(['restaurant.tables.view', 'restaurant.deliveries.view', 'restaurant.riders.view'])
                            <li class="nav-item has-dropdown {{ request()->is('restaurant/tables*') || request()->is('restaurant/deliveries*') || request()->is('restaurant/riders*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-concierge-bell text-info"></i>
                                    <span class="menu-title">Tables &amp; Delivery</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('restaurant.tables.view')
                                        <li>
                                            <a href="{{ route('restaurant.tables.index') }}">
                                                <i class="fas fa-chair text-info"></i> Tables
                                            </a>
                                        </li>
                                        @endcan
                                        @can('restaurant.deliveries.view')
                                        <li>
                                            <a href="{{ route('restaurant.deliveries.index') }}">
                                                <i class="fas fa-shipping-fast text-warning"></i> Deliveries
                                            </a>
                                        </li>
                                        @endcan
                                        @can('restaurant.riders.view')
                                        <li>
                                            <a href="{{ route('restaurant.riders.index') }}">
                                                <i class="fas fa-motorcycle text-success"></i> Riders
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            <li class="nav-item-divider d-none d-md-block"></li>

                            {{-- 6. Menu & Catalog Dropdown --}}
                            @canany(['products.view', 'product.departments.view', 'recipes.view', 'categories.view', 'discount.products.view', 'product.deals.view'])
                            <li class="nav-item has-dropdown {{ request()->is('product*') || request()->is('create*') || request()->is('category*') || request()->is('discount*') || request()->is('product-deals*') || request()->is('recipes*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-utensils text-success"></i>
                                    <span class="menu-title">Menu</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('products.view')
                                        <li>
                                            <a href="{{ url('product-catalog') }}">
                                                <i class="fas fa-boxes text-success"></i> Products / Menu Items
                                            </a>
                                        </li>
                                        @endcan
                                        @can('product.departments.view')
                                        <li>
                                            <a href="{{ route('departments.index') }}">
                                                <i class="fas fa-sitemap text-primary"></i> Product Departments
                                            </a>
                                        </li>
                                        @endcan
                                        @can('recipes.view')
                                        <li>
                                            <a href="{{ route('recipes.index') }}">
                                                <i class="fas fa-blender text-warning"></i> Recipes
                                            </a>
                                        </li>
                                        @endcan
                                        @can('categories.view')
                                        <li>
                                            <a href="{{ route('Category.home') }}">
                                                <i class="fas fa-tags text-info"></i> Food Categories
                                            </a>
                                        </li>
                                        @endcan
                                        @can('discount.products.view')
                                        <li>
                                            <a href="{{ route('discount.index') }}">
                                                <i class="fas fa-percent text-warning"></i> Discount Deals
                                            </a>
                                        </li>
                                        @endcan
                                        @can('product.deals.view')
                                        <li>
                                            <a href="{{ route('product_deals.index') }}">
                                                <i class="fas fa-box-open text-danger"></i> Product Deals
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            {{-- 6.1 Inventory / Shop Stock, Warehouse & Purchases Dropdown --}}
                            @canany(['purchases.view', 'purchases.create', 'purchase.returns.view', 'stock.in.view', 'stock.in.create', 'inventory.onhand.view', 'item.stock.report.view'])
                            <li class="nav-item has-dropdown {{ request()->is('stock-in*') || request()->is('stock-movements*') || request()->is('report/item-stock*') || request()->is('reports/onhand*') || request()->is('Purchase*') || request()->is('add/Purchase*') || request()->is('purchase*') || request()->is('warehouse*') || request()->is('stock_transfers*') || request()->is('stock-adjustments*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-boxes text-success"></i>
                                    <span class="menu-title">Inventory</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('purchases.create')
                                        <li>
                                            <a href="{{ route('add_purchase') }}">
                                                <i class="fas fa-cart-plus text-success"></i> Create Purchase
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('purchase.quick_create') }}">
                                                <i class="fas fa-bolt text-warning"></i> Quick Purchase
                                            </a>
                                        </li>
                                        @endcan
                                        @can('purchases.view')
                                        <li>
                                            <a href="{{ route('Purchase.home') }}">
                                                <i class="fas fa-shopping-bag text-primary"></i> All Purchases
                                            </a>
                                        </li>
                                        @endcan
                                        @canany(['purchase.returns.view', 'purchases.view'])
                                        <li>
                                            <a href="{{ route('purchase.return.index') }}">
                                                <i class="fas fa-undo-alt text-danger"></i> Purchase Returns
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['stock.in.view', 'stock.in.create'])
                                        <li>
                                            <a href="{{ route('stock_in.index') }}">
                                                <i class="fas fa-boxes text-success"></i> Stock In (No Purchase)
                                            </a>
                                        </li>
                                        @endcanany
                                        @can('stock.in.view')
                                        <li>
                                            <a href="{{ route('stock_in.history') }}">
                                                <i class="fas fa-history text-primary"></i> Stock Movement History
                                            </a>
                                        </li>
                                        @endcan
                                        @can('inventory.onhand.view')
                                        <li>
                                            <a href="{{ route('reports.onhand') }}">
                                                <i class="fas fa-warehouse text-info"></i> Inventory On-Hand
                                            </a>
                                        </li>
                                        @endcan
                                        @can('item.stock.report.view')
                                        <li>
                                            <a href="{{ route('report.item_stock') }}">
                                                <i class="fas fa-boxes-stacked text-primary"></i> Item Stock &amp; Ledger
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            {{-- 7. Orders & Reports Dropdown --}}
                            @canany(['sales.view', 'sales.view_own', 'sale.report.view', 'customer.ledger.view', 'restaurant.reports.view', 'item.stock.report.view'])
                            <li class="nav-item has-dropdown {{ request()->is('sale*') || request()->is('report/sale*') || request()->is('report/product-sale-customer-wise*') || request()->is('restaurant/reports*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-receipt text-warning"></i>
                                    <span class="menu-title">Orders &amp; Reports</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @canany(['sales.view', 'sales.view_own'])
                                        <li>
                                            <a href="{{ url('sale') }}">
                                                <i class="fas fa-receipt text-warning"></i> Sales / Orders History
                                            </a>
                                        </li>
                                        @endcanany
                                        @can('sale.report.view')
                                        <li>
                                            <a href="{{ route('report.sale') }}">
                                                <i class="fas fa-chart-line text-info"></i> Sale Report &amp; Analytics
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('report.sale_calendar') }}">
                                                <i class="fas fa-calendar-alt text-success"></i> Sale Calendar Report
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('report.product_sale_customer_wise') }}">
                                                <i class="fas fa-box-open text-primary"></i> Product Sale Report
                                            </a>
                                        </li>
                                        @endcan
                                        @can('customer.ledger.view')
                                        <li>
                                            <a href="{{ route('report.customer.ledger') }}">
                                                <i class="fas fa-book text-primary"></i> Customer Ledger Report
                                            </a>
                                        </li>
                                        @endcan
                                        @canany(['restaurant.reports.view', 'sale.report.view', 'item.stock.report.view'])
                                        <li>
                                            <a href="{{ route('restaurant.reports.index') }}">
                                                <i class="fas fa-chart-pie text-danger"></i> Reports Center (All Reports)
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            {{-- 7.0 Restaurant Operations Dropdown --}}
                            @canany(['restaurant.waiters.view', 'restaurant.deals.view', 'restaurant.waste.view', 'stock.adjust.view', 'restaurant.till.view', 'restaurant.clocking.view', 'restaurant.shifts.view'])
                            <li class="nav-item has-dropdown {{ request()->is('restaurant/waiters*') || request()->is('restaurant/deals*') || request()->is('restaurant/waste*') || request()->is('restaurant/stock-adjustment*') || request()->is('restaurant/stock-transfers*') || request()->is('restaurant/till*') || request()->is('restaurant/clocking*') || request()->is('restaurant/shifts*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-sliders-h text-danger"></i>
                                    <span class="menu-title">Operations</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('restaurant.waiters.view')
                                        <li><a href="{{ route('restaurant.waiters.index') }}"><i class="fas fa-user-tie text-primary"></i> Waiters</a></li>
                                        @endcan
                                        @can('restaurant.deals.view')
                                        <li><a href="{{ route('restaurant.deals.index') }}"><i class="fas fa-tags text-danger"></i> Order Deals</a></li>
                                        @endcan
                                        @can('restaurant.waste.view')
                                        <li><a href="{{ route('restaurant.stock_waste.index') }}"><i class="fas fa-trash text-danger"></i> Waste / Damage Entry</a></li>
                                        @endcan
                                        @can('stock.adjust.view')
                                        <li><a href="{{ route('restaurant.stock_adjustment.index') }}"><i class="fas fa-sliders text-warning"></i> Stock Adjustment</a></li>
                                        @endcan
                                        @can('restaurant.till.view')
                                        <li><a href="{{ route('restaurant.till.index') }}"><i class="fas fa-cash-register text-success"></i> Cash Float &amp; Till</a></li>
                                        @endcan
                                        @can('restaurant.clocking.view')
                                        <li><a href="{{ route('restaurant.clocking.index') }}"><i class="fas fa-clock text-primary"></i> Employee Clocking</a></li>
                                        @endcan
                                        @can('restaurant.shifts.view')
                                        <li><a href="{{ route('restaurant.shifts.index') }}"><i class="fas fa-business-time text-info"></i> Staff Shifts</a></li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                                                        {{-- 7.1 Customers & Suppliers Dropdown --}}
                            @canany(['customers.view', 'vendors.view'])
                            <li class="nav-item has-dropdown {{ request()->is('customer*') || request()->is('salecustomers*') || request()->is('report/customer*') || request()->is('vendor*') || request()->is('report/vendor*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-users text-primary"></i>
                                    <span class="menu-title">Customers &amp; Suppliers</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('customers.view')
                                        <li>
                                            <a href="{{ route('customers.index') }}">
                                                <i class="fas fa-user-friends text-primary"></i> Customers List
                                            </a>
                                        </li>
                                        @endcan
                                        @can('customers.create')
                                        <li>
                                            <a href="{{ route('customers.create') }}">
                                                <i class="fas fa-user-plus text-success"></i> Add New Customer
                                            </a>
                                        </li>
                                        @endcan
                                        @can('customer.ledger.view')
                                        <li>
                                            <a href="{{ route('report.customer.ledger') }}">
                                                <i class="fas fa-book text-info"></i> Customer Ledger Report
                                            </a>
                                        </li>
                                        @endcan
                                        @canany(['customer.payments.view', 'customers.view'])
                                        <li>
                                            <a href="{{ route('customer.payments') }}">
                                                <i class="fas fa-money-bill-wave text-warning"></i> Customer Payments
                                            </a>
                                        </li>
                                        @endcanany
                                        @can('vendors.view')
                                        <li>
                                            <a href="{{ route('vendors.index') }}">
                                                <i class="fas fa-truck text-warning"></i> Suppliers / Vendors
                                            </a>
                                        </li>
                                        @endcan
                                        @canany(['vendor.payments.view', 'vendors.view'])
                                        <li>
                                            <a href="{{ route('vendor.payments') }}">
                                                <i class="fas fa-hand-holding-usd text-success"></i> Vendor Payments
                                            </a>
                                        </li>
                                        @endcanany
                                        @can('vendor.ledger.view')
                                        <li>
                                            <a href="{{ route('report.vendor.ledger') }}">
                                                <i class="fas fa-file-invoice text-info"></i> Vendor Ledger Report
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            {{-- 8. Finance Dropdown --}}
                            @canany(['expense.voucher.view', 'pay_outs.view', 'pay_ins.view', 'chart.of.accounts.view'])
                            <li class="nav-item has-dropdown {{ request()->is('*expense*') || request()->is('view_all*') || request()->is('accounts*') || request()->is('pay-outs*') || request()->is('receive-payments*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-wallet text-danger"></i>
                                    <span class="menu-title">Finance</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('expense.voucher.view')
                                        <li>
                                            <a href="{{ route('all_expense_vochers') }}">
                                                <i class="fas fa-file-invoice-dollar text-danger"></i> Expense Vouchers
                                            </a>
                                        </li>
                                        @endcan
                                        @can('pay_outs.view')
                                        <li>
                                            <a href="{{ route('pay_outs.index') }}">
                                                <i class="fas fa-money-bill-wave text-warning"></i> Pay Out
                                            </a>
                                        </li>
                                        @endcan
                                        @can('pay_ins.view')
                                        <li>
                                            <a href="{{ route('pay_ins.index') }}">
                                                <i class="fas fa-hand-holding-usd text-success"></i> Receive Payment
                                            </a>
                                        </li>
                                        @endcan
                                        @can('chart.of.accounts.view')
                                        <li>
                                            <a href="{{ route('view_all') }}">
                                                <i class="fas fa-university text-primary"></i> Accounts / Ledger
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany

                            <li class="nav-item-divider d-none d-md-block"></li>

                            {{-- 9. Settings & Roles --}}
                            @canany(['settings.view', 'settings.read', 'settings.edit', 'settings.update', 'software.update.view', 'users.view', 'roles.view', 'permissions.view'])
                            <li class="nav-item has-dropdown {{ request()->is('settings*') || request()->is('software-update*') || request()->is('users*') || request()->is('roles*') || request()->is('permissions*') ? 'active' : '' }}">
                                <a href="javascript:void(0);" class="nav-link dropdown-toggle-nav">
                                    <i class="menu_icon fas fa-user-cog text-info"></i>
                                    <span class="menu-title">Settings &amp; Roles</span>
                                    <i class="menu-arrow fas fa-chevron-down"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @canany(['settings.view', 'settings.read', 'settings.edit', 'settings.update'])
                                        <li>
                                            <a href="{{ route('settings.index') }}">
                                                <i class="fas fa-sliders-h text-secondary"></i> POS Settings
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['software.update.view', 'settings.view', 'settings.read'])
                                        <li>
                                            <a href="{{ route('software.update') }}">
                                                <i class="fas fa-cloud-download-alt text-primary"></i> Software Update
                                            </a>
                                        </li>
                                        @endcanany

                                        @can('users.view')
                                        <li>
                                            <a href="{{ route('users.index') }}">
                                                <i class="fas fa-users text-primary"></i> Users
                                            </a>
                                        </li>
                                        @endcan
                                        @can('roles.view')
                                        <li>
                                            <a href="{{ route('roles.index') }}">
                                                <i class="fas fa-user-lock text-success"></i> Roles
                                            </a>
                                        </li>
                                        @endcan
                                        @can('permissions.view')
                                        <li>
                                            <a href="{{ route('permissions.index') }}">
                                                <i class="fas fa-key text-warning"></i> Permissions
                                            </a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                            @endcanany
                        @else
                        <!--=========================*
                              Home
                    *===========================-->
                        @canany(['dashboard.view', 'home.view'])
                        <li class="nav-item">
                            <a href="{{ url('/home') }}" class="nav-link"><i
                                    class="menu_icon fas fa-home"></i><span class="menu-title">Dashboard</span></a>

                        </li>
                        @endcanany
                        <!--=========================*
                              UI Features
                    *===========================-->
                        <li class="nav-item mega-menu">
                            @canany(['products.view', 'discount.products.view', 'categories.view', 'subcategories.view',
                                'brands.view', 'units.view', 'vendors.view', 'purchases.view', 'purchase_pos.create',
                                'warehouse.view', 'warehouse.stock.view', 'stock.transfer.view', 'stock.adjust.view', 'stock.adjust.create',
                                'sales.view', 'sales.view_own', 'sales.create', 'customers.view', 'zones.view', 'sales.officers.view', 'receipts.voucher.view'])
                                <a href="#" class="nav-link">
                                     <i class="menu_icon fas fa-cogs"></i>
                                     <span class="menu-title">Management</span>
                                     <i class="menu-arrow"></i>
                                </a>
                                <div class="submenu">
                                    <div class="col-group-wrapper row">
                                        <!-- Products & Categories -->
                                        @canany(['products.view', 'discount.products.view', 'categories.view',
                                            'subcategories.view', 'brands.view', 'units.view'])
                                            <div class="col-group col-md-3">
                                                <p class="category-heading">Products & Categories</p>
                                                <ul class="submenu-item">

                                                    @can('products.view')
                                                        <li><a href="{{ url('product-catalog') }}"><i class="fas fa-box"></i>
                                                                Products</a></li>
                                                    @endcan

                                                    @can('discount.products.view')
                                                        <li><a href="{{ route('discount.index') }}"><i class="fas fa-tags"></i>
                                                                Discount Products</a></li>
                                                    @endcan

                                                    @can('categories.view')
                                                        <li><a href="{{ route('Category.home') }}"><i class="fas fa-list"></i>
                                                                Category</a></li>
                                                    @endcan

                                                    @can('units.view')
                                                        <li><a href="{{ route('Unit.home') }}"><i
                                                                    class="fas fa-balance-scale"></i> Units</a></li>
                                                    @endcan

                                                </ul>
                                            </div>
                                        @endcanany
                                        <!-- Purchase & Inventory -->
                                        @canany(['vendors.view', 'purchases.view', 'purchase_pos.create'])
                                            <div class="col-group col-md-3">
                                                <p class="category-heading">Purchase & Inventory</p>
                                                <ul class="submenu-item">
                                                    @can('vendors.view')
                                                        <li><a href="{{ url('vendor') }}"><i class="fas fa-truck"></i> Vendor</a>
                                                        </li>
                                                    @endcan
                                                    @canany(['vendor.payments.view', 'vendors.view'])
                                                        <li><a href="{{ route('vendor.payments') }}"><i class="fas fa-hand-holding-usd"></i> Vendor Payments</a>
                                                        </li>
                                                    @endcanany
                                                    @can('purchases.view')
                                                        <li><a href="{{ route('Purchase.home') }}"><i
                                                                    class="fas fa-shopping-cart"></i> Purchase</a>
                                                        </li>
                                                    @endcan
                                                    @can('purchase_pos.create')
                                                        <li><a href="{{ route('purchase-pos.index') }}"><i
                                                                    class="fas fa-cash-register"></i> Purchase POS</a>
                                                        </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        @endcanany
                                        <!-- Accounts / Inventory -->
                                        @canany(['warehouse.view', 'warehouse.stock.view', 'stock.transfer.view', 'stock.adjust.view', 'stock.adjust.create'])
                                            <div class="col-group col-md-3">
                                                <p class="category-heading">Inventory Management</p>
                                                <ul class="submenu-item">
                                                    @can('warehouse.view')
                                                        <li><a href="{{ url('warehouse') }}"><i class="fas fa-warehouse"></i>
                                                                Warehouse</a></li>
                                                    @endcan
                                                    @can('warehouse.stock.view')
                                                        <li><a href="{{ url('warehouse_stocks') }}"><i class="fas fa-boxes"></i>
                                                                Warehouse Stock</a></li>
                                                    @endcan
                                                    @can('stock.transfer.view')
                                                        <li><a href="{{ url('stock_transfers') }}"><i
                                                                    class="fas fa-exchange-alt"></i> Stock Transfer</a></li>
                                                    @endcan
                                                    @canany(['stock.adjust.view', 'stock.adjust.create'])
                                                        <li><a href="{{ route('stock_adjustments.index') }}"><i
                                                                    class="fas fa-sliders-h"></i> Stock Adjustment</a></li>
                                                    @endcanany
                                                </ul>
                                            </div>
                                        @endcanany
                                        <!-- Customers & Sales -->
                                        @canany(['sales.view', 'sales.view_own', 'sales.create', 'customers.view', 'sales.officers.view',
                                            'receipts.voucher.view', 'zones.view'])
                                            <div class="col-group col-md-3">
                                                <p class="category-heading">Sales & Customers</p>
                                                <ul class="submenu-item">
                                                    @canany(['sales.view', 'sales.view_own'])
                                                        <li><a href="{{ url('sale') }}"><i class="fas fa-receipt"></i>
                                                                Sales</a></li>
                                                    @endcanany
                                                    @can('sales.create')
                                                        <li><a href="{{ route('pos.index') }}"><i class="fas fa-cash-register"></i>
                                                                POS System</a></li>
                                                    @endcan
                                                    @if(!empty($is_restaurant_branch) || !empty($is_all_branches))
                                                        @can('restaurant.tables.view')
                                                            <li><a href="{{ route('restaurant.tables.index') }}"><i class="fas fa-chair"></i>
                                                                    Restaurant Tables</a></li>
                                                        @endcan
                                                        @can('restaurant.deliveries.view')
                                                            <li><a href="{{ route('restaurant.deliveries.index') }}"><i class="fas fa-shipping-fast"></i>
                                                                    Deliveries & Dispatch</a></li>
                                                        @endcan
                                                        @can('restaurant.riders.view')
                                                            <li><a href="{{ route('restaurant.riders.index') }}"><i class="fas fa-motorcycle"></i>
                                                                    Riders Management</a></li>
                                                        @endcan
                                                    @endif
                                                    @can('customers.view')
                                                        <li><a href="{{ url('customers') }}"><i class="fas fa-user"></i>
                                                                Customer</a></li>
                                                    @endcan
                                                    @canany(['customer.payments.view', 'customers.view'])
                                                        <li><a href="{{ route('customer.payments') }}"><i class="fas fa-money-bill-wave"></i>
                                                                Customer Payments</a></li>
                                                    @endcanany
                                                    @can('receipts.voucher.view')
                                                        <li><a href="{{ route('all_recepit_vochers') }}"><i
                                                                    class="fas fa-file-invoice-dollar"></i>
                                                                Receipt Vouchers</a></li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        @endcanany
                                    </div>
                                </div>
                            @endcanany
                        </li>


                        <!-- Vouchers Menu -->
                        <li class="nav-item">
                            @canany(['chart.of.accounts.view', 'expense.voucher.view', 'receipts.voucher.view',
                                'journal.voucher.view', 'payment.voucher.view', 'income.voucher.view'])
                                <a href="#" class="nav-link">
                                    <i class="menu_icon fas fa-clipboard-list"></i>
                                    <span class="menu-title">Vouchers</span>
                                    <i class="menu-arrow"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('chart.of.accounts.view')
                                            <li><a href="{{ route('view_all') }}"><i class="fa-solid fa-money-bill-wave"></i>
                                                    Char Of Accounts</a></li>
                                        @endcan
                                        @can('expense.voucher.view')
                                            <li><a href="{{ route('all_expense_vochers') }}"><i
                                                        class="fa-solid fa-money-bill-wave"></i> Expense Voucher</a></li>
                                            <li><a href="{{ route('expense_categories.index') }}"><i
                                                        class="fa-solid fa-list-check"></i> Expense Categories</a></li>
                                        @endcan
                                        @can('receipts.voucher.view')
                                            <li><a href="{{ route('all_recepit_vochers') }}"><i
                                                        class="fa-solid fa-wallet"></i> Receipts Voucher</a></li>
                                        @endcan
                                        @can('journal.voucher.view')
                                            <li><a href="{{ route('vouchers.index', 'journal voucher') }}"><i
                                                        class="fa-solid fa-wallet"></i> Journal Voucher</a></li>
                                        @endcan
                                        @can('payment.voucher.view')
                                            <li><a href="{{ route('all_Payment_vochers') }}"><i
                                                        class="fa-solid fa-wallet"></i> Payment Voucher</a></li>
                                        @endcan
                                        @can('income.voucher.view')
                                            <li><a href="{{ route('vouchers.index', 'income voucher') }}"><i
                                                        class="fa-solid fa-wallet"></i> Income Voucher</a></li>
                                        @endcan
                                    </ul>
                                </div>
                            @endcanany
                        </li>
                        <li class="nav-item">
                            @canany(['item.stock.report.view', 'purchase.report.view', 'sale.report.view',
                                'customer.ledger.view', 'vendor.ledger.view', 'inventory.onhand.view', 'profit.loss.report.view',
                                'recovery.report.view', 'payable.report.view', 'parties.balance.report.view', 'aging.report.view', 'balance.sheet.report.view', 'executive.report.view'])
                                <a href="#" class="nav-link">
                                    <i class="menu_icon fas fa-clipboard-list"></i>
                                    <span class="menu-title">Reports</span>
                                    <i class="menu-arrow"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('executive.report.view')
                                            <li><a href="{{ route('report.executive') }}"><i class="fa-solid fa-crown text-warning"></i>
                                                    Executive Report</a></li>
                                        @endcan
                                        @can('item.stock.report.view')
                                            <li><a href="{{ route('report.item_stock') }}"><i class="fa-solid fa-users"></i>
                                                    Item Stock Report</a></li>
                                        @endcan
                                        @can('purchase.report.view')
                                            <li><a href="{{ route('report.purchase') }}"><i class="fa-solid fa-users"></i>
                                                    Purchase Report</a></li>
                                        @endcan
                                        @can('sale.report.view')
                                            <li><a href="{{ route('report.sale') }}"><i class="fa-solid fa-users"></i> Sale
                                                    Report</a></li>
                                            <li><a href="{{ route('report.sale_calendar') }}"><i class="fa-solid fa-calendar-days"></i> Sale Calendar Report</a></li>
                                            <li><a href="{{ route('report.product_sale_customer_wise') }}"><i class="fa-solid fa-users-between-lines"></i> Product Sale (Customer Wise)</a></li>
                                        @endcan
                                        @can('customer.ledger.view')
                                            <li><a href="{{ route('report.customer.ledger') }}"><i
                                                        class="fa-solid fa-book"></i> Customer Ledger</a></li>
                                        @endcan

                                        @can('vendor.ledger.view')
                                            <li><a href="{{ route('report.vendor.ledger') }}"><i
                                                        class="fa-solid fa-truck"></i> Vendor Ledger</a></li>
                                        @endcan


                                        @can('inventory.onhand.view')
                                            <li><a href="{{ route('reports.onhand') }}"><i class="fas fa-warehouse"></i>
                                                    Inventory On-Hand</a></li>
                                        @endcan
                                        
                                        @can('profit.loss.report.view')
                                            <li><a href="{{ route('report.profit_loss') }}"><i class="fa-solid fa-chart-line"></i>
                                                    Profit & Loss</a></li>
                                        @endcan
                                        
                                        @can('recovery.report.view')
                                            <li><a href="{{ route('report.recovery') }}"><i class="fa-solid fa-file-invoice-dollar"></i>
                                                    Recovery Report</a></li>
                                        @endcan

                                        @can('payable.report.view')
                                            <li><a href="{{ route('report.payable') }}"><i class="fa-solid fa-money-bill-wave"></i>
                                                    Payable Report</a></li>
                                        @endcan

                                        @can('parties.balance.report.view')
                                            <li><a href="{{ route('report.parties_balance') }}"><i class="fa-solid fa-users"></i>
                                                    Parties Balances</a></li>
                                        @endcan

                                        @can('aging.report.view')
                                            <li><a href="{{ route('report.aging') }}"><i class="fa-solid fa-hourglass-half"></i>
                                                    Aging Report</a></li>
                                        @endcan

                                        @can('balance.sheet.report.view')
                                            <li><a href="{{ route('report.balance_sheet') }}"><i class="fa-solid fa-scale-balanced"></i>
                                                    Balance Sheet</a></li>
                                        @endcan
                                    </ul>
                                </div>
                            @endcanany
                        </li>
                        
                        <!-- Cashbook / Checkbook -->
                        @can('checkbook.view')
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="menu_icon fas fa-wallet"></i>
                                <span class="menu-title">Cashbook</span>
                                <i class="menu-arrow"></i>
                            </a>
                            <div class="submenu">
                                <ul class="submenu-item">
                                    <li><a href="{{ route('checkbook.index') }}"><i class="fas fa-lock"></i> Day Closings</a></li>
                                    <li><a href="{{ route('checkbook.transactions') }}"><i class="fas fa-history"></i> Cashbook History</a></li>
                                </ul>
                            </div>
                        </li>
                        @endcan

                        <!-- HR Management Menu -->
                        @if (config('features.hr_management'))
                        <li class="nav-item">
                            @canany(['hr.departments.view', 'hr.designations.view', 'hr.employees.view',
                                'hr.attendance.view', 'hr.payroll.view', 'hr.leaves.view', 'hr.salary.structure.view',
                                'hr.shifts.view', 'hr.holidays.view', 'hr.loans.view', 'hr.biometric.devices.view'])
                                <a href="#" class="nav-link">
                                    <i class="menu_icon fas fa-users-cog"></i>
                                    <span class="menu-title">HR Management</span>
                                    <i class="menu-arrow"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('hr.departments.view')
                                            <li><a href="{{ route('hr.departments.index') }}"><i
                                                        class="fa-solid fa-building"></i> Departments</a></li>
                                        @endcan
                                        @can('hr.designations.view')
                                            <li><a href="{{ route('hr.designations.index') }}"><i
                                                        class="fa-solid fa-id-badge"></i> Designations</a></li>
                                        @endcan
                                        @can('hr.employees.view')
                                            <li><a href="{{ route('hr.employees.index') }}"><i
                                                        class="fa-solid fa-user-tie"></i> Employees</a></li>
                                        @endcan
                                        @can('hr.attendance.view')
                                            <li><a href="{{ route('hr.attendance.index') }}"><i
                                                        class="fa-solid fa-clock"></i> Attendance</a></li>
                                        @endcan
                                        @can('hr.payroll.view')
                                            <li><a href="{{ route('hr.payroll.index') }}"><i
                                                        class="fa-solid fa-money-check-alt"></i> Payroll</a></li>
                                        @endcan
                                        @can('hr.leaves.view')
                                            <li><a href="{{ route('hr.leaves.index') }}"><i
                                                        class="fa-solid fa-calendar-minus"></i> Leaves</a></li>
                                        @endcan
                                        @can('hr.salary.structure.view')
                                            <li><a href="{{ route('hr.salary-structure.index') }}"><i
                                                        class="fa-solid fa-coins"></i> Salary Structure</a></li>
                                        @endcan
                                        @can('hr.shifts.view')
                                            <li><a href="{{ route('hr.shifts.index') }}"><i class="fa-solid fa-clock"></i>
                                                    Shifts</a></li>
                                        @endcan
                                        @can('hr.holidays.view')
                                            <li><a href="{{ route('hr.holidays.index') }}"><i
                                                        class="fa-solid fa-calendar-alt"></i> Holidays</a></li>
                                        @endcan
                                        @can('hr.loans.view')
                                            <li><a href="{{ route('hr.loans.index') }}"><i
                                                        class="fa-solid fa-hand-holding-dollar"></i> Loans</a></li>
                                        @endcan
                                        @can('hr.biometric.devices.view')
                                            <li><a href="{{ route('hr.biometric-devices.index') }}"><i
                                                        class="fa-solid fa-fingerprint"></i> Biometric Devices</a></li>
                                        @endcan
                                    </ul>
                                </div>
                            @endcanany
                        </li>
                        @endif
                        <!-- User Management Menu -->
                        <li class="nav-item">
                            @canany(['users.view', 'roles.view', 'permissions.view', 'branches.view'])
                                <a href="#" class="nav-link">
                                    <i class="menu_icon fas fa-clipboard-list"></i>
                                    <span class="menu-title">User Management</span>
                                    <i class="menu-arrow"></i>
                                </a>
                                <div class="submenu">
                                    <ul class="submenu-item">
                                        @can('users.view')
                                            <li><a href="{{ route('users.index') }}"><i class="fa-solid fa-users"></i>
                                                    Users</a></li>
                                        @endcan
                                        @can('roles.view')
                                            <li><a href="{{ route('roles.index') }}"><i class="fa-solid fa-user-lock"></i>
                                                    Roles</a></li>
                                        @endcan
                                        @can('permissions.view')
                                            <li><a href="{{ route('permissions.index') }}"><i
                                                        class="fa-solid fa-user-lock"></i> Permissions</a></li>
                                        @endcan
                                        
                                    </ul>
                                </div>
                            @endcanany
                        </li>
                        @endif

                        <!-- Mobile User Profile & Direct Logout -->
                        @if (auth()->check())
                            <li class="nav-item d-lg-none mt-3 pt-2 border-top" style="border-color: #e2e8f0 !important;">
                                <div class="px-3 py-2 bg-light rounded d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700;">
                                            {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="d-block text-dark font-weight-bold" style="font-size: 13px;">{{ Auth::user()->name }}</span>
                                            <small class="text-muted" style="font-size: 11px;">{{ Auth::user()->email }}</small>
                                        </div>
                                    </div>
                                </div>
                                <a href="{{ route('license.status') }}" class="btn btn-outline-primary btn-block font-weight-bold d-flex align-items-center justify-content-center py-2 mb-2" style="border-radius: 8px; font-size: 13px; gap: 6px;">
                                    <i class="fas fa-id-card"></i> License &amp; Update
                                </a>
                                <form method="POST" action="{{ route('logout') }}" class="px-2">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-block font-weight-bold d-flex align-items-center justify-content-center py-2" style="border-radius: 8px; font-size: 13px; gap: 6px;">
                                        <i class="fas fa-power-off"></i> Logout Account
                                    </button>
                                </form>
                            </li>
                        @endif

                    </ul>
                </div>
            </div>
        </nav>

        {{-- Off-Canvas Mobile Navigation Drawer --}}
        @include('admin_panel.layout.mobile_sidebar')

        {{-- Global Mobile Bottom App Navigation Bar (< 992px) --}}
        @if(auth()->check())
        <nav id="globalMobileBottomNav" aria-label="Mobile Bottom Navigation">
            @canany(['dashboard.view', 'home.view'])
                <a href="{{ url('/home') }}" class="g-bnav-item {{ request()->is('home*') || request()->is('dashboard*') ? 'active' : '' }}">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            @endcanany

            @if(!empty($is_restaurant_branch))
                <a href="{{ route('restaurant.running_orders') }}" class="g-bnav-item {{ request()->is('restaurant/running-orders*') ? 'active' : '' }}">
                    <i class="fas fa-clock"></i>
                    <span>Running</span>
                </a>
                <a href="{{ route('pos.index') }}" class="g-bnav-item g-bnav-pos {{ request()->is('pos*') || request()->is('restaurant/pos*') ? 'active' : '' }}">
                    <div class="g-bnav-pos-pill"><i class="fas fa-cash-register"></i></div>
                    <span>POS</span>
                </a>
                <a href="{{ url('sale') }}" class="g-bnav-item {{ request()->is('sale*') ? 'active' : '' }}">
                    <i class="fas fa-receipt"></i>
                    <span>Orders</span>
                </a>
            @else
                @canany(['sales.view', 'sales.view_own'])
                    <a href="{{ url('sale') }}" class="g-bnav-item {{ request()->is('sale*') ? 'active' : '' }}">
                        <i class="fas fa-receipt"></i>
                        <span>Sales</span>
                    </a>
                @endcanany
                @can('sales.create')
                    <a href="{{ route('pos.index') }}" class="g-bnav-item g-bnav-pos {{ request()->is('pos*') ? 'active' : '' }}">
                        <div class="g-bnav-pos-pill"><i class="fas fa-cash-register"></i></div>
                        <span>POS</span>
                    </a>
                @endcan
                @can('products.view')
                    <a href="{{ url('product-catalog') }}" class="g-bnav-item {{ request()->is('product-catalog*') ? 'active' : '' }}">
                        <i class="fas fa-boxes"></i>
                        <span>Products</span>
                    </a>
                @endcan
            @endif

            <button type="button" class="g-bnav-item" onclick="document.getElementById('openMobileDrawerBtn')?.click()">
                <i class="fas fa-bars"></i>
                <span>Menu</span>
            </button>
        </nav>
        @endif

        <div class="app-page-body">
            @include('license.banner')
            @yield('content')
        </div>

        <footer>
            <div class="footer-area">
                <p>&copy; Copyright 2026. All right reserved.  </p>
            </div>
        </footer>
    </div>
    <!-- Jquery Js -->
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <!-- bootstrap 4 js -->
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
    {{-- Unused plugin JS removed for faster page load (owl, metis, slimscroll, slicknav,
         amcharts/world maps, morris, Chart.bundle, c3/d3, duplicate dataTables, sparkline).
         Charts are loaded only on pages that need them. --}}

    <!-- Data Table js (minified only) -->
    <script src="{{ asset('assets/vendors/data-table/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/data-table/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/data-table/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/data-table/js/responsive.bootstrap.min.js') }}"></script>

    <!-- Home Script (DataTable bootstrap + misc helpers) -->
    <script src="{{ asset('assets/js/home.js') }}"></script>

    <!-- Main Js -->
    <script src="{{ asset('assets/js/main.js') }}"></script>

     {{-- Select2 JS - Local --}}
    <script src="{{ asset('assets/vendors/select2/js/select2.min.js') }}"></script>

    {{-- SweetAlert2 JS - Local (all.min.js includes CSS+JS bundled) --}}
    <script src="{{ asset('assets/vendors/sweetalert2/js/sweetalert2.all.min.js') }}"></script>

    {{-- Custom Helper Functions (myAjax, showAlert, etc.) --}}
    <script src="{{ asset('assets/js/mycode.js') }}"></script>

    <!-- Global Delete Function -->
    <script>
        function logoutAndDeleteFunction(button) {
            var url = button.getAttribute('data-url');
            var msg = button.getAttribute('data-msg') || "Are you sure you want to delete this?";
            Swal.fire({
                title: 'Are you sure?',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }
    </script>

    @yield('js')

    <!-- Global SweetAlert Toast/Popup -->
    <script>
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: "{{ session('success') }}",
                timer: 3000,
                showConfirmButton: false
            });
        @endif

        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: "{{ session('error') }}",
            });
        @endif
    </script>

    {{-- Anti-Ghost Mode: Disconnect BrowserSync to stop cross-tab navigation sync --}}
    <script>
        if (window.___browserSync___) {
            console.log('BrowserSync detected. Disconnecting socket to stop Ghost Mode sync.');
            window.___browserSync___.socket.disconnect();
        }
    </script>

    {{-- ✅ ANTI-FREEZE FIX: Remove stuck Bootstrap modal backdrops & overlays --}}
    <script>
        (function () {
            // Run cleanup on every page load
            function clearStuckOverlays() {
                // Remove stuck Bootstrap modal-backdrop divs
                document.querySelectorAll('.modal-backdrop').forEach(function (el) {
                    el.remove();
                });
                // Remove 'modal-open' class on body that prevents scrolling
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';

                // Remove any stuck open dropdowns
                document.querySelectorAll('.dropdown-menu.show').forEach(function (el) {
                    el.classList.remove('show');
                });
                document.querySelectorAll('.show[data-toggle="dropdown"]').forEach(function (el) {
                    el.classList.remove('show');
                });
            }

            // Run on page load
            clearStuckOverlays();

            // ✅ Bootstrap 5 -> Bootstrap 4 Modal Compatibility Bridge
            // Ensures buttons using data-bs-dismiss="modal" or data-bs-toggle="modal" work in BS4
            document.addEventListener('click', function (e) {
                var dismissBtn = e.target.closest('[data-bs-dismiss="modal"]');
                if (dismissBtn && !dismissBtn.hasAttribute('data-dismiss')) {
                    var modal = dismissBtn.closest('.modal');
                    if (modal && window.jQuery) {
                        window.jQuery(modal).modal('hide');
                    }
                }

                var toggleBtn = e.target.closest('[data-bs-toggle="modal"]');
                if (toggleBtn && !toggleBtn.hasAttribute('data-toggle')) {
                    var targetSelector = toggleBtn.getAttribute('data-bs-target') || toggleBtn.getAttribute('data-target');
                    if (targetSelector && window.jQuery) {
                        window.jQuery(targetSelector).modal('show');
                    }
                }
            });

            // Emergency: Press Escape key to clear all stuck overlays/modals
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    clearStuckOverlays();
                    // Also close any open Bootstrap modals
                    document.querySelectorAll('.modal.show').forEach(function (modal) {
                        $(modal).modal('hide');
                    });
                }
            });

            // Auto-detect freeze: if a click occurs on body/backdrop with no active modal, clear stuck overlays
            document.body.addEventListener('click', function (e) {
                var openModals = document.querySelectorAll('.modal.show');
                if (openModals.length === 0) {
                    if (e.target === document.body || e.target.classList.contains('modal-backdrop')) {
                        clearStuckOverlays();
                    }
                }
            });

            // Run cleanup every 30 seconds as a safety net
            setInterval(function () {
                // Only clean if a backdrop exists but no modal is visible
                var backdrops = document.querySelectorAll('.modal-backdrop');
                var openModals = document.querySelectorAll('.modal.show');
                if (backdrops.length > 0 && openModals.length === 0) {
                    clearStuckOverlays();
                }
            }, 30000);

            // Fix for Navigation links with href="#" causing page jumps and potential layout freezes
            document.querySelectorAll('.nav-link[href="#"]').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault(); // Prevent URL hash and page jump
                });
            });

            // Prevent clicks inside the submenu from bubbling up and instantly closing the menu (Touch/Mobile fix)
            document.querySelectorAll('.submenu').forEach(function(submenu) {
                submenu.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            });

            // Restaurant POS Navigation Submenu Grace Period & Click Toggle Handler
            (function() {
                var restaurantNavItems = document.querySelectorAll('.restaurant-page-nav > .nav-item');
                restaurantNavItems.forEach(function(item) {
                    var submenu = item.querySelector('.submenu');
                    if (!submenu) return;

                    var timer = null;

                    // Hover with 350ms grace period so dropdown doesn't suddenly vanish
                    item.addEventListener('mouseenter', function() {
                        if (timer) {
                            clearTimeout(timer);
                            timer = null;
                        }
                        restaurantNavItems.forEach(function(other) {
                            if (other !== item) other.classList.remove('menu-open', 'show-submenu');
                        });
                        item.classList.add('menu-open');
                    });

                    item.addEventListener('mouseleave', function() {
                        timer = setTimeout(function() {
                            item.classList.remove('menu-open', 'show-submenu');
                        }, 350);
                    });

                    // Click toggle support (both mouse click & touch)
                    var navLink = item.querySelector('> .nav-link');
                    if (navLink) {
                        navLink.addEventListener('click', function(e) {
                            var isOpen = item.classList.contains('menu-open') || item.classList.contains('show-submenu');
                            if (e.target.closest('.menu-arrow') || navLink.getAttribute('href') === 'javascript:void(0);' || !navLink.getAttribute('href') || navLink.getAttribute('href') === '#') {
                                e.preventDefault();
                                e.stopPropagation();
                                restaurantNavItems.forEach(function(other) {
                                    other.classList.remove('menu-open', 'show-submenu');
                                });
                                if (!isOpen) {
                                    item.classList.add('menu-open');
                                }
                            }
                        });
                    }
                });

                // Close menus when clicking outside
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.restaurant-page-nav > .nav-item')) {
                        restaurantNavItems.forEach(function(item) {
                            item.classList.remove('menu-open', 'show-submenu');
                        });
                    }
                });
            })();
            
            // Failsafe: Remove any rogue overlay class on body immediately
            document.body.classList.remove('modal-open', 'sidebar_collapsed');
        })();
    </script>
    
    {{-- CSS Failsafe to ensure no invisible layer blocks the screen --}}
    <style>
        body.modal-open { padding-right: 0 !important; overflow: auto !important; }
        .modal-backdrop.fade:not(.show) { display: none !important; pointer-events: none; }
        /* FIX: Do NOT disable pointer-events on swal2-container — it blocks button clicks */
        /* Only hide container when truly not visible (swal2-hide means it's animating out) */
        .swal2-container.swal2-hide { pointer-events: none !important; }
        /* Ensure SweetAlert2 is always on top */
        .swal2-container { z-index: 99999 !important; }
    </style>

    {{-- Flatpickr JS --}}
    
    <script src="/assets/js/flatpickr.js"></script>
    <!-- <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script> -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr('.datepicker-custom', {
                dateFormat: "Y-m-d", // The value submitted to the server
                altInput: true,      // Show a secondary visually formatted input
                altFormat: "d/m/Y",  // Day/Month/Year
                allowInput: true     // Allow typing
            });
        });
    </script>

        <!-- =========================================================================
         OFF-CANVAS MOBILE DRAWER INTERACTIVE CONTROLLER
         ========================================================================= -->
    <script>
        $(document).ready(function() {
            var $drawer = $('#mobileOffCanvasSidebar');
            var $backdrop = $('#mobileNavBackdrop');

            function openMobileDrawer() {
                $drawer.addClass('is-open');
                $backdrop.addClass('is-open');
                $('body').addClass('mobile-drawer-open');
            }

            function closeMobileDrawer() {
                $drawer.removeClass('is-open');
                $backdrop.removeClass('is-open');
                $('body').removeClass('mobile-drawer-open');
            }

            // Open trigger
            $(document).on('click', '#openMobileDrawerBtn', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openMobileDrawer();
            });

            // Close triggers
            $(document).on('click', '#closeMobileDrawerBtn, #mobileNavBackdrop', function(e) {
                e.preventDefault();
                closeMobileDrawer();
            });

            // Auto-close on link click (if navigating)
            $(document).on('click', '.m-drawer-body a', function() {
                closeMobileDrawer();
            });

            // Close on Escape key
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $drawer.hasClass('is-open')) {
                    closeMobileDrawer();
                }
            });

            // Accordion toggle handler
            $(document).on('click', '.m-nav-group-header', function(e) {
                e.preventDefault();
                var targetId = $(this).data('target');
                var $target = $(targetId);
                var $chevron = $(this).find('.m-chevron');

                if ($target.length) {
                    $target.collapse('toggle');
                    $chevron.toggleClass('rotate');
                }
            });

            // Instant menu search inside drawer
            $('#mDrawerMenuSearch').on('input keyup', function() {
                var query = $(this).val().toLowerCase().trim();

                if (query.length === 0) {
                    $('.m-nav-item').show();
                    $('.m-submenu li').show();
                    return;
                }

                $('.m-nav-item').each(function() {
                    var $item = $(this);
                    if ($item.hasClass('m-nav-group')) {
                        var $subLinks = $item.find('.m-submenu li');
                        var matchedSub = 0;

                        $subLinks.each(function() {
                            var linkText = $(this).text().toLowerCase();
                            if (linkText.indexOf(query) !== -1) {
                                $(this).show();
                                matchedSub++;
                            } else {
                                $(this).hide();
                            }
                        });

                        var groupTitle = $item.find('.m-nav-text').text().toLowerCase();
                        if (matchedSub > 0 || groupTitle.indexOf(query) !== -1) {
                            $item.show();
                            $item.find('.m-submenu').collapse('show');
                            $item.find('.m-chevron').addClass('rotate');
                        } else {
                            $item.hide();
                        }
                    } else {
                        var text = $item.text().toLowerCase();
                        if (text.indexOf(query) !== -1) {
                            $item.show();
                        } else {
                            $item.hide();
                        }
                    }
                });
            });
        });
    </script>
    <script src="{{ asset('assets/js/mobile-responsive.js') }}?v=20261217"></script>
    <script>
        // Local desktop app must stay fully usable without internet.
        // Remove any previously installed service worker / page cache that forced read-only offline mode.
        (function () {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function (registrations) {
                    registrations.forEach(function (registration) { registration.unregister(); });
                }).catch(function () {});
            }
            if ('caches' in window) {
                caches.keys().then(function (keys) {
                    keys.forEach(function (key) { caches.delete(key); });
                }).catch(function () {});
            }
        })();
    </script>
    @auth
    <script>
        (function () {
            var syncBtn = document.getElementById('btnSyncCloudNavbar');
            if (!syncBtn) return;
            var defaultHtml = syncBtn.innerHTML;
            syncBtn.addEventListener('click', function () {
                syncBtn.disabled = true;
                syncBtn.innerHTML = '<i class="fas fa-sync-alt fa-spin" style="color: #818cf8; font-size: 13.5px;"></i> <span class="d-none d-sm-inline">Syncing...</span>';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'Syncing Cloud...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
                }
                var csrf = document.querySelector('meta[name="csrf-token"]');
                fetch('{{ route('admin.sync_to_cloud') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : '{{ csrf_token() }}'
                    }
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    syncBtn.disabled = false;
                    syncBtn.innerHTML = defaultHtml;
                    if (d && d.status === 'success') {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: 'Sync Successful', text: d.message, confirmButtonColor: '#6366f1' })
                                .then(function () { location.reload(); });
                        } else {
                            alert(d.message || 'Sync Successful');
                            location.reload();
                        }
                    } else {
                        var errMsg = (d && d.message) ? d.message : 'Error occurred.';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Sync Failed', text: errMsg, confirmButtonColor: '#6366f1' });
                        } else {
                            alert('Sync Failed: ' + errMsg);
                        }
                    }
                })
                .catch(function () {
                    syncBtn.disabled = false;
                    syncBtn.innerHTML = defaultHtml;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Connection Error', text: 'Could not reach cloud server.', confirmButtonColor: '#6366f1' });
                    } else {
                        alert('Connection Error: Could not reach cloud server.');
                    }
                });
            });
        })();
    </script>
    @can('sync.pull')
    <script>
        // Automatically pull Live catalog/customer/RBAC changes on page open,
        // network reconnect and a periodic timer. Manual Pull remains a fallback.
        (function () {
            var autoPullUrl = '{{ route('admin.auto_pull_from_cloud') }}';
            var inFlight = false;
            var initialLoadDone = false;
            var reloadGuardKey = 'gupshup_auto_pull_reloaded_at';

            function csrfToken() {
                var meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '{{ csrf_token() }}';
            }

            function notifyUpdated() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Live data updated. Refresh to see latest menu.',
                        showConfirmButton: false,
                        timer: 4500
                    });
                }
            }

            function shouldReloadAfterInitialPull() {
                try {
                    var last = parseInt(sessionStorage.getItem(reloadGuardKey) || '0', 10);
                    if (Date.now() - last < 30000) return false;
                    sessionStorage.setItem(reloadGuardKey, String(Date.now()));
                    return true;
                } catch (e) {
                    return true;
                }
            }

            function runAutoPull(isInitial) {
                if (inFlight || !navigator.onLine) return;
                inFlight = true;
                fetch(autoPullUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken()
                    },
                    cache: 'no-store',
                    body: '{}'
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.status === 'success' && d.changed) {
                        if (isInitial && shouldReloadAfterInitialPull()) {
                            location.reload();
                        } else {
                            notifyUpdated();
                        }
                    }
                })
                .catch(function () {})
                .finally(function () {
                    inFlight = false;
                    initialLoadDone = true;
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                runAutoPull(true);
            });
            window.addEventListener('online', function () {
                runAutoPull(false);
            });
            setInterval(function () {
                if (initialLoadDone) runAutoPull(false);
            }, 120000);
        })();
    </script>
    @endcan
    @endauth
    @stack('scripts')
</body>

</html>
