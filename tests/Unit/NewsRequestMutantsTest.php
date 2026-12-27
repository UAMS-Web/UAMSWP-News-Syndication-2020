<?php

/**
 * Pins that kill the untested mutants in UAMS_Syndicate_News for the final slice
 * of the merged list, the `side` category link,
 * and the author and media reads of the two post processors.
 *
 * Every expected value is taken from the class as it stands.
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-base.php';
require_once dirname(__DIR__, 2).'/includes/class-uams-news-syndicate-news.php';

mutates(UAMS_Syndicate_News::class);

if (! class_exists('WP_REST_Request')) {
    /**
     * Stand-in for WordPress core's WP_REST_Request: only from_url() is used.
     */
    class WP_REST_Request
    {
        /**
         * @param  string  $url  The URL the request was built from.
         */
        public function __construct(public string $url = '') {}

        /**
         * Build a request from a URL, as core does.
         */
        public static function from_url($url): self
        {
            return new self((string) $url);
        }
    }
}

beforeEach(function (): void {
    Functions\when('add_shortcode')->justReturn(true);
    $this->news = new UAMS_Syndicate_News;
});

/**
 * Run a callable and return its result with every PHP warning it raised.
 *
 * @return array{0: mixed, 1: list<string>}
 */
function nrmCaptureWarnings(callable $callback): array
{
    $warnings = [];
    set_error_handler(static function (int $errno, string $message) use (&$warnings): bool {
        $warnings[] = $message;

        return true;
    });

    try {
        $result = $callback();
    } finally {
        restore_error_handler();
    }

    return [$result, $warnings];
}

describe('display_shortcode() merged list', function (): void {
    beforeEach(function (): void {
        Functions\when('shortcode_atts')->alias(static function ($pairs, $atts, $shortcode = '') {
            $atts = (array) $atts;
            $out = [];
            foreach ($pairs as $name => $default) {
                $out[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
            }

            return $out;
        });
        Functions\when('trailingslashit')->alias(static fn ($value) => rtrim((string) $value, '/\\').'/');
        Functions\when('wp_parse_url')->alias(static fn ($url, $component = -1) => parse_url($url, $component));
        // Core's esc_url() prepends http:// to a URL with no scheme, which is how a bare host gets one.
        Functions\when('esc_url')->alias(
            static fn ($url) => ($url === '' || str_contains((string) $url, ':') || in_array($url[0], ['/', '#', '?'], true))
                ? $url : 'http://'.$url
        );
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_js')->returnArg();
        Functions\when('wp_kses_post')->returnArg();
        Functions\when('wp_strip_all_tags')->returnArg();
        Functions\when('wp_json_encode')->alias(static fn ($value) => json_encode($value));
        Functions\when('plugin_dir_url')->justReturn('https://this.test/plugin/');
        Functions\when('sanitize_key')->alias(static fn ($key) => preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)));
        Functions\when('add_query_arg')->alias(static function (array $args, string $url): string {
            return $url.(str_contains($url, '?') ? '&' : '?').http_build_query($args);
        });
        Functions\when('sanitize_html_class')->alias(static fn ($class) => preg_replace('/[^A-Za-z0-9_-]/', '', (string) $class));
        Functions\when('is_user_logged_in')->justReturn(false);
        Functions\when('get_home_url')->justReturn('https://this.test/');
        Functions\when('is_multisite')->justReturn(false);
        Functions\when('is_wp_error')->justReturn(false);
        Functions\when('wp_remote_retrieve_response_code')->justReturn(200);
        Functions\when('wp_safe_remote_get')->justReturn(['body' => 'response']);
        $this->body = '[]';
        Functions\when('wp_remote_retrieve_body')->alias(fn () => $this->body);
        Functions\when('wp_cache_get')->justReturn(false);
        Functions\when('wp_cache_set')->justReturn(true);
        Functions\when('wp_cache_get_last_changed')->justReturn('lc1');
    });

    /**
     * Encode three remote posts the REST API would return, with the given terms on each.
     *
     * @param  list<array<string, mixed>>  $terms
     */
    $remoteBody = static function (array $terms = []): string {
        $posts = [];
        foreach ([1, 2, 3] as $n) {
            $posts[] = [
                'id' => $n,
                'date' => '2024-0'.$n.'-01T00:00:00',
                'modified' => '2024-0'.$n.'-02T00:00:00',
                'link' => 'https://news.uams.edu/'.$n.'/',
                'title' => ['rendered' => 'Title '.$n],
                'content' => ['rendered' => '<p>Content '.$n.'</p>'],
                'excerpt' => ['rendered' => '<p>Excerpt '.$n.'</p>'],
                'fullcontent' => '<p>Full '.$n.'</p>',
                'featured_media' => 0,
                'post_categories' => $terms,
            ];
        }

        return (string) json_encode($posts);
    };

    it('numbers the kept items from zero after the slice', function () use ($remoteBody): void {
        $this->body = $remoteBody();
        $captured = null;
        Filters\expectApplied('uamswp_news_syndicate_news_output')->andReturnUsing(
            function ($content, $data) use (&$captured) {
                $captured = $data;

                return 'OUTPUT';
            }
        );

        $this->news->display_shortcode(['host' => 'news.uams.edu', 'count' => '2']);

        expect(array_keys($captured))->toBe([0, 1])
            ->and(array_map(static fn ($post) => $post->ID, $captured))->toBe([3, 2]);
    });

    it('links the first remote category that matches the category attribute in the side output', function () use ($remoteBody): void {
        $this->body = $remoteBody([
            ['slug' => 'heart', 'name' => 'Heart'],
            ['slug' => 'heart-care', 'name' => 'Heart Care'],
        ]);
        Filters\expectApplied('uamswp_news_syndicate_news_output')->andReturnUsing(
            static fn ($content) => $content
        );
        Filters\expectApplied('uamswp_news_syndicate_news')->andReturnUsing(
            static fn ($content) => $content
        );

        $html = $this->news->display_shortcode([
            'host' => 'news.uams.edu',
            'count' => '1',
            'output' => 'side',
            'category' => 'heart-care',
            'include_link' => '1',
        ]);

        expect($html)->toContain('data-categorytitle="Heart"')
            ->and($html)->toContain('href="https://news.uams.edu/category/heart/"')
            ->and($html)->not->toContain('data-categorytitle="Heart Care"');
    });
});

