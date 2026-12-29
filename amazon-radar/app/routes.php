<?php
declare(strict_types=1);

function dispatch(string $route): never
{
    if ($route === 'instalar') {
        route_install();
    }
    if (!tables_exist_safe()) {
        render('error', ['pageTitle' => t('err.not_installed_title'), 'title' => t('err.not_installed_heading'), 'message' => t('err.not_installed_text'), 'detail' => null, 'installLink' => true], 'plain', 503);
    }
    $public = [
        'entrar' => 'route_login',
        'registro' => 'route_register',
        'salir' => 'route_logout',
        'perfil' => 'route_public_profile',
        'media' => 'route_media',
        'plantilla' => 'route_template',
        'idioma' => 'route_language',
    ];
    $private = [
        '' => 'route_dashboard',
        'panel' => 'route_dashboard',
        'radar' => 'route_radar',
        'guardar' => 'route_toggle_save',
        'producto' => 'route_product',
        'captura' => 'route_capture_edit',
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
    render_error(404, t('err.404_title'), t('err.404_text'));
}

/* ───────────── Instalación ───────────── */

function route_install(): never
{
    $token = (string) cfg('setup_token', '');
    $installed = tables_exist_safe() && (int) q_value('SELECT COUNT(*) FROM users') > 0;
    if ($installed) {
        // Ya instalado: solo permite aplicar migraciones nuevas o recuperar la cuenta de administración, con la clave.
        if (is_post() && input('accion') === 'recuperar') {
            csrf_check();
            $err = null;
            if (setup_token_blocked()) {
                $err = t('auth.too_many', ['minutes' => LOGIN_WINDOW_MINUTES]);
            } elseif ($token === '' || !hash_equals($token, secret_input('token'))) {
                record_failed_login('setup-token');
                $err = t('inst.err_token_short');
            } elseif (($pwErr = validate_password(secret_input('password')))) {
                $err = $pwErr;
            } elseif (secret_input('password') !== secret_input('password2')) {
                $err = t('prof.err_pw_match');
            }
            $admin = $err ? null : q_one('SELECT id, email FROM users WHERE is_admin = 1 ORDER BY id LIMIT 1');
            if (!$err && !$admin) {
                $err = t('rec.no_admin');
            }
            if ($err) {
                render('install', ['pageTitle' => t('inst.update'), 'installed' => true, 'recError' => $err], 'plain', 403);
            }
            q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password(secret_input('password')), $admin['id']]);
            q('DELETE FROM login_attempts');
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $admin['id'];
            app_log('warning', 'Contraseña de administración restablecida con setup_token (id ' . $admin['id'] . ').');
            flash('ok', t('rec.done', ['email' => $admin['email']]));
            redirect(url('panel'));
        }
        if (is_post()) {
            csrf_check();
            if ($token === '' || !hash_equals($token, secret_input('token'))) {
                render('install', ['pageTitle' => t('inst.update'), 'installed' => true, 'error' => t('inst.err_token_short')], 'plain', 403);
            }
            $applied = run_migrations();
            render('install', ['pageTitle' => t('inst.update'), 'installed' => true, 'applied' => $applied], 'plain');
        }
        render('install', ['pageTitle' => t('inst.update'), 'installed' => true], 'plain');
    }
    if ($token === '' || str_starts_with($token, 'CAMBIA')) {
        render('install', ['pageTitle' => t('inst.install_btn'), 'installed' => false, 'error' => t('inst.err_token_cfg'), 'blocked' => true], 'plain', 403);
    }
    $error = null;
    $old = ['email' => '', 'name' => ''];
    if (is_post()) {
        csrf_check();
        $old = ['email' => input('email'), 'name' => input('name')];
        if (!hash_equals($token, secret_input('token'))) {
            $error = t('inst.err_token');
        } elseif (secret_input('password') !== secret_input('password2')) {
            $error = t('prof.err_pw_match');
        } else {
            run_migrations();
            [$id, $error] = create_user(input('email'), secret_input('password'), input('name'), true);
            if ($id) {
                session_regenerate_id(true);
                $_SESSION['uid'] = $id;
                app_log('info', 'Instalación completa; cuenta de administración creada (id ' . $id . ').');
                remember_locale(locale());
                flash('ok', t('inst.done'));
                redirect(url('panel'));
            }
        }
    }
    render('install', ['pageTitle' => t('inst.install_btn'), 'installed' => false, 'error' => $error, 'old' => $old], 'plain');
}

