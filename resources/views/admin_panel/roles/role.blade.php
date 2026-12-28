@extends('admin_panel.layout.app')
@section('content')

    <style>
        :root {
            --role-primary: #6366f1;
            --role-success: #22c55e;
            --role-warning: #f59e0b;
            --role-danger: #ef4444;
            --role-bg: #f8fafc;
            --role-card: #ffffff;
            --role-border: #e2e8f0;
            --role-text: #1e293b;
            --role-muted: #64748b;
        }

        .roles-container {
            background: var(--role-bg);
            min-height: 100vh;
            padding: 24px 0;
        }

        .page-header {
            margin-bottom: 28px;
        }

        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--role-text);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: var(--role-primary);
        }

        .page-subtitle {
            color: var(--role-muted);
            font-size: 0.9rem;
            margin-top: 4px;
        }

        /* Stats Cards */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--role-card);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--role-border);
            transition: all 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 12px;
        }

        .stat-card.primary .stat-icon {
            background: #eef2ff;
            color: var(--role-primary);
        }

        .stat-card.success .stat-icon {
            background: #dcfce7;
            color: var(--role-success);
        }

        .stat-card.warning .stat-icon {
            background: #fef3c7;
            color: var(--role-warning);
        }

        .stat-card.danger .stat-icon {
            background: #fee2e2;
            color: var(--role-danger);
        }

        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--role-text);
        }

        .stat-card .stat-label {
            font-size: 0.8rem;
            color: var(--role-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Roles Card Container */
        .roles-card {
            background: var(--role-card);
            border-radius: 16px;
            border: 1px solid var(--role-border);
            overflow: hidden;
        }

        .roles-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--role-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .roles-header-left {
            display: flex;
            align-items: center;
            gap: 16px;
            flex: 1;
        }

        .search-box {
            position: relative;
            max-width: 320px;
            flex: 1;
        }

        .search-box input {
            width: 100%;
            padding: 10px 16px 10px 42px;
            border: 1px solid var(--role-border);
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--role-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--role-muted);
        }

        .btn-create-role {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-create-role:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            color: white;
        }

        /* Role Cards */
        .roles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 20px;
            padding: 24px;
        }

        .role-card {
            background: var(--role-card);
            border: 1px solid var(--role-border);
            border-radius: 14px;
            padding: 20px;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }

        .role-card:hover {
            border-color: var(--role-primary);
            box-shadow: 0 8px 24px rgba(99, 102, 241, 0.12);
            transform: translateY(-2px);
        }

        .role-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .role-avatar {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
        }

        .role-info {
            flex: 1;
            margin-left: 14px;
        }

        .role-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--role-text);
            margin: 0;
        }

        .role-meta {
            font-size: 0.8rem;
            color: var(--role-muted);
            margin-top: 2px;
        }

        .role-actions {
            display: flex;
            gap: 6px;
        }

        .role-actions .btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            transition: all 0.2s;
        }

        .role-actions .btn-edit-perm {
            background: #eef2ff;
            color: var(--role-primary);
            border: none;
        }

        .role-actions .btn-edit-perm:hover {
            background: var(--role-primary);
            color: white;
        }

        .role-actions .btn-edit {
            background: #fef3c7;
            color: var(--role-warning);
            border: none;
        }

        .role-actions .btn-edit:hover {
            background: var(--role-warning);
            color: white;
        }

        .role-actions .btn-delete {
            background: #fee2e2;
            color: var(--role-danger);
            border: none;
        }

        .role-actions .btn-delete:hover {
            background: var(--role-danger);
            color: white;
        }

        /* Permission Tags */
        .permissions-section {
            margin-top: 14px;
        }

        .permissions-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--role-muted);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .permission-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .permission-tag {
            background: #f1f5f9;
            color: var(--role-text);
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 500;
            border: 1px solid var(--role-border);
        }

        .permission-tag.more {
            background: var(--role-primary);
            color: white;
            border: none;
            cursor: pointer;
        }

        /* Permission count badge */
        .perm-count-badge {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Modal Improvements */
        .modal-content {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .modal-header.gradient {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            padding: 24px 28px;
            border: none;
        }

        .modal-header.gradient .modal-title {
            font-weight: 700;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-header.gradient .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .modal-header.gradient .btn-close:hover {
            opacity: 1;
        }

        .modal-body {
            padding: 28px;
            background: #ffffff;
        }

        /* Form Styling */
        .form-group-modern {
            margin-bottom: 24px;
        }

        .form-group-modern .form-label {
            font-weight: 600;
            color: var(--role-text);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .form-group-modern .form-label i {
            color: var(--role-primary);
            font-size: 0.9rem;
        }

        .form-group-modern .form-control {
            border: 2px solid var(--role-border);
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 1rem;
            transition: all 0.2s ease;
            background: #f8fafc;
        }

        .form-group-modern .form-control:focus {
            border-color: var(--role-primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            background: #ffffff;
        }

        .form-group-modern .form-control::placeholder {
            color: #94a3b8;
        }

        .form-group-modern .form-hint {
            font-size: 0.85rem;
            color: var(--role-muted);
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-group-modern .form-hint i {
            font-size: 0.8rem;
        }

        .modal-footer-modern {
            padding: 20px 28px;
            background: #f8fafc;
            border-top: 1px solid var(--role-border);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-cancel {
            background: #f1f5f9;
            color: var(--role-text);
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-cancel:hover {
            background: #e2e8f0;
            color: var(--role-text);
        }

        .btn-save {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
            color: white;
        }

        .btn-save:active {
            transform: translateY(0);
        }

        /* Permission Controls Bar */
        .perm-controls-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
            padding: 16px 20px;
            background: white;
            border-radius: 14px;
            border: 1px solid var(--role-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .perm-search-wrapper {
            flex: 1;
            max-width: 400px;
        }

        .perm-search-box {
            position: relative;
            width: 100%;
        }

        .perm-search-box i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--role-muted);
            font-size: 0.9rem;
        }

        .perm-search-box input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border: 2px solid var(--role-border);
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            background: #f8fafc;
        }

        .perm-search-box input:focus {
            outline: none;
            border-color: var(--role-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .perm-search-box input::placeholder {
            color: #94a3b8;
        }

        .perm-actions-wrapper {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .select-all-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 10px 16px;
            background: #f1f5f9;
            border-radius: 10px;
            transition: all 0.2s;
            margin: 0;
        }

        .select-all-toggle:hover {
            background: #e2e8f0;
        }

        .select-all-toggle input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--role-primary);
            cursor: pointer;
        }

        .select-all-toggle .toggle-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--role-text);
        }

        .selected-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .selected-badge i {
            font-size: 0.9rem;
        }

        /* Permission Modal Enhancements (Multi-column Module Boxes Grid) */
        #permissionGroupsContainer {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 14px;
            align-items: start;
        }

        .permission-group {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--role-border);
            margin-bottom: 0;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        .permission-group-header {
            background: #f8fafc;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--role-border);
        }

        .permission-group-header .module-name {
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--role-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .permission-group-header .module-name .module-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .permission-group-body {
            padding: 10px 12px;
            max-height: 280px;
            overflow-y: auto;
        }

        .perm-item {
            display: flex;
            align-items: center;
            padding: 6px 8px;
            border-radius: 7px;
            transition: all 0.15s;
            margin-bottom: 4px;
            font-size: 0.78rem;
        }

        .perm-item:hover {
            background: #f1f5f9;
        }

        .perm-item.checked {
            background: #eef2ff;
            border-left: 3px solid var(--role-primary);
        }

        /* Make entire item clickable */
        .perm-item label {
            cursor: pointer;
            flex: 1;
            padding: 8px 0;
            /* Increase hit area */
        }

        .perm-item-wrapper {
            cursor: pointer;
        }

        .perm-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-right: 12px;
            accent-color: var(--role-primary);
        }

        .perm-item label {
            font-size: 0.9rem;
            color: var(--role-text);
            cursor: pointer;
            flex: 1;
        }

        .perm-action-badge {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 500;
        }

        .perm-action-badge.view {
            background: #dbeafe;
            color: #1e40af;
        }

        .perm-action-badge.view_own {
            background: #e0f2fe;
            color: #0369a1;
        }

        .perm-action-badge.create {
            background: #dcfce7;
            color: #166534;
        }

        .perm-action-badge.edit {
            background: #fef3c7;
            color: #92400e;
        }

        .perm-action-badge.delete {
            background: #fee2e2;
            color: #991b1b;
        }

        .perm-action-badge.approve {
            background: #f3e8ff;
            color: #7c3aed;
        }

        .perm-action-badge.mark {
            background: #ffedd5;
            color: #c2410c;
        }

        .perm-action-badge.print {
            background: #f3f4f6;
            color: #4b5563;
        }

        .perm-action-badge.export {
            background: #e0e7ff;
            color: #4338ca;
        }

        .perm-action-badge.other {
            background: #f1f5f9;
            color: #64748b;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--role-muted);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            color: #cbd5e1;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }

            .roles-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .stats-row {
                grid-template-columns: 1fr;
            }

            .roles-header {
                flex-direction: column;
                gap: 12px;
            }

            .search-box {
                max-width: 100%;
            }
        }
    </style>

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container">
                <!-- Page Header -->
                <div class="page-header d-flex justify-content-between align-items-start">
                    <div>
                        <h1 class="page-title"><i class="fa fa-user-shield"></i> Role Management</h1>
                        <p class="page-subtitle">Manage user roles and their permissions</p>
                    </div>
                    @can('roles.create')
                        <button type="button" class="btn btn-create-role" data-toggle="modal" data-target="#roleModal"
                            id="createRoleBtn">
                            <i class="fa fa-plus"></i> Create Role
                        </button>
                    @endcan
                </div>

                <!-- Stats Row -->
                <div class="stats-row">
                    <div class="stat-card primary">
                        <div class="stat-icon"><i class="fa fa-user-shield"></i></div>
                        <div class="stat-value">{{ $roles->count() }}</div>
                        <div class="stat-label">Total Roles</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="fa fa-key"></i></div>
                        <div class="stat-value">{{ $allPermissions->count() }}</div>
                        <div class="stat-label">Total Permissions</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon"><i class="fa fa-users"></i></div>
                        <div class="stat-value">{{ \App\Models\User::count() }}</div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-icon"><i class="fa fa-layer-group"></i></div>
                        <div class="stat-value">
                            {{ collect($allPermissions)->map(fn($p) => explode('.', $p->name)[0])->unique()->count() }}
                        </div>
                        <div class="stat-label">Modules</div>
                    </div>
                </div>

                <!-- Roles Card -->
                <div class="roles-card">
                    <div class="roles-header">
                        <div class="roles-header-left">
                            <div class="search-box">
                                <i class="fa fa-search"></i>
                                <input type="search" id="roleSearch" placeholder="Search roles or permissions...">
                            </div>
                            <div class="btn-group">
                                <button class="btn btn-outline-secondary btn-sm" id="exportRolesBtn"><i
                                        class="fa fa-download"></i></button>
                                <button class="btn btn-outline-secondary btn-sm" id="refreshBtn"><i
                                        class="fa fa-sync"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="roles-grid" id="rolesGrid">
                        @forelse($roles as $role)
                            <div class="role-card" data-role-id="{{ $role->id }}"
                                data-name="{{ strtolower($role->name) }}"
                                data-branch-id="{{ $role->branch_id ?? '' }}"
                                data-branch-type="{{ $role->branch?->type ?? 'global' }}"
                                data-branch-name="{{ $role->branch ? $role->branch->name . ' (' . ucfirst($role->branch->type) . ')' : 'Global (All Branches)' }}"
                                data-permissions="{{ json_encode($role->getPermissionNames()) }}">
                                <div class="role-card-header">
                                    <div class="d-flex align-items-center">
                                        <div class="role-avatar">{{ strtoupper(substr($role->name, 0, 2)) }}</div>
                                        <div class="role-info">
                                            <h4 class="role-name">{{ $role->name }}</h4>
                                            <div class="mb-1">
                                                @if($role->branch)
                                                    <span class="badge {{ $role->branch->type === 'restaurant' ? 'bg-danger text-white' : 'bg-primary text-white' }}" style="font-size: 11px; padding: 3px 8px; border-radius: 6px;">
                                                        <i class="fa {{ $role->branch->type === 'restaurant' ? 'fa-utensils' : 'fa-store' }}"></i> {{ $role->branch->name }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary text-white" style="font-size: 11px; padding: 3px 8px; border-radius: 6px;">
                                                        <i class="fa fa-globe"></i> Global Scope
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="role-meta">ID: {{ $role->id }} • Created
                                                {{ $role->created_at?->diffForHumans() ?? 'N/A' }}</div>
                                        </div>
                                    </div>
                                    <div class="role-actions">
                                        @can('roles.edit')
                                            <a href="{{ route('roles.permissions.edit', $role->id) }}" class="btn btn-edit-perm" title="Edit Permissions">
                                                <i class="fa fa-key"></i>
                                            </a>
                                            <button class="btn btn-edit edit-role-btn" title="Edit Role">
                                                <i class="fa fa-pen"></i>
                                            </button>
                                        @endcan
                                        @can('roles.delete')
                                            @if(strtolower(trim($role->name)) !== 'super admin')
                                                <button class="btn btn-delete delete-role-btn" data-id="{{ $role->id }}"
                                                    title="Delete Role">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </div>
                                <div class="permissions-section">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="permissions-label">Permissions</div>
                                        <span class="perm-count-badge">{{ $role->getPermissionNames()->count() }}
                                            permissions</span>
                                    </div>
                                    <div class="permission-tags">
                                        @foreach ($role->getPermissionNames()->take(5) as $perm)
                                            <span class="permission-tag">{{ $perm }}</span>
                                        @endforeach
                                        @if ($role->getPermissionNames()->count() > 5)
                                            <span
                                                class="permission-tag more">+{{ $role->getPermissionNames()->count() - 5 }}
                                                more</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state" style="grid-column: 1/-1;">
                                <i class="fa fa-user-shield"></i>
                                <p>No roles found. Create your first role!</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create/Edit Role Modal -->
    <div class="modal fade" id="roleModal" tabindex="-1" >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header gradient">
                    <h5 class="modal-title" id="roleModalTitle">
                        <i class="fa fa-user-shield"></i>
                        <span>Create New Role</span>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span >&times;</span>
                    </button>
                </div>
                <form id="roleForm" action="{{ route('roles.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="edit_id" id="roleEditId">

                    <div class="modal-body">
                        <div class="form-group-modern">
                            <label class="form-label">
                                <i class="fa fa-tag"></i>
                                Role Name
                            </label>
                            <input type="text" name="name" id="roleName" class="form-control"
                                placeholder="Enter role name (e.g., Manager, Cashier, Waiter)" required autocomplete="off">
                            <div class="form-hint">
                                <i class="fa fa-info-circle"></i>
                                Choose a descriptive name that reflects the role's purpose
                            </div>
                        </div>

                        @if(!empty($activeBranchId) && !empty($currentBranch))
                            <div class="form-group-modern">
                                <label class="form-label">
                                    <i class="fa fa-code-branch"></i>
                                    Branch Scope
                                </label>
                                <div class="p-3 rounded border bg-light d-flex align-items-center justify-content-between">
                                    <div>
                                        <strong><i class="fa {{ $currentBranch->type === 'restaurant' ? 'fa-utensils text-danger' : 'fa-store text-primary' }}"></i> {{ $currentBranch->name }}</strong>
                                        <span class="badge {{ $currentBranch->type === 'restaurant' ? 'bg-danger text-white' : 'bg-primary text-white' }} ms-2" style="font-size: 11px;">{{ ucfirst($currentBranch->type) }} Branch</span>
                                    </div>
                                    <small class="text-muted"><i class="fa fa-lock"></i> Auto-assigned to current branch</small>
                                </div>
                                <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                            </div>
                        @else
                            <div class="form-group-modern">
                                <label class="form-label">
                                    <i class="fa fa-code-branch"></i>
                                    Branch Scope
                                </label>
                                <select name="branch_id" id="roleBranchId" class="form-control" style="height: 48px;">
                                    <option value="">Global (All Branches / Head Office)</option>
                                    @foreach($branches ?? [] as $b)
                                        <option value="{{ $b->id }}" data-type="{{ $b->type }}">{{ $b->name }} ({{ ucfirst($b->type) }})</option>
                                    @endforeach
                                </select>
                                <div class="form-hint">
                                    <i class="fa fa-info-circle"></i>
                                    Select a specific branch or keep Global for all branches.
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer-modern">
                        <button type="button" class="btn btn-cancel" data-dismiss="modal">
                            <i class="fa fa-times me-2"></i>Cancel
                        </button>
                        </button>
                        <button type="submit" class="btn btn-save">
                            <i class="fa fa-check"></i>
                            <span>Save Role</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Permissions Modal -->
    <div class="modal fade" id="permissionModal" tabindex="-1" >
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header gradient">
                    <div class="d-flex flex-column">
                        <h5 class="modal-title">
                            <i class="fa fa-key"></i>
                            <span>Edit Permissions</span>
                        </h5>
                        <small class="text-white-50 mt-1" id="permRoleName">Role: Super Admin</small>
                    </div>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span >&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto; background: #f8fafc;">
                    <form id="permissionForm" action="{{ route('roles.update.permission') }}" method="POST">
                        @csrf
                        <input type="hidden" name="edit_id" id="permEditId">
                        <input type="hidden" name="name" id="permRoleNameInput">

                        <!-- Search and Controls -->
                        <div class="perm-controls-bar">
                            <div class="perm-search-wrapper">
                                <div class="perm-search-box">
                                    <i class="fa fa-search"></i>
                                    <input type="search" id="permSearch" placeholder="Search permissions...">
                                </div>
                            </div>
                            <div class="perm-actions-wrapper">
                                <label class="select-all-toggle">
                                    <input type="checkbox" id="selectAllPerms">
                                    <span class="toggle-label">Select All</span>
                                </label>
                                <span class="selected-badge" id="selectedCount">
                                    <i class="fa fa-check-circle"></i>
                                    <span>0 selected</span>
                                </span>
                            </div>
                        </div>

                        <!-- Permission Groups Container -->
                        <div id="permissionGroupsContainer">
                            <!-- Will be populated by JS -->
                        </div>
                    </form>
                </div>
                <div class="modal-footer-modern">
                    <button type="button" class="btn btn-cancel" data-dismiss="modal">
                        <i class="fa fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" form="permissionForm" class="btn btn-save">
                        <i class="fa fa-check"></i>
                        <span>Save Permissions</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script>
        const allPermissions = @json($allPermissions);

        $(document).ready(function() {
            // Fix ARIA focus warning on modal close
            $('.modal').on('hide.bs.modal', function () {
                if (document.activeElement) {
                    document.activeElement.blur();
                }
            });

            // Create Role Button
            $('#createRoleBtn').click(function() {
                $('#roleEditId').val('');
                $('#roleName').val('');
                $('#roleBranchId').val('');
                $('#roleModalTitle').html('<i class="fa fa-user-shield"></i><span>Create New Role</span>');
            });

            // Edit Role Button
            $(document).on('click', '.edit-role-btn', function() {
                var card = $(this).closest('.role-card');
                var id = card.data('role-id');
                var name = card.find('.role-name').text().trim();
                var branchId = card.data('branch-id') || '';

                $('#roleEditId').val(id);
                $('#roleName').val(name);
                $('#roleBranchId').val(branchId);
                $('#roleModalTitle').html('<i class="fa fa-pen"></i><span>Edit Role</span>');
                $('#roleModal').modal('show');
            });

            // Role Form Submit
            $('#roleForm').submit(function(e) {
                e.preventDefault();
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Success', response.message || response.success || 'Role saved successfully',
                                'success').then(() => location.reload());
                        } else if (response.errors) {
                            var errMessages = Object.values(response.errors).flat().join('<br>');
                            Swal.fire('Validation Error', errMessages, 'warning');
                        } else {
                            Swal.fire('Error', response.message || 'Something went wrong', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'Something went wrong', 'error');
                    }
                });
            });

            // Delete Role
            $(document).on('click', '.delete-role-btn', function() {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Delete Role?',
                    text: 'This action cannot be undone!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '{{ url('roles/delete') }}/' + id;
                    }
                });
            });

            // Edit Permissions Button
            $(document).on('click', '.edit-permission-btn', function() {
                var card = $(this).closest('.role-card');
                var id = card.data('role-id');
                var name = card.find('.role-name').text().trim();
                var rawBranchType = card.data('branch-type');
                var activeBranchType = '{{ $currentBranch?->type ?? "" }}';
                var branchType = (rawBranchType && rawBranchType !== 'global') ? rawBranchType : (activeBranchType || 'global');
                var branchName = card.data('branch-name') || (activeBranchType ? '{{ $currentBranch?->name ?? "Current Branch" }}' : 'Global');
                var assignedPerms = card.data('permissions') || [];

                $('#permEditId').val(id);
                $('#permRoleName').html('Role: <strong>' + name + '</strong> &nbsp;•&nbsp; <span class="badge ' + (branchType === 'restaurant' ? 'bg-danger text-white' : (branchType === 'mart' ? 'bg-primary text-white' : 'bg-secondary text-white')) + '" style="font-size: 11px; padding: 4px 10px;">' + branchName + '</span>');
                $('#permRoleNameInput').val(name);

                buildPermissionGroups(assignedPerms, branchType);
                $('#permissionModal').modal('show');
            });

            // Build Permission Groups UI
            function buildPermissionGroups(assignedPerms, branchType) {
                var container = $('#permissionGroupsContainer');
                container.empty();

                // Group permissions by module
                var groups = {};
                var moduleIcons = {
                    'dashboard': 'fa-tachometer-alt',
                    'hr': 'fa-users',
                    'users': 'fa-user',
                    'roles': 'fa-user-shield',
                    'permissions': 'fa-key',
                    'branches': 'fa-code-branch',
                    'settings': 'fa-cog',
                    'reports': 'fa-chart-bar',
                    'inventory': 'fa-boxes',
                    'sales': 'fa-shopping-cart',
                    'purchases': 'fa-cart-plus',
                    'vendors': 'fa-truck',
                    'vendor.payments': 'fa-hand-holding-usd',
                    'vendor.bilties': 'fa-file-invoice',
                    'customers': 'fa-user-tag',
                    'customer.payments': 'fa-money-bill-wave',
                    'customer.ledger': 'fa-file-invoice-dollar',
                    'payment.voucher': 'fa-wallet',
                    'receipts.voucher': 'fa-receipt',
                    'expense.voucher': 'fa-file-invoice',
                    'journal.voucher': 'fa-book',
                    'income.voucher': 'fa-coins',
                    'chart.of.accounts': 'fa-sitemap',
                    'restaurant.tables': 'fa-chair',
                    'restaurant.riders': 'fa-motorcycle',
                    'restaurant.deliveries': 'fa-shipping-fast',
                    'restaurant.kds': 'fa-fire-burner',
                    'restaurant.pos': 'fa-cash-register',
                    'inward.gatepass': 'fa-dolly',
                    'warehouse': 'fa-warehouse',
                    'warehouse.stock': 'fa-cubes',
                    'stock.transfer': 'fa-exchange-alt',
                    'stock.adjust': 'fa-sliders-h',
                    'web_orders': 'fa-globe',
                    'web_products': 'fa-box-open',
                    'coupons': 'fa-ticket-alt',
                    'website-settings': 'fa-sliders'
                };

                var martExclusiveModules = [
                    'inward.gatepass',
                    'vendor.bilties',
                    'warehouse',
                    'warehouse.stock',
                    'stock.transfer',
                    'stock.adjust',
                    'purchases',
                    'purchase.returns',
                    'purchase_pos',
                    'vendors',
                    'vendor.payments',
                    'subcategories',
                    'brands',
                    'units',
                    'zones',
                    'sales.officers',
                    'checkbook',
                    'bookings',
                    'receipts.voucher',
                    'journal.voucher',
                    'payment.voucher',
                    'income.voucher',
                    'branches',
                    'executive.report',
                    'item.stock.report',
                    'purchase.report',
                    'vendor.ledger',
                    'inventory.onhand',
                    'profit.loss.report',
                    'recovery.report',
                    'payable.report',
                    'parties.balance.report',
                    'aging.report',
                    'balance.sheet.report'
                ];

                // Map each page/module prefix into its own separate box
                function getBoxInfo(permName) {
                    var n = permName.toLowerCase().trim();
                    var parts = n.split('.');
                    var mod = parts.length > 1 ? parts.slice(0, -1).join('.') : 'general';

                    if (mod === 'dashboard' || mod === 'home') {
                        return { key: 'dashboard', title: 'Dashboard', icon: 'fa-tachometer-alt', order: 0 };
                    }

                    var pageBoxes = {
                        'restaurant.pos':           { title: 'POS Screen',              icon: 'fa-cash-register',       order: 1 },
                        'payments':                 { title: 'POS Payments & Refunds',  icon: 'fa-credit-card',         order: 2 },
                        'sales':                    { title: 'Sales / Sale Details',    icon: 'fa-shopping-cart',       order: 3 },
                        'sales.returns':            { title: 'Sale Returns',            icon: 'fa-undo',                order: 4 },

                        'restaurant.tables':        { title: 'Tables',                  icon: 'fa-chair',               order: 10 },
                        'restaurant.deliveries':    { title: 'Deliveries',              icon: 'fa-shipping-fast',       order: 11 },
                        'restaurant.riders':        { title: 'Riders',                  icon: 'fa-motorcycle',          order: 12 },
                        'restaurant.waiters':       { title: 'Waiters',                 icon: 'fa-user-tie',            order: 13 },
                        'restaurant.kds':           { title: 'Kitchen Display (KDS)',   icon: 'fa-fire',                order: 14 },
                        'restaurant.online_orders': { title: 'Online Orders',           icon: 'fa-globe',               order: 15 },

                        'products':                 { title: 'Products / Menu Items',   icon: 'fa-box-open',            order: 20 },
                        'product.deals':            { title: 'Product Deals',           icon: 'fa-tags',                order: 21 },
                        'product.departments':      { title: 'Product Departments',     icon: 'fa-sitemap',             order: 22 },
                        'discount.products':        { title: 'Discount Products',       icon: 'fa-percent',             order: 23 },
                        'categories':               { title: 'Categories',              icon: 'fa-folder',              order: 24 },
                        'subcategories':            { title: 'Subcategories',           icon: 'fa-folder-open',         order: 25 },
                        'brands':                   { title: 'Brands',                  icon: 'fa-copyright',           order: 26 },
                        'units':                    { title: 'Units',                   icon: 'fa-balance-scale',       order: 27 },

                        'customers':                { title: 'Customers',               icon: 'fa-user-tag',            order: 30 },
                        'customer.payments':        { title: 'Customer Payments',       icon: 'fa-money-bill-wave',     order: 31 },
                        'customer.ledger':          { title: 'Customer Ledger',         icon: 'fa-file-invoice-dollar', order: 32 },

                        'purchases':                { title: 'Purchases',               icon: 'fa-cart-plus',           order: 40 },
                        'purchase.returns':         { title: 'Purchase Returns',        icon: 'fa-undo-alt',            order: 41 },
                        'purchase_pos':             { title: 'Purchase POS',            icon: 'fa-cash-register',       order: 42 },
                        'vendors':                  { title: 'Vendors',                 icon: 'fa-truck',               order: 43 },
                        'vendor.payments':          { title: 'Vendor Payments',         icon: 'fa-hand-holding-usd',    order: 44 },
                        'vendor.ledger':            { title: 'Vendor Ledger',           icon: 'fa-book',                order: 45 },
                        'vendor.bilties':           { title: 'Vendor Bilties',          icon: 'fa-file-invoice',        order: 46 },
                        'inward.gatepass':          { title: 'Inward Gatepass',         icon: 'fa-dolly',               order: 47 },

                        'warehouse':                { title: 'Warehouses',              icon: 'fa-warehouse',           order: 50 },
                        'warehouse.stock':          { title: 'Warehouse Stock',         icon: 'fa-cubes',               order: 51 },
                        'stock.adjust':             { title: 'Stock Adjustment',        icon: 'fa-sliders-h',           order: 52 },
                        'stock.transfer':           { title: 'Stock Transfer',          icon: 'fa-exchange-alt',        order: 53 },
                        'inventory.onhand':         { title: 'Inventory On Hand',       icon: 'fa-boxes',               order: 54 },

                        'sale.report':              { title: 'Sale Report',             icon: 'fa-chart-line',          order: 60 },
                        'purchase.report':          { title: 'Purchase Report',         icon: 'fa-chart-bar',           order: 61 },
                        'item.stock.report':        { title: 'Item Stock Report',       icon: 'fa-chart-pie',           order: 62 },
                        'profit.loss.report':       { title: 'Profit & Loss Report',    icon: 'fa-chart-area',          order: 63 },
                        'restaurant.reports':       { title: 'Restaurant Reports',      icon: 'fa-chart-bar',           order: 64 },
                        'executive.report':         { title: 'Executive Report',        icon: 'fa-chart-line',          order: 65 },
                        'recovery.report':          { title: 'Recovery Report',         icon: 'fa-chart-bar',           order: 66 },
                        'payable.report':           { title: 'Payable Report',          icon: 'fa-chart-bar',           order: 67 },
                        'parties.balance.report':   { title: 'Parties Balance Report',  icon: 'fa-balance-scale',       order: 68 },
                        'aging.report':             { title: 'Aging Report',            icon: 'fa-clock',               order: 69 },
                        'balance.sheet.report':     { title: 'Balance Sheet Report',    icon: 'fa-file-alt',            order: 70 },

                        'chart.of.accounts':        { title: 'Chart of Accounts',       icon: 'fa-sitemap',             order: 80 },
                        'expense.voucher':          { title: 'Expense Voucher',         icon: 'fa-file-invoice',        order: 81 },
                        'income.voucher':           { title: 'Income Voucher',          icon: 'fa-coins',               order: 82 },
                        'journal.voucher':          { title: 'Journal Voucher',         icon: 'fa-book',                order: 83 },
                        'payment.voucher':          { title: 'Payment Voucher',         icon: 'fa-wallet',              order: 84 },
                        'receipts.voucher':         { title: 'Receipts Voucher',        icon: 'fa-receipt',             order: 85 },

                        'users':                    { title: 'Users',                   icon: 'fa-user',                order: 90 },
                        'roles':                    { title: 'Roles',                   icon: 'fa-user-shield',         order: 91 },
                        'permissions':              { title: 'Permissions',             icon: 'fa-key',                 order: 92 },
                        'settings':                 { title: 'Settings',                icon: 'fa-cog',                 order: 93 },
                        'branches':                 { title: 'Branches',                icon: 'fa-code-branch',         order: 94 }
                    };

                    if (pageBoxes[mod]) {
                        return {
                            key: mod,
                            title: pageBoxes[mod].title,
                            icon: pageBoxes[mod].icon,
                            order: pageBoxes[mod].order
                        };
                    }

                    var prettyTitle = mod.replace(/[._-]+/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                    return { key: mod, title: prettyTitle, icon: 'fa-folder-open', order: 99 };
                }

                var boxMeta = {};
                allPermissions.forEach(function(p) {
                    var parts = p.name.split('.');
                    var module = parts.length > 1 ? parts.slice(0, -1).join('.') : 'General';

                    // Branch-type filtering
                    if (branchType === 'restaurant' && martExclusiveModules.includes(module)) {
                        return;
                    }
                    if (branchType === 'mart' && module.startsWith('restaurant.')) {
                        return;
                    }

                    var info = getBoxInfo(p.name);
                    if (!groups[info.key]) {
                        groups[info.key] = [];
                        boxMeta[info.key] = info;
                    }
                    groups[info.key].push(p);
                });

                Object.keys(groups).sort(function(a, b) {
                    return (boxMeta[a].order || 99) - (boxMeta[b].order || 99);
                }).forEach(function(boxKey) {
                    var perms = groups[boxKey];
                    var meta = boxMeta[boxKey];

                    perms.sort(function(a, b) {
                        return a.name.localeCompare(b.name);
                    });

                    var icon = meta.icon;
                    var title = meta.title;
                    var checkedCount = perms.filter(p => assignedPerms.includes(p.name)).length;

                    var html = `
                        <div class="permission-group" data-module="${boxKey}">
                            <div class="permission-group-header">
                                <div class="module-name">
                                    <span class="module-icon"><i class="fa ${icon}"></i></span>
                                    <span>${title}</span>
                                    <span class="badge bg-secondary">${perms.length}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success">${checkedCount} active</span>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input module-select" type="checkbox" data-module="${boxKey}">
                                        <label class="form-check-label small">All</label>
                                    </div>
                                </div>
                            </div>
                            <div class="permission-group-body">
                                <div class="row g-1">
                    `;

                    perms.forEach(function(p) {
                        var checked = assignedPerms.includes(p.name);
                        var action = p.name.split('.').pop();
                        var knownActions = ['view', 'view_own', 'create', 'edit', 'delete', 'approve', 'mark',
                            'print', 'export'
                        ];
                        var actionClass = knownActions.includes(action) ? action : 'other';

                        html += `
                            <div class="col-12 col-sm-6 perm-item-wrapper" data-name="${p.name.toLowerCase()}">
                                <div class="perm-item ${checked ? 'checked' : ''}" onclick="togglePerm('${p.id}')">
                                    <input type="checkbox" name="permissions[]" value="${p.name}" id="perm-${p.id}" ${checked ? 'checked' : ''} onclick="event.stopPropagation()">
                                    <label for="perm-${p.id}" onclick="event.stopPropagation(); togglePerm('${p.id}')">${p.name}</label>
                                    <span class="perm-action-badge ${actionClass}">${action}</span>
                                </div>
                            </div>
                        `;
                    });

                    // Add click handler to valid scope
                    window.togglePerm = function(id) {
                        var checkbox = $('#perm-' + id);
                        checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
                    };

                    html += `
                                </div>
                            </div>
                        </div>
                    `;

                    container.append(html);
                });

                updateSelectedCount();
                updateModuleSelectStates();
            }

            // Update selected count
            function updateSelectedCount() {
                var count = $('#permissionGroupsContainer input[type="checkbox"][name="permissions[]"]:checked')
                    .length;
                $('#selectedCount span').text(count + ' selected');
            }

            // Update module select states
            function updateModuleSelectStates() {
                $('.permission-group').each(function() {
                    var module = $(this).data('module');
                    var total = $(this).find('input[name="permissions[]"]').length;
                    var checked = $(this).find('input[name="permissions[]"]:checked').length;
                    var $select = $(this).find('.module-select');

                    if (checked === 0) {
                        $select.prop('checked', false).prop('indeterminate', false);
                    } else if (checked === total) {
                        $select.prop('checked', true).prop('indeterminate', false);
                    } else {
                        $select.prop('checked', false).prop('indeterminate', true);
                    }
                });
            }

            // Permission checkbox change
            $(document).on('change', 'input[name="permissions[]"]', function() {
                $(this).closest('.perm-item').toggleClass('checked', $(this).is(':checked'));
                updateSelectedCount();
                updateModuleSelectStates();
            });

            // Module select all
            $(document).on('change', '.module-select', function() {
                var module = $(this).data('module');
                var checked = $(this).is(':checked');
                $(this).closest('.permission-group').find('input[name="permissions[]"]').prop('checked',
                    checked).each(function() {
                    $(this).closest('.perm-item').toggleClass('checked', checked);
                });
                updateSelectedCount();
            });

            // Select all permissions
            $('#selectAllPerms').change(function() {
                var checked = $(this).is(':checked');
                $('#permissionGroupsContainer input[name="permissions[]"]').prop('checked', checked).each(
                    function() {
                        $(this).closest('.perm-item').toggleClass('checked', checked);
                    });
                updateSelectedCount();
                updateModuleSelectStates();
            });

            // Search permissions
            $('#permSearch').on('input', function() {
                var q = $(this).val().toLowerCase();
                
                $('.permission-group').each(function() {
                    var $group = $(this);
                    var moduleName = $group.data('module').toLowerCase();
                    var titleText = $group.find('.module-name').text().toLowerCase();
                    var hasMatchingItem = false;

                    $group.find('.perm-item-wrapper').each(function() {
                        var itemName = $(this).data('name') || '';
                        var isMatch = itemName.indexOf(q) !== -1 || moduleName.indexOf(q) !== -1 || titleText.indexOf(q) !== -1;
                        $(this).toggle(isMatch);
                        if (isMatch) hasMatchingItem = true;
                    });

                    // Hide the whole group if no matching items and heading doesn't match
                    var headingMatch = moduleName.indexOf(q) !== -1 || titleText.indexOf(q) !== -1;
                    $group.toggle(hasMatchingItem || headingMatch);
                });
            });

            // Role search
            $('#roleSearch').on('input', function() {
                var q = $(this).val().toLowerCase();
                $('.role-card').each(function() {
                    var name = $(this).data('name') || '';
                    var perms = JSON.stringify($(this).data('permissions') || []).toLowerCase();
                    $(this).toggle(name.indexOf(q) !== -1 || perms.indexOf(q) !== -1);
                });
            });

            // Refresh button
            $('#refreshBtn').click(function() {
                location.reload();
            });

            // Permission form submit
            $('#permissionForm').submit(function(e) {
                e.preventDefault();
                var btn = $(this).find('button[type="submit"]');
                var originalContent = btn.html();

                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        Swal.fire('Success', 'Permissions updated successfully', 'success')
                            .then(() => location.reload());
                    },
                    error: function() {
                        Swal.fire('Error', 'Something went wrong', 'error');
                        btn.prop('disabled', false).html(originalContent);
                    }
                });
            });
        });
    </script>

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: "{{ session('success') }}",
                timer: 2000,
                showConfirmButton: false
            });
        </script>
    @endif

@endsection
