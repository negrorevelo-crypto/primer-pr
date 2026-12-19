<?php
declare(strict_types=1);

/**
 * Mercados de Amazon. La clave es el dominio sin "www." y es lo que se guarda en la base.
 * La moneda es la habitual del mercado; un precio importado conserva la moneda que traiga.
 */
function marketplaces(): array
{
    return [
        'amazon.com'    => ['name' => 'Estados Unidos', 'currency' => 'USD'],
        'amazon.com.mx' => ['name' => 'México', 'currency' => 'MXN'],
        'amazon.com.br' => ['name' => 'Brasil', 'currency' => 'BRL'],
        'amazon.ca'     => ['name' => 'Canadá', 'currency' => 'CAD'],
        'amazon.es'     => ['name' => 'España', 'currency' => 'EUR'],
        'amazon.co.uk'  => ['name' => 'Reino Unido', 'currency' => 'GBP'],
        'amazon.de'     => ['name' => 'Alemania', 'currency' => 'EUR'],
        'amazon.fr'     => ['name' => 'Francia', 'currency' => 'EUR'],
        'amazon.it'     => ['name' => 'Italia', 'currency' => 'EUR'],
        'amazon.nl'     => ['name' => 'Países Bajos', 'currency' => 'EUR'],
        'amazon.com.be' => ['name' => 'Bélgica', 'currency' => 'EUR'],
        'amazon.se'     => ['name' => 'Suecia', 'currency' => 'SEK'],
        'amazon.pl'     => ['name' => 'Polonia', 'currency' => 'PLN'],
        'amazon.com.tr' => ['name' => 'Turquía', 'currency' => 'TRY'],
        'amazon.ae'     => ['name' => 'Emiratos Árabes', 'currency' => 'AED'],
        'amazon.sa'     => ['name' => 'Arabia Saudita', 'currency' => 'SAR'],
        'amazon.eg'     => ['name' => 'Egipto', 'currency' => 'EGP'],
        'amazon.in'     => ['name' => 'India', 'currency' => 'INR'],
        'amazon.co.jp'  => ['name' => 'Japón', 'currency' => 'JPY'],
        'amazon.sg'     => ['name' => 'Singapur', 'currency' => 'SGD'],
        'amazon.com.au' => ['name' => 'Australia', 'currency' => 'AUD'],
    ];
}

function marketplace_name(string $key): string
{
    return marketplaces()[$key]['name'] ?? $key;
}

/** Tipos de ranking que Amazon publica en sus listas. "Puesto" siempre es relativo, nunca unidades. */
function rank_types(): array
{
    return [
        'mas_vendidos'   => 'Más vendidos',
        'movimientos'    => 'Productos del momento (Movers & Shakers)',
        'novedades'      => 'Novedades más vendidas',
        'mas_deseados'   => 'Más deseados',
        'mas_regalados'  => 'Más regalados',
        'busqueda'       => 'Posición en una búsqueda',
        'rank_ficha'     => 'Ranking de la ficha del producto (BSR)',
        'otro'           => 'Otro',
    ];
}

function source_types(): array
{
    return [
        'url'    => 'Enlace pegado',
        'pegado' => 'Filas pegadas de una hoja',
        'csv'    => 'Archivo CSV',
        'manual' => 'Alta manual',
        'demo'   => 'Muestra demo',
    ];
}

function channels(): array
{
    return [
        'instagram' => 'Instagram',
        'tiktok'    => 'TikTok',
        'youtube'   => 'YouTube',
        'facebook'  => 'Facebook',
        'whatsapp'  => 'WhatsApp',
        'blog'      => 'Blog o web',
        'otro'      => 'Otro',
    ];
}

function post_statuses(): array
{
    return [
        'borrador'  => 'Borrador',
        'revision'  => 'Listo para revisar',
        'publicado' => 'Publicado',
    ];
}

function valid_asin(string $asin): bool
{
    return (bool) preg_match('/^[A-Z0-9]{10}$/', $asin);
}

/**
 * Lee un enlace de Amazon y saca el mercado y el ASIN, sin visitar la página.
 * Acepta /dp/, /gp/product/, /gp/aw/d/, /product-reviews/, /exec/obidos/ASIN/ y ?asin=.
 * Los enlaces cortos (amzn.to, a.co) no llevan el ASIN dentro: se informan como tal.
 * Devuelve ['marketplace' => ?, 'asin' => ?, 'error' => ?].
 */
