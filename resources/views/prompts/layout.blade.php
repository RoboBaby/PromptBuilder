<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Prompt Builder')</title>

    <!-- Styles -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 250px;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #2c3e50;
            color: white;
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar .brand {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 10px 20px;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
        }

        .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        .badge-draft {
            background-color: #6c757d;
        }

        .badge-active {
            background-color: #28a745;
        }

        .badge-archived {
            background-color: #ffc107;
            color: #000;
        }

        .prompt-line {
            padding: 15px;
            margin-bottom: 10px;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .prompt-line:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0,123,255,0.1);
        }

        .prompt-line.disabled {
            opacity: 0.5;
            background: #f8f9fa;
        }

        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 6px;
            margin: 30px 0 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-description {
            font-size: 0.9em;
            opacity: 0.9;
            margin-top: 5px;
        }

        .drag-handle {
            cursor: move;
            color: #6c757d;
            margin-right: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        textarea.form-control {
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 13px;
        }

        .stats-card {
            text-align: center;
            padding: 20px;
        }

        .stats-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }

        .stats-card .label {
            color: #6c757d;
            font-size: 0.9rem;
        }
    </style>

    @stack('styles')
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="brand">
            <h4 class="mb-0">
                <i class="bi bi-chat-left-text"></i> Prompt Builder
            </h4>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('prompts.index') ? 'active' : '' }}" href="{{ route('prompts.index') }}">
                <i class="bi bi-list-ul"></i> All Versions
            </a>
            <a class="nav-link {{ request()->routeIs('prompts.create') ? 'active' : '' }}" href="{{ route('prompts.create') }}">
                <i class="bi bi-plus-circle"></i> Create Version
            </a>
            <div style="margin: 20px 0; border-top: 1px solid rgba(255,255,255,0.1);"></div>
            <a class="nav-link" href="#" onclick="toggleSections(); return false;">
                <i class="bi bi-tags"></i> Manage Sections
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        @yield('content')
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        // CSRF Token setup for AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // Toggle sections panel
        function toggleSections() {
            alert('Section management coming soon!');
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = `
                <div class="toast align-items-center text-white bg-${type} border-0 position-fixed top-0 end-0 m-3"
                     role="alert" aria-live="assertive" aria-atomic="true" style="z-index: 9999;">
                    <div class="d-flex">
                        <div class="toast-body">${message}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            $('body').append(toast);
            const toastEl = $('.toast').last()[0];
            const bsToast = new bootstrap.Toast(toastEl, { delay: 3000 });
            bsToast.show();
            setTimeout(() => $(toastEl).remove(), 4000);
        }
    </script>

    @stack('scripts')
</body>
</html>
