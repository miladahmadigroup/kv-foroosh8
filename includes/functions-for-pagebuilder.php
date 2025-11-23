<?php
// Functions File for PageBuilder

function is_active($href) {
    if (empty($href) || $href === '#') {
        return '';
    }
    $current_page = $_SERVER['SCRIPT_NAME'];
    // Ensure the href starts with a slash for comparison and handle query strings
    $link_path = '/' . ltrim(strtok($href, '?'), '/');
    
    $current_page_len = strlen($current_page);
    $link_path_len = strlen($link_path);
    
    // If the link path is longer than the current page path, it can't be a match
    if ($link_path_len > $current_page_len) {
        return '';
    }
    
    // Check if the current page path ends with the link path
    return substr_compare($current_page, $link_path, -$link_path_len) === 0 ? 'active' : '';
}

function is_active_parent($parent_href, $child_hrefs = []) {
    // Check children first
    foreach ($child_hrefs as $href) {
        if (is_active($href) === 'active') {
            return 'active';
        }
    }
    // Then check the parent link itself if it's a real page
    if (is_active($parent_href) === 'active') {
        return 'active';
    }
    return '';
}
?>