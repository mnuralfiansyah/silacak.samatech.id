<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} - {{ \App\Models\Setting::appName() }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .notice-card {
            width: 100%;
            max-width: 420px;
            border-radius: 18px;
            border: none;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.10);
        }
        .notice-card .card-body { padding: 2rem 1.5rem; text-align: center; }
        .notice-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #fff7e6;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            margin: 0 auto 1.1rem;
        }
        .notice-title {
            font-weight: 700;
            font-size: 1.2rem;
            color: #111827;
            margin-bottom: 0.5rem;
        }
        .notice-message {
            color: #6b7280;
            font-size: 0.95rem;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="card notice-card">
        <div class="card-body">
            <div class="notice-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="notice-title">{{ $title }}</div>
            <div class="notice-message">{{ $message }}</div>
        </div>
    </div>
</body>
</html>
