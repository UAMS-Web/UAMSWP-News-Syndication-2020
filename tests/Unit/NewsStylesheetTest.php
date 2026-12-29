<?php

/**
 * The stylesheet loads after the theme's, so a rule it shares with a theme wins. These pin the one
 * rule that has to stand aside for a theme.
 */

declare(strict_types=1);

it('leaves the excerpts pictures to the uams-2020 theme (#178)', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/css/uamswp-news-syndication-news.css');

    preg_match_all('/^([^{}\n]*\.uamswp-news-syndication-excerpts img)\s*\{/m', $css, $rules);

    expect($rules[1])->toBe([':where(body:not(.wp-child-theme-uams-2020)) .uamswp-news-syndication-excerpts img']);
});