/* ───────────── Sesión ───────────── */

function route_login(): never
{
    if (current_user()) {
        redirect(url('panel'));
    }
    $error = null;
    if (is_post()) {
        csrf_check();
        $error = attempt_login(input('email'), secret_input('password'));
        if (!$error) {
            if (!saved_user_locale()) {
                remember_locale(locale()); // primera vez: se guarda el idioma con el que entró
            }
            redirect(url('panel'));
        }
    }
    render('login', ['pageTitle' => t('auth.login'), 'error' => $error, 'email' => input('email')], 'plain');
}

function route_register(): never
{
    $code = strtoupper(input('codigo'));
    $error = null;
    if (is_post()) {
        csrf_check();
        $invite = find_valid_invite($code);
        if (!$invite) {
            $error = t('auth.bad_invite');
        } elseif (secret_input('password') !== secret_input('password2')) {
            $error = t('prof.err_pw_match');
        } else {
            [$id, $error] = create_user(input('email'), secret_input('password'), input('name'));
            if ($id) {
                q('UPDATE invites SET used_by = ?, used_at = ? WHERE id = ? AND used_by IS NULL', [$id, now(), $invite['id']]);
                session_regenerate_id(true);
                $_SESSION['uid'] = $id;
                remember_locale(locale());
                flash('ok', t('auth.welcome'));
                redirect(url('panel'));
            }
        }
    }
    render('register', ['pageTitle' => t('auth.register'), 'error' => $error, 'code' => $code, 'old' => ['email' => input('email'), 'name' => input('name')]], 'plain');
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

function route_dashboard(array $user): never
{
    $stats = dashboard_stats($user['id']);
    $chartable = chartable_products($user['id']);
    $chosen = (int) input('p');
    if (!isset($chartable[$chosen])) {
        $chosen = (int) (array_key_first($chartable) ?? 0);
    }
    render('panel', [
        'pageTitle' => t('nav.dashboard'), 'active' => 'panel', 'user' => $user, 'stats' => $stats,
        'chartable' => $chartable, 'chosen' => $chosen, 'series' => $chosen ? rank_series($user['id'], $chosen) : [],
        'markets' => market_split($user['id']), 'captures' => latest_captures($user['id']),
        'categories' => user_categories($user['id'], false), 'marketList' => user_markets($user['id'], false),
        'demoCount' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 1', [$user['id']]),
    ]);
}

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
        'pageTitle' => $f['guardados'] ? t('nav.saved') : t('nav.products'),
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
        $ok ? json_out(['ok' => true, 'saved' => $save]) : json_out(['ok' => false, 'error' => t('msg.product_missing')], 404);
    }
    flash($ok ? 'ok' : 'error', $ok ? ($save ? t('msg.saved') : t('msg.unsaved')) : t('msg.product_missing'));
    $back = input('volver');
    redirect(str_starts_with($back, 'index.php') ? $back : url('radar'));
}

