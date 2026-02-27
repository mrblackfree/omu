<?php
// Korean lyrics templates - auto-generated
function getLyricsForCategory($name, $categoryName) {
    $templates = json_decode(file_get_contents(__DIR__ . '/../storage/lyrics_templates.json'), true);
    $cat = mb_strtolower($categoryName);
    foreach ($templates as $key => $data) {
        foreach ($data['match'] as $m) {
            if (mb_strpos($cat, $m) !== false || stripos($cat, $m) !== false) {
                return str_replace('{{name}}', $name, $data['lyrics']);
            }
        }
    }
    return str_replace('{{name}}', $name, $templates['default']['lyrics']);
}
