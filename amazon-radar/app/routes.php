<?php
declare(strict_types=1);

function dispatch(string $route): never
{
    if ($route === 'instalar') {
        route_install();
    }
    if (!tables_exist_safe()) {
        render('error', ['pageTitle' => 'Falta instalar', 'title' => 'El radar todavía no está instalado', 'message' => 'Abre la página de instalación con la clave de config.php para crear las tablas y tu cuenta.', 'detail' => null, 'installLink' => true], 'plain', 503);
    }
    $public = [
        'entrar' => 'route_login',
        'registro' => 'route_register',
        'salir' => 'route_logout',
        'perfil' => 'route_public_profile',
        'media' => 'route_media',
        'plantilla' => 'route_template',
    ];
    $private = [
        '' => 'route_radar',
        'radar' => 'route_radar',
        'guardar' => 'route_toggle_save',
        'producto' => 'route_product',
        'importar' => 'route_import',
        'importar_confirmar' => 'route_import_confirm',
        'demo' => 'route_demo',
        'comparar' => 'route_compare',
        'publicaciones' => 'route_posts',
        'publicacion' => 'route_post_edit',
        'mi_perfil' => 'route_profile_edit',
        'afiliacion' => 'route_affiliate',
        'invitaciones' => 'route_invites',
        'ayuda' => 'route_help',
    ];
    if (isset($public[$route])) {
        ($public[$route])();
    } elseif (isset($private[$route])) {
        $user = require_login();
        ($private[$route])($user);
    }
    render_error(404, 'Página no encontrada', 'Esa dirección no existe en el radar.');
}

/* ───────────── Instalación ───────────── */

function route_install(): never
{
    $token = (string) cfg('setup_token', '');
    $installed = tables_exist_safe() && (int) q_value('SELECT COUNT(*) FROM users') > 0;
    if ($installed) {
        // Ya instalado: solo permite aplicar migraciones nuevas con la clave.
        if (is_post()) {
            csrf_check();
            if ($token === '' || !hash_equals($token, secret_input('token'))) {
                render('install', ['pageTitle' => 'Actualizar', 'installed' => true, 'error' => 'La clave no coincide con setup_token de config.php.'], 'plain', 403);
            }
            $applied = run_migrations();
            render('install', ['pageTitle' => 'Actualizar', 'installed' => true, 'applied' => $applied], 'plain');
        }
        render('install', ['pageTitle' => 'Actualizar', 'installed' => true], 'plain');
    }
    if ($token === '' || str_starts_with($token, 'CAMBIA')) {
        render('install', ['pageTitle' => 'Instalar', 'installed' => false, 'error' => 'Primero cambia setup_token en config/config.php por una frase larga al azar.', 'blocked' => true], 'plain', 403);
    }
    $error = null;
    $old = ['email' => '', 'name' => ''];
    if (is_post()) {
        csrf_check();
        $old = ['email' => input('email'), 'name' => input('name')];
        if (!hash_equals($token, secret_input('token'))) {
            $error = 'La clave de instalación no coincide con setup_token de config.php.';
        } elseif (secret_input('password') !== secret_input('password2')) {
            $error = 'Las dos contraseñas no coinciden.';
        } else {
            run_migrations();
            [$id, $error] = create_user(input('email'), secret_input('password'), input('name'), true);
            if ($id) {
                session_regenerate_id(true);
                $_SESSION['uid'] = $id;
                app_log('info', 'Instalación completa; cuenta de administración creada (id ' . $id . ').');
                flash('ok', 'Radar instalado. Empieza importando productos o carga la muestra demo para ver cómo funciona.');
                redirect(url('radar'));
            }
        }
    }
    render('install', ['pageTitle' => 'Instalar', 'installed' => false, 'error' => $error, 'old' => $old], 'plain');
}

/* ───────────── Sesión ───────────── */

function route_login(): never
{
    if (current_user()) {
        redirect(url('radar'));
    }
    $error = null;
    if (is_post()) {
        csrf_check();
        $error = attempt_login(input('email'), secret_input('password'));
        if (!$error) {
            redirect(url('radar'));
        }
    }
    render('login', ['pageTitle' => 'Entrar', 'error' => $error, 'email' => input('email')], 'plain');
}

