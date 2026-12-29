<?php
/**
 * AGREA — a small set of monochrome outline icons (24x24, stroke = currentColor).
 * Used instead of emoji in the navigation, the account menu and the community sidebar.
 */
function agrea_svg_icon(string $name, string $class = ""): string
{
    static $icons = null;
    if ($icons === null) {
        $icons = [
            "home"     => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
            "users"    => '<path d="M16 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="3.5"/><path d="M17 4.5a3.5 3.5 0 0 1 0 6.8"/><path d="M21 20v-2a4 4 0 0 0-3-3.8"/>',
            "leaf"     => '<path d="M5 19C5 10 10 5 20 4c0 10-5 15-15 15"/><path d="M5 19c3-5 7-8 12-10"/>',
            "sparkles" => '<path d="M12 3l1.8 4.8L19 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.7z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
            "package"  => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
            "cart"     => '<circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/><path d="M2 3h3l2.4 11.5a2 2 0 0 0 2 1.5h8.4a2 2 0 0 0 2-1.6L21 7H6"/>',
            "cap"      => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5"/>',
            "message"  => '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            "sprout"   => '<path d="M12 21V9"/><path d="M12 13c-4 0-6-2-6-5 4 0 6 2 6 5z"/><path d="M12 10c3.5 0 6-2 6-5-3.5 0-6 2-6 5z"/>',
            "user"     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/>',
            "shield"   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
            "mail"     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
            "book"     => '<path d="M4 5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-2z"/><path d="M4 17h15"/>',
            "tree"     => '<path d="M12 3l5 7h-3l4 5H6l4-5H7z"/><path d="M12 15v6"/>',
            "chart"    => '<path d="M4 20h16"/><path d="M7 20v-7"/><path d="M12 20V4"/><path d="M17 20v-10"/>',
            "receipt"  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
            "settings" => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
            "pencil"   => '<path d="M4 20h4l11-11-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
            "logout"   => '<path d="M10 4H5v16h5"/><path d="M15 8l4 4-4 4"/><path d="M19 12H9"/>',
            "globe"    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c3 3.5 3 14.5 0 18"/><path d="M12 3c-3 3.5-3 14.5 0 18"/>',
            "help"     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 4 2c-.9.7-1.5 1.3-1.5 2.3"/><circle cx="12" cy="17" r="0.9" fill="currentColor" stroke="none"/>',
            "bulb"     => '<path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>',
            "bag"      => '<path d="M5 8h14l1 12H4z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
            "bug"      => '<rect x="7" y="6" width="10" height="13" rx="5"/><path d="M4 10h3M17 10h3M4 15h3M17 15h3M9 3l1 3M15 3l-1 3"/>',
            "droplet"  => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
            "bookmark" => '<path d="M6 4h12v17l-6-4-6 4z"/>',
        ];
    }
    $body = $icons[$name] ?? '<circle cx="12" cy="12" r="9"/>';
    $classAttr = $class !== "" ? ' class="' . htmlspecialchars($class, ENT_QUOTES, "UTF-8") . '"' : "";
    return '<svg' . $classAttr . ' viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}
