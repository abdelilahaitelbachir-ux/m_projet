<?php
/**
 * Composants UI réutilisables (équivalents PHP des composants React d'origine).
 * Utilise e() de functions.php. CSS : assets/css/components.css · JS : assets/js/components.js
 *
 *  ui_ticket()           → Ticket (billet à encoches + tilt)
 *  ui_hold_button()      → HoldToConfirmButton (annulation par appui long, via API)
 *  ui_receipt_printer()  → ReceiptPrinter (reçu qui s'imprime)
 *  ui_scroll_fade_start()/ui_scroll_fade_end() → ScrollFadeList
 *  ui_tactile_button()   → TactileButton
 */
require_once __DIR__ . '/functions.php';

function ui_css_length($v): string {
    return is_numeric($v) ? ((float)$v . 'px') : (string)$v;
}

/**
 * $o : body (HTML), stub (HTML), paper, ink, corner_size, notch_size, stub_height,
 *      tilt (bool), class, aria_label
 * body/stub sont du HTML déjà échappé par l'appelant (utiliser e()).
 */
function ui_ticket(array $o): string {
    $vars = [
        '--ticket-paper'       => $o['paper'] ?? null,
        '--ticket-ink'         => $o['ink'] ?? null,
        '--ticket-corner-size' => isset($o['corner_size']) ? ui_css_length($o['corner_size']) : null,
        '--ticket-notch-size'  => isset($o['notch_size']) ? ui_css_length($o['notch_size']) : null,
        '--ticket-stub-height' => isset($o['stub_height']) ? ui_css_length($o['stub_height']) : null,
    ];
    $style = '';
    foreach ($vars as $k => $v) {
        if ($v !== null && $v !== '') $style .= $k . ':' . $v . ';';
    }
    $tilt  = ($o['tilt'] ?? true) ? ' data-tilt' : '';
    $label = isset($o['aria_label']) ? ' aria-label="' . e($o['aria_label']) . '"' : '';
    return '<div class="ticket ' . e($o['class'] ?? '') . '"' . $tilt . ($style ? ' style="' . e($style) . '"' : '') . '>'
         . '<div class="ticket-tilt"><article class="ticket-card"' . $label . '>'
         . '<div class="ticket-body">' . ($o['body'] ?? '') . '</div>'
         . '<div class="ticket-stub">' . ($o['stub'] ?? '') . '</div>'
         . '</article></div></div>';
}

/** Bouton « maintenir pour annuler ». Le JS appelle api/cancel-booking.php avec $ref. */
function ui_hold_button(string $ref, string $label = 'Maintenir pour annuler', int $duration = 1600): string {
    return '<div class="ticket-actions"><button type="button" class="hold-btn" data-hold-cancel'
         . ' data-ref="' . e($ref) . '" data-duration="' . (int)$duration . '">' . e($label) . '</button></div>';
}

/**
 * $o : title, subtitle, lines (['Libellé' => 'Valeur', ...]), total ([libellé, valeur]),
 *      footer, feed ('stepped'|'smooth'), animate (bool), header_left, header_right
 */
function ui_receipt_printer(array $o): string {
    $feed    = ($o['feed'] ?? 'stepped') === 'smooth' ? 'smooth' : 'stepped';
    $animate = ($o['animate'] ?? true) ? 'true' : 'false';
    $html  = '<section class="rp" aria-label="Reçu" data-receipt-printer data-stage="processing" data-feed="' . $feed . '" data-animate="' . $animate . '">';
    $html .= '<div class="rp-machine"><div class="rp-header"><span>' . e($o['header_left'] ?? 'AIRFLY') . '</span><span>' . e($o['header_right'] ?? 'PRINT') . '</span></div>';
    $html .= '<div class="rp-screen"><div class="rp-status"><span class="rp-status-icon" aria-hidden="true"><span class="rp-spinner"></span><span class="rp-check">✓</span></span>';
    $html .= '<div class="rp-status-text" role="status" aria-live="polite">Traitement de votre réservation</div></div></div>';
    $html .= '<div class="rp-slot" aria-hidden="true"></div></div>';
    $html .= '<div class="rp-output"><div class="rp-feed"><article class="rp-paper">';
    $html .= '<h3>' . e($o['title'] ?? 'AIRFLY') . '</h3><div class="rp-sub">' . e($o['subtitle'] ?? '') . '</div><hr>';
    foreach (($o['lines'] ?? []) as $k => $v) {
        $html .= '<div class="rp-line"><span>' . e($k) . '</span><span>' . e($v) . '</span></div>';
    }
    if (!empty($o['total'])) {
        $html .= '<hr><div class="rp-line rp-total"><span>' . e($o['total'][0]) . '</span><span>' . e($o['total'][1]) . '</span></div>';
    }
    if (!empty($o['footer'])) $html .= '<div class="rp-thanks">' . e($o['footer']) . '</div>';
    $html .= '</article></div></div></section>';
    return '<div class="rp-wrap">' . $html . '</div>';
}

/** Ouvre une liste avec fondus en haut/bas. Fermer avec ui_scroll_fade_end(). */
function ui_scroll_fade_start(int $maxFade = 76): string {
    return '<div class="sfl" data-scroll-fade data-max-fade="' . $maxFade . '"><div class="sfl-scroll">';
}
function ui_scroll_fade_end(): string {
    return '</div></div>';
}

/** $o : href (sinon <button>), size ('sm'|'md'), class, icon (HTML) */
function ui_tactile_button(string $label, array $o = []): string {
    $cls = 'tactile-btn tactile-' . (($o['size'] ?? 'md') === 'sm' ? 'sm' : 'md') . ' ' . e($o['class'] ?? '');
    $inner = '<span>' . e($label) . '</span>' . ($o['icon'] ?? '');
    if (!empty($o['href'])) {
        return '<a class="' . $cls . '" href="' . e($o['href']) . '">' . $inner . '</a>';
    }
    return '<button type="' . e($o['type'] ?? 'button') . '" class="' . $cls . '">' . $inner . '</button>';
}