function route_register(): never
{
    $code = strtoupper(input('codigo'));
    $error = null;
    if (is_post()) {
        csrf_check();
        $invite = find_valid_invite($code);
        if (!$invite) {
            $error = 'El código de invitación no existe, ya se usó o venció. Pide uno nuevo.';
        } elseif (secret_input('password') !== secret_input('password2')) {
            $error = 'Las dos contraseñas no coinciden.';
        } else {
            [$id, $error] = create_user(input('email'), secret_input('password'), input('name'));
            if ($id) {
                q('UPDATE invites SET used_by = ?, used_at = ? WHERE id = ? AND used_by IS NULL', [$id, now(), $invite['id']]);
                session_regenerate_id(true);
                $_SESSION['uid'] = $id;
                flash('ok', 'Cuenta creada. Bienvenido al radar.');
                redirect(url('radar'));
            }
        }
    }
    render('register', ['pageTitle' => 'Crear cuenta', 'error' => $error, 'code' => $code, 'old' => ['email' => input('email'), 'name' => input('name')]], 'plain');
}

function route_logout(): never
{
    if (is_post()) {
        csrf_check();
        logout();
    }
    redirect(url('entrar'));
}

/* ───────────── Radar ───────────── */

function route_radar(array $user): never
{
    $f = radar_filters();
    $page = max(1, (int) input('pagina', '1'));
    $perPage = 48;
    [$products, $total] = search_products($user['id'], $f, $perPage, ($page - 1) * $perPage);
    $demo = $f['datos'] === 'demo';
    $realCount = (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0', [$user['id']]);
    $demoCount = (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 1', [$user['id']]);
    $tags = affiliate_tags_for($user['id']);
    foreach ($products as &$p) {
        $p['change'] = rank_change($p);
        $p['link'] = outbound_link($p, $tags);
    }
    unset($p);
    render('radar', [
        'pageTitle' => $f['guardados'] ? 'Guardados' : 'Radar',
        'active' => $f['guardados'] ? 'guardados' : 'radar',
        'user' => $user, 'f' => $f, 'products' => $products, 'total' => $total, 'page' => $page, 'perPage' => $perPage,
        'categories' => user_categories($user['id'], $demo), 'markets' => user_markets($user['id'], $demo),
        'realCount' => $realCount, 'demoCount' => $demoCount,
    ]);
}

function route_toggle_save(array $user): never
{
    if (!is_post()) {
        redirect(url('radar'));
    }
    csrf_check();
    $id = (int) input('id');
    $save = input('accion') === 'guardar';
    $ok = set_saved($user['id'], $id, $save);
    if (wants_json()) {
        $ok ? json_out(['ok' => true, 'saved' => $save]) : json_out(['ok' => false, 'error' => 'No encontramos ese producto en tu radar.'], 404);
    }
    flash($ok ? 'ok' : 'error', $ok ? ($save ? 'Producto guardado.' : 'Producto quitado de guardados.') : 'No encontramos ese producto.');
    $back = input('volver');
    redirect(str_starts_with($back, 'index.php') ? $back : url('radar'));
}

function route_product(array $user): never
{
    $id = (int) input('id');
    $product = get_product($user['id'], $id);
    if (!$product) {
        render_error(404, 'Producto no encontrado', 'Ese producto no está en tu radar (o lo borraste).');
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $action = input('accion');
        if ($action === 'borrar') {
            delete_product($user['id'], $id);
            flash('ok', 'Producto borrado del radar, con todas sus capturas.');
            redirect(url('radar', $product['is_demo'] ? ['datos' => 'demo'] : []));
        }
        if ($action === 'borrar_captura') {
            q('DELETE FROM observations WHERE id = ? AND product_id = ?', [(int) input('obs'), $id]);
            flash('ok', 'Captura borrada.');
            redirect(url('producto', ['id' => $id]));
        }
        // Edición de los datos del producto (no de las capturas: esas son lo que se vio en una fecha).
        $title = mb_substr(input('title'), 0, 400);
        $category = mb_substr(input('category'), 0, 160);
        $image = input('image_url');
        $aff = input('affiliate_url');
        $notes = mb_substr(input('notes'), 0, 2000);
        if ($image !== '' && (!filter_var($image, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($image), 'https://'))) {
            $errors['image_url'] = 'El enlace de imagen debe empezar por https://.';
        }
        if ($aff !== '' && !valid_affiliate_url($aff)) {
            $errors['affiliate_url'] = 'El enlace de afiliado debe ser https:// de un dominio de Amazon o amzn.to.';
        }
        if ($aff !== '' && (int) $product['is_demo']) {
            $errors['affiliate_url'] = 'Un producto demo no puede llevar enlace de afiliado.';
        }
        if (!$errors) {
            q('UPDATE products SET title = ?, category = ?, image_url = ?, affiliate_url = ?, notes = ?, updated_at = ? WHERE id = ? AND user_id = ?', [
                $title ?: null, $category ?: null, $image ?: null, $aff ?: null, $notes ?: null, now(), $id, $user['id'],
            ]);
            flash('ok', 'Cambios guardados.');
            redirect(url('producto', ['id' => $id]));
        }
        $product = array_merge($product, ['title' => $title, 'category' => $category, 'image_url' => $image, 'affiliate_url' => $aff, 'notes' => $notes]);
    }
    $tags = affiliate_tags_for($user['id']);
    render('product', [
        'pageTitle' => $product['title'] ?: $product['asin'], 'active' => 'radar', 'user' => $user,
        'p' => $product, 'observations' => product_observations($id), 'link' => outbound_link($product, $tags),
        'change' => rank_change($product), 'errors' => $errors,
        'posts' => q_all('SELECT id, title, status, channel FROM posts WHERE user_id = ? AND product_id = ? ORDER BY updated_at DESC', [$user['id'], $id]),
    ]);
}

/* ───────────── Importación ───────────── */

function route_import(array $user): never
{
    $mode = input('modo', 'enlaces');
    if (!in_array($mode, ['enlaces', 'hoja', 'csv', 'manual'], true)) {
        $mode = 'enlaces';
    }
    $defaultMarket = input('mercado', 'amazon.com');
    if (!isset(marketplaces()[$defaultMarket])) {
        $defaultMarket = 'amazon.com';
    }
    $error = null;
    if (is_post()) {
        csrf_check();
        $sourceType = ['enlaces' => 'url', 'hoja' => 'pegado', 'csv' => 'csv', 'manual' => 'manual'][$mode];
        $defaultSource = mb_substr(input('fuente'), 0, 160) ?: source_types()[$sourceType];
        $raw = [];
        if ($mode === 'enlaces') {
            $raw = parse_link_lines(input('enlaces'));
            if (!$raw) {
                $error = 'Pega al menos un enlace de Amazon o un ASIN.';
            }
            foreach ($raw as &$r) {
                $r['fecha_consulta'] = input('fecha_consulta');
            }
            unset($r);
        } elseif ($mode === 'hoja') {
            [$raw, $error] = parse_table_text((string) ($_POST['filas'] ?? ''));
        } elseif ($mode === 'csv') {
            $file = $_FILES['archivo'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Elige un archivo CSV.';
            } elseif ($file['size'] > IMPORT_MAX_BYTES) {
                $error = 'El archivo supera 2 MB. Divídelo en partes.';
            } elseif (!preg_match('/\.(csv|txt|tsv)$/i', (string) $file['name'])) {
                $error = 'El archivo debe ser .csv (guárdalo desde tu hoja como «CSV UTF-8»).';
            } else {
                [$raw, $error] = parse_table_text((string) file_get_contents($file['tmp_name']));
            }
        } else {
            $fields = array_keys(import_columns());
            $one = ['_line' => 1];
            foreach ($fields as $field) {
                $one[$field] = input($field);
            }
            $raw = [$one];
        }
        if (!$error) {
            $rows = array_map(fn ($r) => normalize_import_row($r, $defaultMarket, $defaultSource), $raw);
            $rows = classify_rows($rows, $user['id']);
            $token = bin2hex(random_bytes(8));
            $_SESSION['import'] = ['token' => $token, 'rows' => $rows, 'source_type' => $sourceType, 'mode' => $mode];
            render('import-preview', ['pageTitle' => 'Revisar importación', 'active' => 'importar', 'user' => $user, 'rows' => $rows, 'token' => $token, 'mode' => $mode]);
        }
    }
    render('import', ['pageTitle' => 'Importar productos', 'active' => 'importar', 'user' => $user, 'mode' => $mode, 'error' => $error, 'defaultMarket' => $defaultMarket]);
}

function route_import_confirm(array $user): never
{
    if (!is_post()) {
        redirect(url('importar'));
    }
    csrf_check();
    $pending = $_SESSION['import'] ?? null;
    if (!$pending || !hash_equals($pending['token'], input('token'))) {
        flash('error', 'Esa vista previa ya no está disponible. Vuelve a cargar los datos.');
        redirect(url('importar'));
    }
    $rows = $pending['rows'];
    // Ediciones hechas en la vista previa: se vuelven a validar como una fila nueva.
    $edits = $_POST['filas'] ?? [];
    $include = $_POST['incluir'] ?? [];
    foreach ($rows as $i => &$row) {
        if ($row['status'] === 'error' || $row['status'] === 'repetida') {
            continue;
        }
        if (!isset($include[$i])) {
            $row['status'] = 'excluida';
            continue;
        }
        if (isset($edits[$i]) && is_array($edits[$i])) {
            foreach (['title' => 'titulo', 'category' => 'categoria', 'rank_position' => 'puesto'] as $field => $_) {
                $value = trim((string) ($edits[$i][$field] ?? ''));
                if ($field === 'rank_position') {
                    if ($value === '') {
                        $row['rank_position'] = null;
                    } elseif (ctype_digit($value) && (int) $value > 0) {
                        $row['rank_position'] = (int) $value;
                        $row['rank_type'] = $row['rank_type'] ?? 'otro';
                    }
                } else {
                    $row[$field] = $value === '' ? null : mb_substr($value, 0, $field === 'title' ? 400 : 160);
                }
            }
        }
    }
    unset($row);
    $rows = classify_rows(array_map(function ($r) {
        return $r['status'] === 'excluida' ? array_merge($r, ['errors' => ['excluida']]) : $r;
    }, $rows), $user['id']);
    $summary = commit_import($rows, $user['id'], $pending['source_type']);
    unset($_SESSION['import']);
    app_log('info', 'Importación usuario ' . $user['id'] . ': ' . json_encode($summary));
    flash('ok', sprintf('Importación lista: %d productos nuevos, %d capturas guardadas, %d filas omitidas.', $summary['nuevos'], $summary['capturas'], $summary['omitidas']));
    redirect(url('radar', ['orden' => 'reciente']));
}

function route_template(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="plantilla-radar-amazon.csv"');
    echo csv_template();
    exit;
}

function route_demo(array $user): never
{
    if (!is_post()) {
        redirect(url('radar'));
    }
    csrf_check();
    if (input('accion') === 'borrar') {
        $n = delete_demo_sample($user['id']);
        flash('ok', 'Se borró la muestra demo (' . $n . ' productos). Tus datos reales siguen intactos.');
        redirect(url('radar'));
    }
    if ((int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 1', [$user['id']]) === 0) {
        load_demo_sample($user['id']);
    }
    flash('ok', 'Muestra demo cargada. Está separada de tus datos reales y marcada con el sello DEMO.');
    redirect(url('radar', ['datos' => 'demo']));
}

/* ───────────── Comparar ───────────── */

function route_compare(array $user): never
{
    $saved = q_all('SELECT ' . product_select_columns() . ' FROM products p ' . latest_observation_join() . ' WHERE p.user_id = ? AND p.saved_at IS NOT NULL ORDER BY p.is_demo, p.saved_at DESC', [$user['id']]);
    $ids = array_map('intval', (array) ($_GET['ids'] ?? []));
    $ids = array_slice(array_values(array_unique($ids)), 0, 4);
    $selected = array_values(array_filter($saved, fn ($p) => in_array((int) $p['id'], $ids, true)));
    if (!$selected) {
        $selected = array_slice(array_values(array_filter($saved, fn ($p) => !(int) $p['is_demo'])), 0, 3) ?: array_slice($saved, 0, 3);
    }
    $mixed = count(array_unique(array_map(fn ($p) => (int) $p['is_demo'], $selected))) > 1;
    render('compare', ['pageTitle' => 'Comparar', 'active' => 'comparar', 'user' => $user, 'saved' => $saved, 'selected' => $selected, 'mixed' => $mixed]);
}

/* ───────────── Publicaciones ───────────── */

function route_posts(array $user): never
{
    $status = input('estado');
    render('posts', ['pageTitle' => 'Publicaciones', 'active' => 'publicaciones', 'user' => $user, 'posts' => list_posts($user['id'], $status), 'status' => $status,
        'counts' => array_column(q_all('SELECT status, COUNT(*) AS n FROM posts WHERE user_id = ? GROUP BY status', [$user['id']]), 'n', 'status')]);
}

function route_post_edit(array $user): never
{
    $id = ctype_digit(input('id')) ? (int) input('id') : null;
    $post = $id ? get_post($user['id'], $id) : null;
    if ($id && !$post) {
        render_error(404, 'Publicación no encontrada', 'Esa publicación no existe o no es tuya.');
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $action = input('accion');
        if ($action === 'borrar' && $post) {
            delete_post($user['id'], $post['id']);
            flash('ok', 'Publicación borrada.');
            redirect(url('publicaciones'));
        }
        if ($action === 'quitar_imagen' && $post) {
            $media = q_one('SELECT m.* FROM post_media m WHERE m.id = ? AND m.post_id = ?', [(int) input('media'), $post['id']]);
            if ($media) {
                delete_upload($media['path']);
                q('DELETE FROM post_media WHERE id = ?', [$media['id']]);
                flash('ok', 'Imagen quitada.');
            }
            redirect(url('publicacion', ['id' => $post['id']]));
        }
        [$data, $errors] = validate_post_input($user['id']);
        $files = normalize_files($_FILES['imagenes'] ?? null);
        $existing = $post ? count(post_media($post['id'])) : 0;
        if (count($files) + $existing > UPLOAD_MAX_PER_POST) {
            $errors['imagenes'] = 'Máximo ' . UPLOAD_MAX_PER_POST . ' imágenes por publicación.';
        }
        if (!$errors) {
            $postId = save_post($user['id'], $post['id'] ?? null, $data);
            $uploadErrors = [];
            foreach ($files as $file) {
                [$path, $mime, $bytes, $err] = store_image_upload($file, 'posts');
                if ($err) {
                    $uploadErrors[] = $file['name'] . ': ' . $err;
                } elseif ($path) {
                    q('INSERT INTO post_media (post_id, path, mime, bytes, created_at) VALUES (?, ?, ?, ?, ?)', [$postId, $path, $mime, $bytes, now()]);
                }
            }
            flash($uploadErrors ? 'error' : 'ok', $uploadErrors ? 'Publicación guardada, pero algunas imágenes no se subieron: ' . implode(' · ', $uploadErrors) : 'Publicación guardada.');
            redirect(url('publicacion', ['id' => $postId]));
        }
        $post = array_merge($post ?? [], $data);
    }
    if (!$post) {
        $productId = ctype_digit(input('producto')) ? (int) input('producto') : null;
        $post = ['id' => null, 'title' => '', 'body' => '', 'channel' => 'instagram', 'status' => 'borrador', 'scheduled_at' => null, 'video_url' => null, 'published_url' => null, 'product_id' => $productId, 'show_on_profile' => 0];
        if ($productId && ($pr = get_product($user['id'], $productId))) {
            $post['title'] = mb_substr('Recomendación: ' . ($pr['title'] ?: $pr['asin']), 0, 160);
        }
    }
    $products = q_all('SELECT id, title, asin, marketplace, is_demo, saved_at FROM products WHERE user_id = ? ORDER BY CASE WHEN saved_at IS NULL THEN 1 ELSE 0 END, is_demo, title', [$user['id']]);
    $linked = !empty($post['product_id']) ? get_product($user['id'], (int) $post['product_id']) : null;
    render('post-edit', ['pageTitle' => $post['id'] ? 'Editar publicación' : 'Nueva publicación', 'active' => 'publicaciones', 'user' => $user, 'post' => $post, 'errors' => $errors,
        'products' => $products, 'media' => !empty($post['id']) ? post_media((int) $post['id']) : [], 'linked' => $linked,
        'link' => $linked ? outbound_link($linked, affiliate_tags_for($user['id'])) : null]);
}

function normalize_files($files): array
{
    if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
        return [];
    }
    $out = [];
    foreach ($files['name'] as $i => $name) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = ['name' => (string) $name, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
    }
    return $out;
}

/* ───────────── Perfil ───────────── */

function route_profile_edit(array $user): never
{
    $errors = [];
    if (is_post()) {
        csrf_check();
        if (input('accion') === 'clave') {
            $row = q_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
            if (!password_verify(secret_input('actual'), $row['password_hash'])) {
                $errors['actual'] = 'La contraseña actual no es correcta.';
            } elseif (($err = validate_password(secret_input('nueva')))) {
                $errors['nueva'] = $err;
            } elseif (secret_input('nueva') !== secret_input('nueva2')) {
                $errors['nueva2'] = 'Las dos contraseñas no coinciden.';
            } else {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password(secret_input('nueva')), $user['id']]);
                session_regenerate_id(true);
                flash('ok', 'Contraseña cambiada.');
                redirect(url('mi_perfil'));
            }
        } else {
            $name = input('display_name');
            $bio = mb_substr(input('bio'), 0, 600);
            $slug = make_slug(input('slug') ?: $name);
            if ($name === '' || mb_strlen($name) > 80) {
                $errors['display_name'] = 'Escribe tu nombre (máximo 80 caracteres).';
            }
            if (strlen($slug) < 3) {
                $errors['slug'] = 'La dirección debe tener al menos 3 letras o números.';
            } elseif (q_value('SELECT id FROM users WHERE slug = ? AND id <> ?', [$slug, $user['id']])) {
                $errors['slug'] = 'Esa dirección ya la usa otra persona.';
            }
            [$avatar, , , $err] = store_image_upload($_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'avatars');
            if ($err) {
                $errors['avatar'] = $err;
            }
            if (!$errors) {
                if ($avatar) {
                    delete_upload($user['avatar_path']);
                } elseif (input('quitar_avatar') === '1') {
                    delete_upload($user['avatar_path']);
                    $avatar = '';
                }
                q('UPDATE users SET display_name = ?, bio = ?, slug = ?, public_enabled = ?, avatar_path = ? WHERE id = ?', [
                    $name, $bio ?: null, $slug, input('public_enabled') === '1' ? 1 : 0, $avatar === '' ? null : ($avatar ?? $user['avatar_path']), $user['id'],
                ]);
                flash('ok', 'Perfil actualizado.');
                redirect(url('mi_perfil'));
            } elseif ($avatar) {
                delete_upload($avatar);
            }
            $user = array_merge($user, ['display_name' => $name, 'bio' => $bio, 'slug' => $slug, 'public_enabled' => input('public_enabled') === '1' ? 1 : 0]);
        }
    }
    $publicCount = count(public_posts($user['id']));
    render('profile-edit', ['pageTitle' => 'Mi perfil', 'active' => 'mi_perfil', 'user' => $user, 'errors' => $errors, 'publicCount' => $publicCount,
        'stats' => ['products' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0', [$user['id']]), 'saved' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND saved_at IS NOT NULL AND is_demo = 0', [$user['id']])]]);
}

