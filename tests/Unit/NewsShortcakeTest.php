<?php

/**
 * The labels and descriptions build_shortcake() gives each field of the Shortcake form.
 *
 * NewsTest.php pins the field names, types, options and settings.
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-base.php';
require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-news.php';

mutates(UAMS_Syndicate_News::class);

it('labels and describes every field of the Shortcake form', function (): void {
    Functions\when('add_shortcode')->justReturn(true);
    Functions\when('esc_html__')->returnArg();
    $attrs = [];
    Functions\expect('shortcode_ui_register_for_shortcode')->once()->andReturnUsing(
        function (string $tag, array $args) use (&$attrs): void {
            $attrs = $args['attrs'];
        }
    );

    (new UAMS_Syndicate_News)->build_shortcake();

    expect(array_column($attrs, 'label'))
        ->toBe(['Format', 'Category', 'Count', 'Offset', 'Post ID', 'Background Color'])
        ->and(array_column($attrs, 'description'))
        ->toBe([
            'Preferred output format',
            'Please enter the filter / category',
            'Number of news articles to display',
            'Number of news articles to skip',
            'Specific ID of article',
            'Preferred background color',
        ]);
});