function parse_amazon_reference(string $text): array
{
    $text = trim($text);
    $upper = strtoupper($text);
    if (valid_asin($upper)) {
        return ['marketplace' => null, 'asin' => $upper, 'error' => null, 'url' => null];
    }
    if (!preg_match('#^https?://#i', $text)) {
        if (preg_match('#^(www\.|smile\.)?amazon\.#i', $text)) {
            $text = 'https://' . $text;
        } else {
            return ['marketplace' => null, 'asin' => null, 'error' => 'No es un enlace de Amazon ni un ASIN (10 letras o números).', 'url' => null];
        }
    }
    $parts = parse_url($text);
    $host = strtolower($parts['host'] ?? '');
    $host = preg_replace('/^(www\.|smile\.|m\.)/', '', $host);
    if (in_array($host, ['amzn.to', 'a.co', 'amzn.eu', 'amzn.asia'], true)) {
        return ['marketplace' => null, 'asin' => null, 'error' => 'Es un enlace corto: no trae el ASIN. Ábrelo en tu navegador y pega el enlace largo, o escribe el ASIN.', 'url' => null];
    }
    if (!isset(marketplaces()[$host])) {
        return ['marketplace' => null, 'asin' => null, 'error' => 'El dominio ' . $host . ' no es un mercado de Amazon conocido.', 'url' => null];
    }
    $path = $parts['path'] ?? '';
    $asin = null;
    if (preg_match('#/(?:dp|gp/product|gp/aw/d|product-reviews|exec/obidos/ASIN|gp/offer-listing)/([A-Z0-9]{10})(?:[/?]|$)#i', $path . '/', $m)) {
        $asin = strtoupper($m[1]);
    } else {
        parse_str($parts['query'] ?? '', $query);
        $candidate = strtoupper((string) ($query['asin'] ?? $query['ASIN'] ?? ''));
        if (valid_asin($candidate)) {
            $asin = $candidate;
        }
    }
    if (!$asin) {
        return ['marketplace' => $host, 'asin' => null, 'error' => 'El enlace es de ' . $host . ' pero no trae un ASIN (¿es una búsqueda o una lista?).', 'url' => null];
    }
    return ['marketplace' => $host, 'asin' => $asin, 'error' => null, 'url' => product_url($host, $asin)];
}

/** Enlace limpio a la ficha pública, sin parámetros de seguimiento. */
function product_url(string $marketplace, string $asin): string
{
    return 'https://www.' . $marketplace . '/dp/' . rawurlencode($asin);
}

/** Formato del identificador de afiliado (Tracking ID / Store ID). Amazon no ofrece verificación pública. */
function valid_affiliate_tag(string $tag): bool
{
    return (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{1,62}$/', $tag);
}

/** Enlace afiliado que se guardó tal cual (SiteStripe o amzn.to): se acepta solo de dominios de Amazon. */
function valid_affiliate_url(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $url)) {
        return false;
    }
    $host = strtolower(preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)));
    return isset(marketplaces()[$host]) || in_array($host, ['amzn.to', 'a.co', 'amzn.eu', 'amzn.asia'], true);
}

/**
 * Enlace de salida a Amazon para un producto.
 * Prioridad: enlace afiliado guardado por el usuario (sin tocar) > ficha + ?tag= del usuario > ficha sin etiqueta.
 * Devuelve ['url' => ?, 'kind' => 'propio'|'etiqueta'|'sin_afiliado'|null].
 */
function outbound_link(array $product, array $tagsByMarket): array
{
    if ((int) $product['is_demo']) {
        return ['url' => null, 'kind' => null];
    }
    if (!empty($product['affiliate_url'])) {
        return ['url' => $product['affiliate_url'], 'kind' => 'propio'];
    }
    $base = product_url($product['marketplace'], $product['asin']);
    $tag = $tagsByMarket[$product['marketplace']] ?? null;
    if ($tag) {
        return ['url' => $base . '?tag=' . rawurlencode($tag), 'kind' => 'etiqueta'];
    }
    return ['url' => $base, 'kind' => 'sin_afiliado'];
}