describe('process_remote_posts() author', function (): void {
    it('reads the first author name when the post has exactly one author', function (): void {
        $post = json_decode((string) json_encode([
            'id' => 11,
            'date' => '2024-05-01T10:00:00',
            'modified' => '2024-05-02T10:00:00',
            'link' => 'https://news.uams.edu/a/',
            'title' => ['rendered' => 'A title'],
            'content' => ['rendered' => '<p>Content</p>'],
            'excerpt' => ['rendered' => '<p>Excerpt</p>'],
            'fullcontent' => '<p>Full</p>',
            'featured_media' => 0,
            'post_categories' => [],
            '_embedded' => ['author' => [['name' => 'Ann Author']]],
        ]));
        Filters\expectApplied('uams_news_syndication_host_data')->andReturnUsing(
            static fn ($subset) => $subset
        );

        $result = $this->news->process_remote_posts([$post], ['output' => 'json']);

        expect(current($result)->author_name)->toBe('Ann Author');
    });
});

describe('process_local_posts() reads', function (): void {
    it('returns no posts for null data without a warning', function (): void {
        [$result, $warnings] = nrmCaptureWarnings(
            fn () => $this->news->process_local_posts(null, ['output' => 'json'])
        );

        expect($result)->toBe([])
            ->and($warnings)->toBe([]);
    });

    it('reads the media sizes when the media response holds them as an object', function (): void {
        Filters\expectApplied('uams_news_syndication_host_data')->andReturnUsing(
            static fn ($subset) => $subset
        );
        Functions\when('rest_do_request')->alias(static fn (WP_REST_Request $request) => new class
        {
            public array $data = [
                'source_url' => 'https://img.test/original.jpg',
                'alt_text' => 'Alt',
                'caption' => ['rendered' => 'Caption'],
            ];

            public function __construct()
            {
                $this->data['media_details'] = ['sizes' => (object) [
                    'post-thumbnail' => ['source_url' => 'https://img.test/post-thumbnail.jpg'],
                ]];
            }
        });
        $post = [
            'id' => 21,
            'date' => '2024-06-01T10:00:00',
            'modified' => '2024-06-02T10:00:00',
            'link' => 'https://this.test/b/',
            'title' => ['rendered' => 'B title'],
            'content' => ['rendered' => '<p>B content</p>'],
            'excerpt' => ['rendered' => '<p>B excerpt</p>'],
            'featured_media' => 9,
            'author' => 0,
            'categories' => [5],
            '_links' => ['wp:featuredmedia' => [['href' => 'https://this.test/wp-json/wp/v2/media/9']]],
        ];

        [$result, $warnings] = nrmCaptureWarnings(
            fn () => $this->news->process_local_posts([$post], ['output' => 'json'])
        );

        expect(current($result)->thumbnail)->toBe('https://img.test/post-thumbnail.jpg')
            ->and(current($result)->image)->toBeFalse();
    });
});
