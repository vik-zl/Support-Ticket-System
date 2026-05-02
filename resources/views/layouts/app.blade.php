<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Support Ticket System' }}</title>
    <style>
        :root {
            --bg: #f4f6f8;
            --panel: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --line: #d1d5db;
            --brand: #2563eb;
            --brand-dark: #1d4ed8;
            --danger: #b91c1c;
            --danger-soft: #fee2e2;
            --success: #166534;
            --success-soft: #dcfce7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--bg);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .shell {
            width: min(1100px, calc(100% - 2rem));
            margin: 0 auto;
            padding: 1.5rem 0 2rem;
        }

        .masthead {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            padding: 1.25rem;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
            margin-bottom: 1rem;
        }

        .masthead h1,
        .page-title {
            margin: 0;
            font-size: clamp(1.4rem, 3vw, 2rem);
            line-height: 1.2;
        }

        .masthead p,
        .subtle {
            margin: 0.45rem 0 0;
            color: var(--muted);
            line-height: 1.5;
        }

        .nav {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .button,
        button,
        select,
        input,
        textarea {
            font: inherit;
        }

        .button,
        button {
            display: inline-block;
            padding: 0.7rem 1rem;
            border: 1px solid var(--line);
            border-radius: 6px;
            cursor: pointer;
            text-align: center;
        }

        .button-primary,
        button[type="submit"] {
            color: white;
            background: var(--brand);
            border-color: var(--brand-dark);
        }

        .button-secondary {
            background: #ffffff;
        }

        .grid {
            display: grid;
            gap: 1rem;
        }

        .grid-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .grid-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
            padding: 1rem;
        }

        .stat-value {
            display: block;
            font-size: 1.7rem;
            line-height: 1;
            margin-bottom: 0.35rem;
        }

        .stat-label,
        label,
        th {
            color: var(--muted);
            font-size: 0.95rem;
        }

        .alert {
            padding: 0.9rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border: 1px solid var(--line);
        }

        .alert-success {
            background: var(--success-soft);
            color: var(--success);
        }

        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
        }

        form.grid-form {
            display: grid;
            gap: 1rem;
        }

        .field {
            display: grid;
            gap: 0.45rem;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 0.75rem 0.85rem;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .chip-row {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .chip-stack {
            display: grid;
            gap: 0.35rem;
            justify-items: start;
        }

        .chip {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.65rem;
            border-radius: 14px;
            background: #e5eefc;
            color: #1e40af;
            font-size: 0.9rem;
            border: 1px solid #c7d2fe;
        }

        .chip-danger {
            background: var(--danger-soft);
            color: var(--danger);
            border-color: #fecaca;
        }

        .chip-muted {
            background: #f3f4f6;
            color: var(--muted);
            border-color: #e5e7eb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 0.85rem 0.25rem;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .stack {
            display: grid;
            gap: 1rem;
        }

        .timeline {
            margin: 0;
            padding-left: 1.25rem;
        }

        .timeline li {
            margin-bottom: 1rem;
        }

        .meta {
            color: var(--muted);
            font-size: 0.92rem;
            margin-top: 0.35rem;
        }

        .two-up {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 1rem;
        }

        @media (max-width: 900px) {
            .grid-4,
            .grid-2,
            .two-up {
                grid-template-columns: 1fr;
            }

            .masthead {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="shell">
        <header class="masthead">
            <div>
                <h1>Support Ticket System</h1>
                <p>Final project for Team Option 6. Users submit tickets and staff manage them until they are closed.</p>
            </div>
            <nav class="nav">
                <a class="button button-secondary" href="{{ route('tickets.index') }}">Dashboard</a>
                <a class="button button-primary" href="{{ route('tickets.create') }}">Submit ticket</a>
            </nav>
        </header>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Please fix the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