function route_product(array $user): never
{
    $id = (int) input('id');
    $product = get_product($user['id'], $id);
    if (!$product) {
        render_error(404, t('prod.not_found_title'), t('prod.not_found_text'));
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $action = input('accion');
        if ($action === 'borrar') {
            delete_product($user['id'], $id);
            flash('ok', t('msg.product_deleted'));
            redirect(url('radar', $product['is_demo'] ? ['datos' => 'demo'] : []));
        }
        if ($action === 'borrar_captura') {
            q('DELETE FROM observations WHERE id = ? AND product_id = ?', [(int) input('obs'), $id]);
            flash('ok', t('msg.capture_deleted'));
            redirect(url('producto', ['id' => $id]));
        }
        // Edición de los datos del producto (no de las capturas: esas son lo que se vio en una fecha).
        $title = mb_substr(input('title'), 0, 400);
        $category = mb_substr(input('category'), 0, 160);
        $image = input('image_url');
        $aff = input('affiliate_url');
        $notes = mb_substr(input('notes'), 0, 2000);
        if ($image !== '' && (!filter_var($image, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($image), 'https://'))) {
            $errors['image_url'] = t('prod.err_image');
        }
        if ($aff !== '' && !valid_affiliate_url($aff)) {
            $errors['affiliate_url'] = t('prod.err_aff');
        }
        if ($aff !== '' && (int) $product['is_demo']) {
            $errors['affiliate_url'] = t('prod.err_aff_demo');
        }
        if (!$errors) {
            q('UPDATE products SET title = ?, category = ?, image_url = ?, affiliate_url = ?, notes = ?, updated_at = ? WHERE id = ? AND user_id = ?', [
                $title ?: null, $category ?: null, $image ?: null, $aff ?: null, $notes ?: null, now(), $id, $user['id'],
            ]);
            flash('ok', t('msg.changes_saved'));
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

/** Corrige una captura (lo que se vio en una fecha) sin borrarla. */
function route_capture_edit(array $user): never
{
    $id = (int) input('id');
    $product = get_product($user['id'], $id);
    $obs = $product ? q_one('SELECT * FROM observations WHERE id = ? AND product_id = ?', [(int) input('obs'), $id]) : null;
    if (!$obs) {
        render_error(404, t('prod.not_found_title'), t('prod.not_found_text'));
    }
    $errors = [];
    $values = [
        'fecha_consulta' => substr((string) $obs['observed_at'], 0, 10),
        'fuente' => (string) $obs['source_name'],
        'tipo_ranking' => (string) $obs['rank_type'],
        'categoria_ranking' => (string) $obs['rank_category'],
        'puesto' => $obs['rank_position'] !== null ? (string) $obs['rank_position'] : '',
        'precio' => $obs['price_amount'] !== null ? numero($obs['price_amount'], 2) : '',
        'moneda' => (string) $obs['price_currency'],
        'valoracion' => $obs['rating'] !== null ? numero($obs['rating'], 1) : '',
        'num_resenas' => $obs['review_count'] !== null ? (string) $obs['review_count'] : '',
        'compras_amazon' => (string) $obs['bought_badge'],
    ];
    if (is_post()) {
        csrf_check();
        foreach (array_keys($values) as $k) {
            $values[$k] = input($k);
        }
        if ($values['fecha_consulta'] === '') {
            $errors[] = t('cap.need_date');
        }
        $row = normalize_import_row($values + ['asin' => $product['asin'], 'marketplace' => $product['marketplace']], $product['marketplace'], '');
        $errors = array_merge($errors, $row['errors']);
        if (!$errors) {
            // Si la fecha no cambió, se conserva la hora original de la captura.
            $observed = substr((string) $obs['observed_at'], 0, 10) === substr((string) $row['observed_at'], 0, 10) ? $obs['observed_at'] : $row['observed_at'];
            q('UPDATE observations SET observed_at = ?, source_name = ?, rank_type = ?, rank_category = ?, rank_position = ?, price_amount = ?, price_currency = ?, rating = ?, review_count = ?, bought_badge = ? WHERE id = ? AND product_id = ?', [
                $observed, $row['source_name'] ?: null, $row['rank_type'], $row['rank_category'], $row['rank_position'],
                $row['price_amount'], $row['price_currency'], $row['rating'], $row['review_count'], $row['bought_badge'], $obs['id'], $id,
            ]);
            q('UPDATE products SET updated_at = ? WHERE id = ? AND user_id = ?', [now(), $id, $user['id']]);
            flash('ok', t('msg.capture_updated'));
            redirect(url('producto', ['id' => $id]));
        }
    }
    render('capture-edit', ['pageTitle' => t('cap.title'), 'active' => 'radar', 'user' => $user, 'p' => $product, 'obs' => $obs, 'v' => $values, 'errors' => $errors]);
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
                $error = t('msg.paste_one');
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
                $error = t('msg.choose_csv');
            } elseif ($file['size'] > IMPORT_MAX_BYTES) {
                $error = t('imp.too_big');
            } elseif (!preg_match('/\.(csv|txt|tsv)$/i', (string) $file['name'])) {
                $error = t('msg.csv_ext');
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
            render('import-preview', ['pageTitle' => t('prev.title'), 'active' => 'importar', 'user' => $user, 'rows' => $rows, 'token' => $token, 'mode' => $mode]);
        }
    }
    render('import', ['pageTitle' => t('radar.import_btn'), 'active' => 'importar', 'user' => $user, 'mode' => $mode, 'error' => $error, 'defaultMarket' => $defaultMarket]);
}

function route_import_confirm(array $user): never
{
    if (!is_post()) {
        redirect(url('importar'));
    }
    csrf_check();
    $pending = $_SESSION['import'] ?? null;
    if (!$pending || !hash_equals($pending['token'], input('token'))) {
        flash('error', t('msg.preview_gone'));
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
    flash('ok', t('msg.import_done', ['new' => numero($summary['nuevos']), 'captures' => numero($summary['capturas']), 'skipped' => numero($summary['omitidas'])]));
    redirect(url('radar', ['orden' => 'reciente']));
}

function route_template(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . t('csv.file_name') . '"');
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
        flash('ok', tn('msg.demo_deleted', (int) $n));
        redirect(url('radar'));
    }
    if ((int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 1', [$user['id']]) === 0) {
        load_demo_sample($user['id']);
    }
    flash('ok', t('msg.demo_loaded'));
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
    render('compare', ['pageTitle' => t('nav.compare'), 'active' => 'comparar', 'user' => $user, 'saved' => $saved, 'selected' => $selected, 'mixed' => $mixed]);
}

/* ───────────── Publicaciones ───────────── */

function route_posts(array $user): never
{
    $status = input('estado');
    render('posts', ['pageTitle' => t('nav.posts'), 'active' => 'publicaciones', 'user' => $user, 'posts' => list_posts($user['id'], $status), 'status' => $status,
        'counts' => array_column(q_all('SELECT status, COUNT(*) AS n FROM posts WHERE user_id = ? GROUP BY status', [$user['id']]), 'n', 'status')]);
}

function route_post_edit(array $user): never
{
    $id = ctype_digit(input('id')) ? (int) input('id') : null;
    $post = $id ? get_post($user['id'], $id) : null;
    if ($id && !$post) {
        render_error(404, t('posts.not_found_title'), t('posts.not_found_text'));
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $action = input('accion');
        if ($action === 'borrar' && $post) {
            delete_post($user['id'], $post['id']);
            flash('ok', t('msg.post_deleted'));
            redirect(url('publicaciones'));
        }
        if ($action === 'quitar_imagen' && $post) {
            $media = q_one('SELECT m.* FROM post_media m WHERE m.id = ? AND m.post_id = ?', [(int) input('media'), $post['id']]);
            if ($media) {
                delete_upload($media['path']);
                q('DELETE FROM post_media WHERE id = ?', [$media['id']]);
                flash('ok', t('msg.image_removed'));
            }
            redirect(url('publicacion', ['id' => $post['id']]));
        }
        [$data, $errors] = validate_post_input($user['id']);
        $files = normalize_files($_FILES['imagenes'] ?? null);
        $existing = $post ? count(post_media($post['id'])) : 0;
        if (count($files) + $existing > UPLOAD_MAX_PER_POST) {
            $errors['imagenes'] = t('posts.too_many_images', ['max' => UPLOAD_MAX_PER_POST]);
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
            flash($uploadErrors ? 'error' : 'ok', $uploadErrors ? t('msg.post_saved_partial', ['errors' => implode(' · ', $uploadErrors)]) : t('msg.post_saved'));
            redirect(url('publicacion', ['id' => $postId]));
        }
        $post = array_merge($post ?? [], $data);
    }
    if (!$post) {
        $productId = ctype_digit(input('producto')) ? (int) input('producto') : null;
        $post = ['id' => null, 'title' => '', 'body' => '', 'channel' => 'instagram', 'status' => 'borrador', 'scheduled_at' => null, 'video_url' => null, 'published_url' => null, 'product_id' => $productId, 'show_on_profile' => 0];
        if ($productId && ($pr = get_product($user['id'], $productId))) {
            $post['title'] = mb_substr(t('posts.default_title', ['product' => $pr['title'] ?: $pr['asin']]), 0, 160);
        }
    }
    $products = q_all('SELECT id, title, asin, marketplace, is_demo, saved_at FROM products WHERE user_id = ? ORDER BY CASE WHEN saved_at IS NULL THEN 1 ELSE 0 END, is_demo, title', [$user['id']]);
    $linked = !empty($post['product_id']) ? get_product($user['id'], (int) $post['product_id']) : null;
    render('post-edit', ['pageTitle' => $post['id'] ? t('posts.edit_title') : t('posts.new'), 'active' => 'publicaciones', 'user' => $user, 'post' => $post, 'errors' => $errors,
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
                $errors['actual'] = t('prof.err_pw_current');
            } elseif (($err = validate_password(secret_input('nueva')))) {
                $errors['nueva'] = $err;
            } elseif (secret_input('nueva') !== secret_input('nueva2')) {
                $errors['nueva2'] = t('prof.err_pw_match');
            } else {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password(secret_input('nueva')), $user['id']]);
                session_regenerate_id(true);
                flash('ok', t('prof.pw_changed'));
                redirect(url('mi_perfil'));
            }
        } else {
            $name = input('display_name');
            $bio = mb_substr(input('bio'), 0, 600);
            $slug = make_slug(input('slug') ?: $name);
            if ($name === '' || mb_strlen($name) > 80) {
                $errors['display_name'] = t('prof.err_name');
            }
            if (strlen($slug) < 3) {
                $errors['slug'] = t('prof.err_slug_short');
            } elseif (q_value('SELECT id FROM users WHERE slug = ? AND id <> ?', [$slug, $user['id']])) {
                $errors['slug'] = t('prof.err_slug_taken');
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
                flash('ok', t('prof.updated'));
                redirect(url('mi_perfil'));
            } elseif ($avatar) {
                delete_upload($avatar);
            }
            $user = array_merge($user, ['display_name' => $name, 'bio' => $bio, 'slug' => $slug, 'public_enabled' => input('public_enabled') === '1' ? 1 : 0]);
        }
    }
    $publicCount = count(public_posts($user['id']));
    render('profile-edit', ['pageTitle' => t('nav.profile'), 'active' => 'mi_perfil', 'user' => $user, 'errors' => $errors, 'publicCount' => $publicCount,
        'stats' => ['products' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0', [$user['id']]), 'saved' => (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND saved_at IS NOT NULL AND is_demo = 0', [$user['id']])]]);
}

