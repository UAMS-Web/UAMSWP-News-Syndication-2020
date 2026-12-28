<?php

/**
 * Branches of UAMS_Syndicate_News::generate_shortcode_output() that the snapshots in
 * NewsTemplateTest.php do not reach: a post in two matching categories, a category no post
 * matches, a thumbnail with no alternative text and a category with no name.
 *
 * Each expected value is what the class prints today (the `tests` skill, "Pinning legacy behavior").
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-base.php';
require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-news.php';

mutates(UAMS_Syndicate_News::class);

/**
 * A remote post in the categories Alpha and Beta, in that order.
 *
 * @param  array<string, mixed>  $overrides
 */
function newsOutputPost(array $overrides = []): object
{
    return (object) array_merge([
        'ID' => 1,
        'date' => '2024-05-01T10:00:00',
        'modified' => '2024-05-01T11:00:00',
        'link' => 'https://news.uams.edu/story-1/',
        'title' => 'Story 1',
        'content' => '<p>Content 1</p>',
        'excerpt' => '<p>Excerpt 1</p>',
        'thumbnail' => 'https://news.uams.edu/thumb-1.jpg',
        'image' => 'https://news.uams.edu/image-1.jpg',
        'imagealt' => 'Image alt 1',
        'imagecaption' => 'Image caption 1',
        'author_name' => 'Author 1',
        'terms' => [
            (object) ['slug' => 'alpha', 'name' => 'Alpha'],
            (object) ['slug' => 'beta', 'name' => 'Beta'],
        ],
    ], $overrides);
}

/**
 * Print one post through the private method display_shortcode() calls.
 *
 * @param  array<string, mixed>  $overrides  Attributes that differ from the defaults.
 */
function newsOutputRender(string $output, object $post, array $overrides = []): string
{
    $news = new UAMS_Syndicate_News;
    $atts = array_merge($news->defaults_atts, ['output' => $output], $overrides);

    return (string) (new ReflectionMethod($news, 'generate_shortcode_output'))->invoke($news, [$post], $atts);
}

beforeEach(function (): void {
    $escape = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES);
    Functions\when('add_shortcode')->justReturn(true);
    Functions\when('esc_html')->alias($escape);
    Functions\when('esc_attr')->alias($escape);
    Functions\when('esc_url')->alias($escape);
    Functions\when('esc_js')->returnArg();
    Functions\when('wp_kses_post')->returnArg();
    Functions\when('wp_strip_all_tags')->alias(static fn ($text): string => strip_tags((string) $text));
    Functions\when('wp_json_encode')->alias(static fn ($data) => json_encode($data));
    Functions\when('absint')->alias(static fn ($value): int => abs((int) $value));
    Functions\when('get_home_url')->justReturn('https://this.test/');
    Functions\when('plugin_dir_url')->justReturn('https://this.test/wp-content/plugins/news/');
});

it('names the first matching category of a post that matches two', function (string $output): void {
    $html = newsOutputRender($output, newsOutputPost(), ['category' => 'alpha,beta']);

    expect($html)->toContain('data-categorytitle="Alpha"')
        ->and($html)->not->toContain('data-categorytitle="Beta"');
})->with(['headlines', 'cards', 'grid', 'side']);

it('links the full list to nothing when no post is in the category', function (string $output): void {
    $html = newsOutputRender($output, newsOutputPost(), ['category' => 'gamma', 'include_link' => 1]);

    expect($html)->toContain('<a href="" class="btn btn-outline-primary" aria-label="View the full list of  stories"');
})->with(['cards', 'grid']);

it('prints an empty alternative text for a thumbnail that has none', function (): void {
    $html = newsOutputRender('excerpts', newsOutputPost());

    expect($html)->toContain('<img src="https://news.uams.edu/thumb-1.jpg" alt="" itemprop="url">');
});

it('leaves out the category heading of a local post whose category has no name', function (): void {
    Functions\when('get_category_link')->justReturn('https://this.test/category/cat-7/');
    Functions\when('get_category')->justReturn((object) ['name' => null]);

    $html = newsOutputRender('side', newsOutputPost(['link' => 'https://this.test/story-1/', 'terms' => [7]]));

    expect($html)->not->toContain('<span class="category">')
        ->and($html)->toContain('data-categorytitle="">Read more</a>');
});
