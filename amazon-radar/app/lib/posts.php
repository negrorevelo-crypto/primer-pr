<?php
declare(strict_types=1);

function list_posts(int $userId, string $status = ''): array
{
    $sql = 'SELECT ps.*, p.title AS product_title, p.asin, p.marketplace, p.is_demo AS product_is_demo,
            (SELECT COUNT(*) FROM post_media m WHERE m.post_id = ps.id) AS media_count
            FROM posts ps LEFT JOIN products p ON p.id = ps.product_id WHERE ps.user_id = ?';
    $params = [$userId];
    if (isset(post_statuses()[$status])) {
        $sql .= ' AND ps.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY CASE WHEN ps.scheduled_at IS NULL THEN 1 ELSE 0 END, ps.scheduled_at ASC, ps.updated_at DESC';
    return q_all($sql, $params);
}

function get_post(int $userId, int $postId): ?array
{
    return q_one('SELECT * FROM posts WHERE id = ? AND user_id = ?', [$postId, $userId]);
}

function post_media(int $postId): array
{
    return q_all('SELECT * FROM post_media WHERE post_id = ? ORDER BY id', [$postId]);
}

/** Valida el formulario de publicación. Devuelve [datos, errores]. */
function validate_post_input(int $userId): array
{
    $errors = [];
    $data = [
        'title' => mb_substr(input('title'), 0, 160),
        'body' => mb_substr(input('body'), 0, 5000),
        'channel' => input('channel'),
        'status' => input('status', 'borrador'),
        'scheduled_at' => null,
        'video_url' => input('video_url'),
        'published_url' => input('published_url'),
        'product_id' => ctype_digit(input('product_id')) ? (int) input('product_id') : null,
        'show_on_profile' => input('show_on_profile') === '1' ? 1 : 0,
    ];
    if ($data['title'] === '') {
        $errors['title'] = 'Ponle un nombre interno a la publicación.';
    }
    if (!isset(channels()[$data['channel']])) {
        $errors['channel'] = 'Elige un canal.';
    }
    if (!isset(post_statuses()[$data['status']])) {
        $data['status'] = 'borrador';
    }
    $when = input('scheduled_at');
    if ($when !== '') {
        $ts = strtotime(str_replace('T', ' ', $when));
        if ($ts === false) {
            $errors['scheduled_at'] = 'La fecha no es válida.';
        } else {
            $data['scheduled_at'] = date('Y-m-d H:i:s', $ts);
        }
    }
    foreach (['video_url' => 'del video', 'published_url' => 'de la publicación'] as $field => $label) {
        if ($data[$field] === '') {
            $data[$field] = null;
        } elseif (!filter_var($data[$field], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $data[$field]) || mb_strlen($data[$field]) > 600) {
            $errors[$field] = 'El enlace ' . $label . ' no es válido (debe empezar por https://).';
        }
    }
    if ($data['product_id'] !== null) {
        $product = q_one('SELECT id, is_demo FROM products WHERE id = ? AND user_id = ?', [$data['product_id'], $userId]);
        if (!$product) {
            $errors['product_id'] = 'Ese producto no está en tu radar.';
        } elseif ((int) $product['is_demo'] && $data['show_on_profile']) {
            $errors['show_on_profile'] = 'Un producto demo no puede salir en tu perfil público.';
        }
    }
    if ($data['show_on_profile'] && $data['status'] !== 'publicado') {
        $errors['show_on_profile'] = 'Solo las publicaciones marcadas como «Publicado» pueden salir en tu perfil público.';
    }
    return [$data, $errors];
}

function save_post(int $userId, ?int $postId, array $data): int
{
    if ($postId) {
        q('UPDATE posts SET product_id = ?, title = ?, body = ?, channel = ?, scheduled_at = ?, status = ?, video_url = ?, published_url = ?, show_on_profile = ?, updated_at = ? WHERE id = ? AND user_id = ?', [
            $data['product_id'], $data['title'], $data['body'], $data['channel'], $data['scheduled_at'], $data['status'], $data['video_url'], $data['published_url'], $data['show_on_profile'], now(), $postId, $userId,
        ]);
        return $postId;
    }
    q('INSERT INTO posts (user_id, product_id, title, body, channel, scheduled_at, status, video_url, published_url, show_on_profile, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $userId, $data['product_id'], $data['title'], $data['body'], $data['channel'], $data['scheduled_at'], $data['status'], $data['video_url'], $data['published_url'], $data['show_on_profile'], now(), now(),
    ]);
    return (int) db()->lastInsertId();
}

function delete_post(int $userId, int $postId): void
{
    foreach (q_all('SELECT m.path FROM post_media m JOIN posts p ON p.id = m.post_id WHERE p.id = ? AND p.user_id = ?', [$postId, $userId]) as $m) {
        delete_upload($m['path']);
    }
    q('DELETE FROM posts WHERE id = ? AND user_id = ?', [$postId, $userId]);
}

function public_posts(int $userId): array
{
    return q_all('SELECT ps.id, ps.title, ps.body, ps.channel, ps.published_url, ps.video_url, ps.updated_at, p.id AS product_id, p.title AS product_title, p.marketplace, p.asin, p.affiliate_url, p.is_demo
        FROM posts ps LEFT JOIN products p ON p.id = ps.product_id
        WHERE ps.user_id = ? AND ps.status = \'publicado\' AND ps.show_on_profile = 1 AND (p.id IS NULL OR p.is_demo = 0)
        ORDER BY ps.updated_at DESC LIMIT 60', [$userId]);
}