function route_public_profile(): never
{
    $slug = make_slug(input('u'));
    $owner = q_one('SELECT id, display_name, slug, bio, avatar_path, public_enabled FROM users WHERE slug = ?', [$slug]);
    $viewer = current_user();
    $isOwner = $viewer && $owner && $viewer['id'] === (int) $owner['id'];
    if (!$owner || (!(int) $owner['public_enabled'] && !$isOwner)) {
        render_error(404, t('pub.unavailable_title'), t('pub.unavailable_text'));
    }
    // Dirección estable por idioma: sin ?lang= es el idioma inicial; nunca depende de la cookie ni del navegador.
    locale(valid_locale(is_string($_GET['lang'] ?? null) ? $_GET['lang'] : null) ?? default_locale());
    $posts = public_posts((int) $owner['id']);
    $tags = affiliate_tags_for((int) $owner['id']);
    $hasAffiliate = false;
    foreach ($posts as &$post) {
        $post['link'] = $post['product_id'] ? outbound_link(['is_demo' => $post['is_demo'], 'affiliate_url' => $post['affiliate_url'], 'marketplace' => $post['marketplace'], 'asin' => $post['asin']], $tags) : null;
        $hasAffiliate = $hasAffiliate || in_array($post['link']['kind'] ?? null, ['propio', 'etiqueta'], true);
        $post['media'] = post_media((int) $post['id']);
    }
    unset($post);
    // Sin caché: la persona que publica debe ver el cambio al recargar.
    header('Cache-Control: no-cache');
    $alternates = [];
    foreach (array_keys(available_locales()) as $code) {
        $alternates[$code] = public_profile_url($owner['slug'], $code, true);
    }
    $alternates['x-default'] = public_profile_url($owner['slug'], default_locale(), true);
    render('public-profile', ['pageTitle' => $owner['display_name'], 'owner' => $owner, 'posts' => $posts, 'hasAffiliate' => $hasAffiliate, 'isOwner' => $isOwner, 'gaps' => $isOwner ? public_page_gaps((int) $owner['id']) : [],
        'alternates' => $alternates, 'canonical' => public_profile_url($owner['slug'], locale(), true), 'metaDescription' => t('pub.meta_description', ['name' => $owner['display_name']])], 'public');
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
            $errors['marketplace'] = t('aff.err_market');
        } elseif (input('accion') === 'quitar') {
            q('DELETE FROM affiliate_tags WHERE user_id = ? AND marketplace = ?', [$user['id'], $market]);
            flash('ok', t('aff.removed', ['market' => $market]));
            redirect(url('afiliacion'));
        } elseif (!valid_affiliate_tag($tag)) {
            $errors['tag'] = t('aff.err_tag');
        } else {
            if (q_value('SELECT id FROM affiliate_tags WHERE user_id = ? AND marketplace = ?', [$user['id'], $market])) {
                q('UPDATE affiliate_tags SET tag = ?, updated_at = ? WHERE user_id = ? AND marketplace = ?', [$tag, now(), $user['id'], $market]);
            } else {
                q('INSERT INTO affiliate_tags (user_id, marketplace, tag, updated_at) VALUES (?, ?, ?, ?)', [$user['id'], $market, $tag, now()]);
            }
            flash('ok', t('aff.saved', ['market' => $market]));
            redirect(url('afiliacion'));
        }
    }
    $rows = q_all('SELECT marketplace, tag, updated_at FROM affiliate_tags WHERE user_id = ? ORDER BY marketplace', [$user['id']]);
    $usedMarkets = user_markets($user['id'], false);
    render('affiliate', ['pageTitle' => t('nav.affiliate'), 'active' => 'afiliacion', 'user' => $user, 'rows' => $rows, 'errors' => $errors, 'usedMarkets' => $usedMarkets,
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
            flash('ok', t('inv.cancelled'));
            redirect(url('invitaciones'));
        }
        $days = max(1, min(60, (int) input('dias', '14')));
        $newCode = new_invite_code();
        q('INSERT INTO invites (code, note, created_by, expires_at, created_at) VALUES (?, ?, ?, ?, ?)', [$newCode, mb_substr(input('nota'), 0, 120) ?: null, $user['id'], date('Y-m-d H:i:s', time() + $days * 86400), now()]);
    }
    $invites = q_all('SELECT i.*, u.display_name AS used_name FROM invites i LEFT JOIN users u ON u.id = i.used_by ORDER BY i.created_at DESC LIMIT 100');
    $users = q_all('SELECT id, display_name, email, slug, public_enabled, is_admin, created_at FROM users ORDER BY created_at');
    render('invites', ['pageTitle' => t('nav.invites'), 'active' => 'invitaciones', 'user' => $user, 'invites' => $invites, 'newCode' => $newCode, 'users' => $users]);
}

/* ───────────── Ayuda ───────────── */

function route_help(array $user): never
{
    $tags = affiliate_tags_for((int) $user['id']);
    render('help', [
        'pageTitle' => t('nav.help'),
        'active' => 'ayuda',
        'user' => $user,
        'hasTags' => (bool) $tags,
        'publicUrl' => public_profile_url($user['slug'], locale(), true),
    ]);
}

/* ───────────── Idioma ───────────── */

/** Cambia el idioma de la interfaz y vuelve a la misma página (con sus filtros). */
function route_language(): never
{
    $code = valid_locale(input('a'));
    if ($code) {
        remember_locale($code);
    }
    redirect(safe_back(input('volver')));
}

/** Dirección pública estable de un perfil en un idioma (el idioma inicial va sin ?lang=). */
function public_profile_url(string $slug, string $code, bool $absolute = false): string
{
    $params = ['u' => $slug];
    if ($code !== default_locale()) {
        $params['lang'] = $code;
    }
    $rel = url('perfil', $params);
    return $absolute ? rtrim((string) cfg('base_url', ''), '/') . '/' . $rel : $rel;
}
