<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>USER_MATRIX | LAVA_ADMIN</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <style>
        body { background:#050505; color:#ccc; font-family:'Orbitron',sans-serif; margin:0; }
        .admin-nav { border-bottom:1px solid #1a1a1a; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; background:#08080a; }
        .admin-nav h1 { margin:0; font-size:14px; color:#ff0000; letter-spacing:4px; }
        .nav-links { display:flex; gap:16px; }
        .nav-link { font-size:9px; color:#aaa; text-decoration:none; letter-spacing:2px; padding:6px 12px; border:1px solid #333; transition:all 0.2s; }
        .nav-link:hover, .nav-link.active { color:#ff4d00; border-color:#ff4d00; }
        .page-body { padding:24px; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
        .page-title { font-size:11px; color:#aaa; letter-spacing:4px; }
        .search-form { display:flex; gap:10px; }
        .search-input { background:rgba(255,255,255,0.02); border:1px solid #1a1a1a; padding:7px 14px; color:#fff; font-family:'Orbitron',sans-serif; font-size:9px; outline:none; width:220px; }
        .search-input:focus { border-color:rgba(255,77,0,0.4); }
        .search-btn { background:none; border:1px solid #555; color:#aaa; padding:7px 16px; font-size:9px; cursor:pointer; font-family:'Orbitron',sans-serif; letter-spacing:2px; }
        .search-btn:hover { border-color:#ff4d00; color:#ff4d00; }
        table { width:100%; border-collapse:collapse; font-size:11px; }
        th { color:#ff4d00; border-bottom:1px solid #1a1a1a; padding:10px 12px; text-align:left; font-size:9px; letter-spacing:3px; }
        td { padding:11px 12px; border-bottom:1px solid #1a1a1a; color:#888; vertical-align:middle; }
        tr:hover td { background:rgba(255,77,0,0.04); color:#ccc; }
        .badge-admin { background:rgba(255,0,0,0.1); border:1px solid rgba(255,0,0,0.3); color:#ff0000; padding:2px 8px; font-size:8px; letter-spacing:2px; }
        .badge-user { background:rgba(255,255,255,0.04); border:1px solid #444; color:#aaa; padding:2px 8px; font-size:8px; letter-spacing:2px; }
        .action-btn { font-size:8px; padding:4px 10px; border:1px solid; cursor:pointer; font-family:'Orbitron',sans-serif; letter-spacing:2px; text-decoration:none; display:inline-block; background:none; }
        .btn-toggle-on  { border-color:#662222; color:#cc4444; }
        .btn-toggle-on:hover { border-color:#ff0000; color:#ff0000; }
        .btn-toggle-off { border-color:#334400; color:#99bb00; }
        .btn-toggle-off:hover { border-color:#00ff00; color:#00ff00; }
        .btn-del { border-color:#662222; color:#cc4444; }
        .btn-del:hover { border-color:#ff0000; color:#ff0000; }
        .alert-success { background:rgba(0,255,0,0.05); border:1px solid rgba(0,255,0,0.2); color:#0f0; padding:10px 16px; margin-bottom:16px; font-size:9px; letter-spacing:2px; }
        .alert-error { background:rgba(255,0,0,0.05); border:1px solid rgba(255,0,0,0.2); color:#f44; padding:10px 16px; margin-bottom:16px; font-size:9px; letter-spacing:2px; }
        .self-row td { color:#888; }
        .self-badge { font-size:7px; color:#ff4d00; letter-spacing:2px; margin-left:8px; }
    </style>
</head>
<body>
    <nav class="admin-nav">
        <h1>> LAVA_ADMIN_CORE</h1>
        <div class="nav-links">
            <a href="{{ route('admin.dashboard') }}" class="nav-link">DASHBOARD</a>
            <a href="{{ route('admin.products.index') }}" class="nav-link">PRODUCTS</a>
            <a href="{{ route('admin.users.index') }}" class="nav-link active">USERS</a>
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
            <span class="page-title">USER_MATRIX — {{ $users->total() }} NODES_DETECTED</span>
            <form method="GET" action="{{ route('admin.users.index') }}" class="search-form">
                <input type="text" name="search" class="search-input"
                       placeholder="SCAN_NODE..." value="{{ request('search') }}">
                <button type="submit" class="search-btn">SCAN</button>
                @if(request('search'))
                    <a href="{{ route('admin.users.index') }}" class="search-btn" style="text-decoration:none;">CLR</a>
                @endif
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NODE_NAME</th>
                    <th>COMM_LINK</th>
                    <th>ROLE</th>
                    <th>ORDERS</th>
                    <th>JOINED</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr @class(['self-row' => $user->id === Auth::id()])>
                    <td style="color:#777;">{{ $user->id }}</td>
                    <td style="color:#ddd;">
                        {{ $user->name }}
                        @if($user->id === Auth::id())
                            <span class="self-badge">[YOU]</span>
                        @endif
                    </td>
                    <td style="font-size:10px;">{{ $user->email }}</td>
                    <td>
                        @if($user->isAdmin())
                            <span class="badge-admin">ADMIN</span>
                        @else
                            <span class="badge-user">USER</span>
                        @endif
                    </td>
                    <td style="color:#ff4d00;">{{ $user->orders_count }}</td>
                    <td style="font-size:9px;color:#888;">{{ $user->created_at->format('Y.m.d') }}</td>
                    <td style="display:flex;gap:8px;align-items:center;">
                        @if($user->id !== Auth::id())
                            {{-- Toggle admin --}}
                            <form action="{{ route('admin.users.toggle-admin', $user) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="action-btn {{ $user->isAdmin() ? 'btn-toggle-on' : 'btn-toggle-off' }}">
                                    {{ $user->isAdmin() ? 'REVOKE_ADMIN' : 'GRANT_ADMIN' }}
                                </button>
                            </form>
                            {{-- Eliminar --}}
                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                  onsubmit="return confirm('TERMINATE_NODE: {{ $user->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn btn-del">DEL</button>
                            </form>
                        @else
                            <span style="font-size:8px;color:#666;letter-spacing:2px;">PROTECTED</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div style="margin-top:20px;">{{ $users->links() }}</div>
    </div>
</body>
</html>
