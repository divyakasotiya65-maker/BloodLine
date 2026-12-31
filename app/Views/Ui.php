<?php
/**
 * Ui: small pieces of HTML shared by every page, so that messages, badges, icons, and page
 * headers look the same everywhere. Every value is escaped here unless a comment says otherwise.
 */
final class Ui
{
    public const SUPPORT_EMAIL = 'divyakasotiya65@gmail.com';

    private const ICONS = [
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'drop' => '<path d="M12 2.7 17.7 8.4a8 8 0 1 1-11.3 0z"/>',
        'hospital' => '<path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16M2 21h20M9 21v-4h6v4M12 7v6M9 10h6"/>',
        'swap' => '<path d="m17 3 4 4-4 4M21 7H8M7 21l-4-4 4-4M3 17h13"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'verified' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<circle cx="12" cy="12" r="10"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 16.5h.01"/>',
        'ban' => '<circle cx="12" cy="12" r="10"/><path d="m5 5 14 14"/>',
        'rupee' => '<path d="M6 3h12M6 8h12M6 13h3a5 5 0 0 0 0-10M6 13l9 8"/>',
        'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'headset' => '<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2zM21 16v2a4 4 0 0 1-4 4h-5"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/>',
        'more' => '<circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"/>',
    ];

    public static function icon(string $name, int $size = 18): string
    {
        return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . self::ICONS[$name] . '</svg>';
    }

    /** The light / dark theme button. app.js changes the theme and keeps the label right. */
    public static function themeToggle(): string
    {
        return '<button class="theme-toggle" type="button" data-theme-toggle aria-label="Change theme">'
            . '<span class="moon">' . self::icon('moon', 19) . '</span><span class="sun">' . self::icon('sun', 19) . '</span></button>';
    }

    /** A message box. $type is success, error, warning, or info; an empty message shows nothing. $linkHtml is not escaped. */
    public static function alert(string $type, string $message, string $linkHtml = ''): string
    {
        if ($message === '') {
            return '';
        }
        $type = in_array($type, ['success', 'warning', 'info'], true) ? $type : 'error';
        return '<div class="note note-' . $type . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">'
            . self::icon($type === 'success' ? 'check' : ($type === 'info' ? 'info' : 'alert'), 20)
            . '<div>' . BaseController::e($message) . ($linkHtml !== '' ? ' ' . $linkHtml : '') . '</div></div>';
    }

    /** $tone is green, amber, red, blue, or grey. */
    public static function badge(string $label, string $tone = 'grey', string $icon = ''): string
    {
        return '<span class="badge badge-' . $tone . '">' . ($icon !== '' ? self::icon($icon, 13) : '') . BaseController::e($label) . '</span>';
    }

    /** "Verified" is shown only for hospitals that an administrator checked. */
    public static function hospitalBadge(bool $isVerified): string
    {
        return $isVerified
            ? self::badge('Verified by admin', 'green', 'verified')
            : self::badge('Registered', 'grey');
    }

    public static function requestStatus(array $request): string
    {
        return self::badge($request['status'], BloodRequest::STATUSES[$request['status']])
            . (BloodRequest::isOverdue($request) ? ' ' . self::badge('Needed date passed', 'grey') : '');
    }

    /** Explains every request status under a list of requests. */
    public static function statusHelp(): string
    {
        $parts = [];
        foreach (BloodRequest::STATUS_HELP as $status => $meaning) {
            $parts[] = '<strong>' . BaseController::e($status) . ':</strong> ' . BaseController::e($meaning) . '.';
        }
        return '<p class="hint" style="margin-top:16px;">' . implode(' ', $parts) . '</p>';
    }

    /** The <option> list of a <select>. A saved value that is not in the list is added, so it is not lost. */
    public static function options(array $values, string $selected, string $placeholder = ''): string
    {
        $html = $placeholder !== '' ? '<option value="">' . BaseController::e($placeholder) . '</option>' : '';
        $found = $selected === '';
        foreach ($values as $value) {
            $isSelected = strcasecmp($value, $selected) === 0;
            $found = $found || $isSelected;
            $html .= '<option value="' . BaseController::e($value) . '"' . ($isSelected ? ' selected' : '') . '>' . BaseController::e($value) . '</option>';
        }
        return $found ? $html : $html . '<option value="' . BaseController::e($selected) . '" selected>' . BaseController::e($selected) . '</option>';
    }

    /** The coloured header of a page. $actionsHtml is not escaped. */
    public static function banner(string $eyebrow, string $title, string $text, string $image = '', string $actionsHtml = ''): string
    {
        return '<section class="portal-banner"><div class="container portal-banner-grid' . ($image === '' ? ' no-photo' : '') . '"><div>'
            . '<span class="portal-banner-eyebrow">' . BaseController::e($eyebrow) . '</span>'
            . '<h1>' . BaseController::e($title) . '</h1><p>' . BaseController::e($text) . '</p>'
            . ($actionsHtml !== '' ? '<div class="btn-row">' . $actionsHtml . '</div>' : '') . '</div>'
            . ($image !== '' ? '<div class="portal-banner-photo"><img src="images/' . BaseController::e($image) . '" alt="" width="1344" height="756" loading="lazy"></div>' : '')
            . '</div></section>';
    }

    /** An index.php address from query values. Empty values are left out. The result is escaped for HTML. */
    public static function url(array $query): string
    {
        $query = array_filter($query, static fn($value): bool => $value !== '' && $value !== null);
        return BaseController::e('index.php' . ($query ? '?' . http_build_query($query) : ''));
    }

    /** Previous / Next links. $query holds the page name and the current filters. */
    public static function pagination(int $page, int $total, int $perPage, array $query): string
    {
        $pages = max(1, (int)ceil($total / $perPage));
        if ($pages === 1 && $page === 1) {
            return '';
        }
        $link = static fn(int $target, string $label, bool $enabled): string => $enabled
            ? '<a class="btn btn-white btn-sm" href="' . self::url($query + ['p' => $target]) . '">' . $label . '</a>'
            : '<span class="btn btn-white btn-sm is-disabled" aria-disabled="true">' . $label . '</span>';
        return '<nav class="pagination" aria-label="Pages">' . $link(min($page - 1, $pages), 'Previous', $page > 1)
            . '<span>Page ' . $page . ' of ' . $pages . '</span>' . $link($page + 1, 'Next', $page < $pages) . '</nav>';
    }

    public static function date(?string $date, string $fallback = 'Not given'): string
    {
        return $date ? date('d M Y', strtotime($date)) : $fallback;
    }
}