function route_public_profile(): never
{
    $slug = make_slug(input('u'));
    $owner = q_one('SELECT id, display_name, slug, bio, avatar_path, public_enabled FROM users WHERE slug = ?', [$slug]);
    $viewer = current_user();
    $isOwner = $viewer && $owner && $viewer['id'] === (int) $owner['id'];
    if (!$owner || (!(int) $owner['public_enabled'] && !$isOwner)) {
        render_error(404, 'Perfil no disponible', 'Este perfil no existe o su dueño todavía no lo ha hecho público.');
    }
    $posts = public_posts((int) $owner['id']);
    $tags = affiliate_tags_for((int) $owner['id']);
    $hasAffiliate = false;
    foreach ($posts as &$post) {
        $post['link'] = $post['product_id'] ? outbound_link(['is_demo' => $post['is_demo'], 'affiliate_url' => $post['affiliate_url'], 'marketplace' => $post['marketplace'], 'asin' => $post['asin']], $tags) : null;
        $hasAffiliate = $hasAffiliate || in_array($post['link']['kind'] ?? null, ['propio', 'etiqueta'], true);
        $post['media'] = post_media((int) $post['id']);
    }
    unset($post);
    header('Cache-Control: public, max-age=300');
    render('public-profile', ['pageTitle' => $owner['display_name'], 'owner' => $owner, 'posts' => $posts, 'hasAffiliate' => $hasAffiliate, 'isOwner' => $isOwner], 'public');
}

