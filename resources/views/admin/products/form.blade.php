<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $product ? 'EDIT_NODE' : 'INJECT_NODE' }} | LAVA_ADMIN</title>
    <link rel="stylesheet" href="{{ asset('css/user-terminal.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <style>
        body { background:#050505; color:#ccc; font-family:'Orbitron',sans-serif; margin:0; }
        .admin-nav { border-bottom:1px solid #1a1a1a; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; background:#08080a; }
        .admin-nav h1 { margin:0; font-size:14px; color:#ff0000; letter-spacing:4px; }
        .nav-links { display:flex; gap:16px; }
        .nav-link { font-size:9px; color:#444; text-decoration:none; letter-spacing:2px; padding:6px 12px; border:1px solid #1a1a1a; transition:all 0.2s; }
        .nav-link:hover { color:#ff4d00; border-color:#ff4d00; }
        .form-wrap { max-width:700px; margin:40px auto; padding:0 24px; }
        .form-title { font-size:12px; color:#ff4d00; letter-spacing:4px; margin-bottom:32px; padding-bottom:12px; border-bottom:1px solid rgba(255,77,0,0.2); }
        .field { margin-bottom:24px; }
        .field label { display:block; font-size:9px; color:#ff4d00; margin-bottom:8px; letter-spacing:3px; }
        .field input, .field textarea, .field select {
            width:100%; background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.08);
            padding:12px; color:#fff; font-family:'Orbitron',sans-serif; font-size:11px;
            outline:none; box-sizing:border-box; transition:border-color 0.2s;
        }
        .field input:focus, .field textarea:focus { border-color:rgba(255,77,0,0.5); }
        .field textarea { resize:vertical; min-height:120px; }
        .field-hint { font-size:8px; color:#333; margin-top:6px; letter-spacing:2px; }
        .error-msg { font-size:9px; color:#f44; margin-top:4px; letter-spacing:2px; }
        .form-actions { display:flex; gap:16px; margin-top:32px; }
        .btn-save { background:#ff4d00; color:#000; padding:10px 28px; font-size:9px; letter-spacing:3px; border:none; cursor:pointer; font-family:'Orbitron',sans-serif; }
        .btn-save:hover { background:#ff6a2b; }
        .btn-cancel { color:#444; text-decoration:none; padding:10px 20px; font-size:9px; letter-spacing:3px; border:1px solid #222; }
        .btn-cancel:hover { color:#666; border-color:#444; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
    </style>
</head>
<body>
    <nav class="admin-nav">
        <h1>> LAVA_ADMIN_CORE</h1>
        <div class="nav-links">
            <a href="{{ route('admin.dashboard') }}" class="nav-link">DASHBOARD</a>
            <a href="{{ route('admin.products.index') }}" class="nav-link">PRODUCTS</a>
            <a href="{{ route('admin.users.index') }}" class="nav-link">USERS</a>
        </div>
    </nav>

    <div class="form-wrap">
        <div class="form-title">
            {{ $product ? '> EDIT_NODE: ' . strtoupper($product->name) : '> INJECT_NEW_NODE' }}
        </div>

        @if($errors->any())
            <div style="background:rgba(255,0,0,0.05);border:1px solid rgba(255,0,0,0.2);padding:12px 16px;margin-bottom:24px;">
                @foreach($errors->all() as $e)
                    <div class="error-msg">>> {{ $e }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
              method="POST">
            @csrf
            @if($product) @method('PUT') @endif

            <div class="field">
                <label>NODE_NAME</label>
                <input type="text" name="name" value="{{ old('name', $product?->name) }}"
                       placeholder="Barber_App_v1" required>
            </div>

            <div class="field">
                <label>SLUG (URL_KEY)</label>
                <input type="text" name="slug"
                       value="{{ old('slug', $product?->slug) }}"
                       placeholder="barber-app-v1" required
                       id="slug-input">
                <div class="field-hint">
                    >> Identificador único en URL. Se genera automáticamente al escribir el nombre.
                </div>
                @error('slug')<div class="error-msg">>> {{ $message }}</div>@enderror
            </div>

            <div class="grid-2">
                <div class="field">
                    <label>CATEGORY_ID</label>
                    <select name="category_id">
                        <option value="">— SIN CATEGORÍA —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ old('category_id', $product?->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>PRICE (€)</label>
                    <input type="number" name="price" step="0.01" min="0"
                           value="{{ old('price', $product?->price) }}"
                           placeholder="49.99" required>
                </div>
            </div>

            <div class="field">
                <label>CANVAS_TITLE</label>
                <input type="text" name="canvas_title"
                       value="{{ old('canvas_title', $product?->canvas_title) }}"
                       placeholder="Nombre visible en el canvas" required>
                <div class="field-hint">>> Título que aparece en el canvas y en el HUD al hacer hover.</div>
            </div>

            <div class="field">
                <label>CANVAS_SUBTITLE</label>
                <input type="text" name="canvas_subtitle"
                       value="{{ old('canvas_subtitle', $product?->canvas_subtitle) }}"
                       placeholder="Categoría / subtítulo">
                <div class="field-hint">>> Categoría visible en el panel de info del producto.</div>
            </div>

            <div class="field">
                <label>BODY (DESCRIPTION)</label>
                <textarea name="body" required
                          placeholder="Descripción detallada del producto. Una línea por punto clave.">{{ old('body', $product?->body) }}</textarea>
                <div class="field-hint">>> Descripción del producto. Cada línea se mostrará como un bullet point.</div>
            </div>

            <div class="field">
                <label>DOCKER_IMAGE</label>
                <input type="text" name="docker_image" value="{{ old('docker_image', $product?->docker_image) }}"
                       placeholder="lava/barber:latest" required>
            </div>

            <div class="field">
                <label>IMAGE_PATH (opcional)</label>
                <input type="text" name="image_path" value="{{ old('image_path', $product?->image_path) }}"
                       placeholder="/storage/products/barber.png">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    {{ $product ? 'UPDATE_NODE' : 'INJECT_NODE' }}
                </button>
                <a href="{{ route('admin.products.index') }}" class="btn-cancel">ABORT</a>
            </div>
        </form>
    </div>
    <script>
        document.querySelector('input[name="name"]')?.addEventListener('input', function() {
            const slugInput = document.getElementById('slug-input');
            if (!slugInput || slugInput.dataset.manual === 'true') return;
            slugInput.value = this.value
                .toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-');
        });

        document.getElementById('slug-input')?.addEventListener('input', function() {
            this.dataset.manual = 'true';
        });
    </script>
</body>
</html>
