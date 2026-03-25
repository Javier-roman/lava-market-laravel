<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PRODUCTS_MATRIX | LAVA_ADMIN</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <style>
        :root { --red: #ff0000; --orange: #ff4d00; }
        body { background:#050505; color:#ccc; font-family:'Orbitron',sans-serif; margin:0; }
        .admin-nav { border-bottom:1px solid #1a1a1a; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; background:#08080a; }
        .admin-nav h1 { margin:0; font-size:14px; color:var(--red); letter-spacing:4px; }
        .nav-links { display:flex; gap:16px; }
        .nav-link { font-size:9px; color:#aaa; text-decoration:none; letter-spacing:2px; padding:6px 12px; border:1px solid #333; transition:all 0.2s; }
        .nav-link:hover { color:var(--orange); border-color:var(--orange); }
        .nav-link.active { color:var(--orange); border-color:rgba(255,77,0,0.4); }
        .page-body { padding:24px; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .page-title { font-size:11px; color:#aaa; letter-spacing:4px; }
        .btn-create { background:var(--orange); color:#000; padding:8px 20px; font-size:9px; letter-spacing:3px; text-decoration:none; font-family:'Orbitron',sans-serif; border:none; cursor:pointer; }
        .btn-create:hover { background:#ff6a2b; }
        table { width:100%; border-collapse:collapse; font-size:11px; }
        th { color:var(--orange); border-bottom:1px solid #1a1a1a; padding:10px 12px; text-align:left; font-size:9px; letter-spacing:3px; }
        td { padding:12px; border-bottom:1px solid #1a1a1a; color:#888; vertical-align:middle; }
        tr:hover td { background:rgba(255,77,0,0.04); color:#ccc; }
        .price-cell { color:#00ff00; }
        .action-btn { font-size:9px; padding:4px 10px; border:1px solid; cursor:pointer; font-family:'Orbitron',sans-serif; letter-spacing:2px; text-decoration:none; display:inline-block; }
        .btn-edit { border-color:#555; color:#aaa; }
        .btn-edit:hover { border-color:var(--orange); color:var(--orange); }
        .btn-del { border-color:#662222; color:#cc4444; background:none; }
        .btn-del:hover { border-color:var(--red); color:var(--red); }
        .alert-success { background:rgba(0,255,0,0.05); border:1px solid rgba(0,255,0,0.2); color:#0f0; padding:10px 16px; margin-bottom:16px; font-size:9px; letter-spacing:2px; }
        .alert-error { background:rgba(255,0,0,0.05); border:1px solid rgba(255,0,0,0.2); color:#f44; padding:10px 16px; margin-bottom:16px; font-size:9px; letter-spacing:2px; }
        .empty-state { text-align:center; padding:60px; color:#666; font-size:10px; letter-spacing:4px; }
    </style>
</head>
<body>
    <nav class="admin-nav">
        <h1>> LAVA_ADMIN_CORE</h1>
        <div class="nav-links">
            <a href="{{ route('admin.dashboard') }}" class="nav-link">DASHBOARD</a>
            <a href="{{ route('admin.products.index') }}" class="nav-link active">PRODUCTS</a>
            <a href="{{ route('admin.users.index') }}" class="nav-link">USERS</a>
            <a href="{{ route('admin.security') }}" class="nav-link" style="color:#ff0000;">SECURITY</a>
            <a href="{{ route('profile.edit') }}" class="nav-link">RETURN_TO_NODE</a>
        </div>
    </nav>

    <div class="page-body">
        @if(session('success'))
            <div class="alert-success">>> {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert-error">>> {{ session('error') }}</div>
        @endif

        <div class="page-header">
            <span class="page-title">PRODUCT_MATRIX — {{ $products->total() }} NODES</span>
            <a href="{{ route('admin.products.create') }}" class="btn-create">+ INJECT_NEW_NODE</a>
        </div>

        @if($products->isEmpty())
            <div class="empty-state">>> NO_PRODUCTS_IN_MATRIX</div>
        @else
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NAME</th>
                    <th>CATEGORY</th>
                    <th>PRICE</th>
                    <th>DOCKER_IMAGE</th>
                    <th>ORDERS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                <tr>
                    <td style="color:#777;">{{ $product->id }}</td>
                    <td style="color:#ddd;">{{ $product->name }}</td>
                    <td style="font-size:9px;">{{ strtoupper($product->category?->name ?? '—') }}</td>
                    <td class="price-cell">{{ number_format($product->price, 2) }}€</td>
                    <td style="font-size:9px;color:#888;font-family:monospace;">{{ $product->docker_image }}</td>
                    <td style="color:#ff4d00;">{{ $product->orderItems()->whereHas('order', fn($q) => $q->where('status','completed'))->count() }}</td>
                    <td style="display:flex;gap:8px;">
                        <a href="{{ route('admin.products.edit', $product) }}" class="action-btn btn-edit">EDIT</a>
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                              onsubmit="return confirm('TERMINATE_PRODUCT: {{ $product->name }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="action-btn btn-del">DEL</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div style="margin-top:20px;">{{ $products->links() }}</div>
        @endif
    </div>
</body>
</html>