/** Sirve imágenes subidas: avatares de perfiles públicos o propios; imágenes de publicaciones públicas o propias. */
function route_media(): never
{
    $rel = input('f');
    $path = upload_path($rel);
    $viewer = current_user();
    $allowed = false;
    if ($path && str_starts_with($rel, 'avatars/')) {
        $owner = q_one('SELECT id, public_enabled FROM users WHERE avatar_path = ?', [$rel]);
        $allowed = $owner && ((int) $owner['public_enabled'] || ($viewer && $viewer['id'] === (int) $owner['id']));
    } elseif ($path) {
        $row = q_one('SELECT p.user_id, p.status, p.show_on_profile, u.public_enabled FROM post_media m JOIN posts p ON p.id = m.post_id JOIN users u ON u.id = p.user_id WHERE m.path = ?', [$rel]);
        $allowed = $row && (($viewer && $viewer['id'] === (int) $row['user_id']) || ($row['status'] === 'publicado' && (int) $row['show_on_profile'] && (int) $row['public_enabled']));
    }
    if (!$allowed) {
        http_response_code(404);
        exit;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    header('Content-Type: ' . (isset(allowed_image_types()[$mime]) ? $mime : 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    header("Content-Security-Policy: default-src 'none'");
    readfile($path);
    exit;
}

/* ───────────── Afiliación ───────────── */

function route_affiliate(array $user): never
{
    $errors = [];
    if (is_post()) {
        csrf_check();
        $market = input('marketplace');
        $tag = input('tag');
        if (!isset(marketplaces()[$market])) {
            $errors['marketplace'] = 'Elige un mercado.';
        } elseif (input('accion') === 'quitar') {
            q('DELETE FROM affiliate_tags WHERE user_id = ? AND marketplace = ?', [$user['id'], $market]);
            flash('ok', 'Identificador quitado para ' . $market . '. Los enlaces de ese mercado vuelven a salir sin afiliado.');
            redirect(url('afiliacion'));
        } elseif (!valid_affiliate_tag($tag)) {
            $errors['tag'] = 'El identificador solo admite letras, números, punto, guion y guion bajo (por ejemplo: minombre-20). Cópialo tal cual de tu cuenta de Afiliados.';
        } else {
            if (q_value('SELECT id FROM affiliate_tags WHERE user_id = ? AND marketplace = ?', [$user['id'], $market])) {
                q('UPDATE affiliate_tags SET tag = ?, updated_at = ? WHERE user_id = ? AND marketplace = ?', [$tag, now(), $user['id'], $market]);
            } else {
                q('INSERT INTO affiliate_tags (user_id, marketplace, tag, updated_at) VALUES (?, ?, ?, ?)', [$user['id'], $market, $tag, now()]);
            }
            flash('ok', 'Identificador guardado para ' . $market . '.');
            redirect(url('afiliacion'));
        }
    }
    $rows = q_all('SELECT marketplace, tag, updated_at FROM affiliate_tags WHERE user_id = ? ORDER BY marketplace', [$user['id']]);
    $usedMarkets = user_markets($user['id'], false);
    render('affiliate', ['pageTitle' => 'Afiliación', 'active' => 'afiliacion', 'user' => $user, 'rows' => $rows, 'errors' => $errors, 'usedMarkets' => $usedMarkets,
        'ownLinks' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND affiliate_url IS NOT NULL', [$user['id']])]);
}

/* ───────────── Invitaciones (administración) ───────────── */

function route_invites(array $user): never
{
    require_admin();
    $newCode = null;
    if (is_post()) {
        csrf_check();
        if (input('accion') === 'anular') {
            q('DELETE FROM invites WHERE id = ? AND used_by IS NULL', [(int) input('id')]);
            flash('ok', 'Invitación anulada.');
            redirect(url('invitaciones'));
        }
        $days = max(1, min(60, (int) input('dias', '14')));
        $newCode = new_invite_code();
        q('INSERT INTO invites (code, note, created_by, expires_at, created_at) VALUES (?, ?, ?, ?, ?)', [$newCode, mb_substr(input('nota'), 0, 120) ?: null, $user['id'], date('Y-m-d H:i:s', time() + $days * 86400), now()]);
    }
    $invites = q_all('SELECT i.*, u.display_name AS used_name FROM invites i LEFT JOIN users u ON u.id = i.used_by ORDER BY i.created_at DESC LIMIT 100');
    $users = q_all('SELECT id, display_name, email, slug, public_enabled, is_admin, created_at FROM users ORDER BY created_at');
    render('invites', ['pageTitle' => 'Invitaciones', 'active' => 'invitaciones', 'user' => $user, 'invites' => $invites, 'newCode' => $newCode, 'users' => $users]);
}

/* ───────────── Ayuda ───────────── */

function route_help(array $user): never
{
    $tags = affiliate_tags_for((int) $user['id']);
    render('help', [
        'pageTitle' => 'Ayuda',
        'active' => 'ayuda',
        'user' => $user,
        'hasTags' => (bool) $tags,
        'publicUrl' => rtrim((string) cfg('base_url', ''), '/') . '/' . url('perfil', ['u' => $user['slug']]),
    ]);
}
