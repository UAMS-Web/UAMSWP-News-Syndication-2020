<?php

declare(strict_types=1);

final class Repro167Test extends WP_UnitTestCase
{
    /** @dataProvider shortcodes */
    public function test_print(string $shortcode): void
    {
        $this->set_permalink_structure('/%postname%/');
        self::factory()->post->create(['post_title' => 'Local post', 'post_date' => '2026-01-02 00:00:00']);
        $remote = [];
        $local = [];
        $items = null;
        add_filter('pre_http_request', static function ($pre, $args, $url) use (&$remote) {
            $remote[] = $url;

            return ['response' => ['code' => 200], 'body' => (string) json_encode([[
                'id' => 9, 'date' => '2026-01-01T00:00:00', 'modified' => '2026-01-01T00:00:00', 'link' => 'https://news.uams.edu/r/',
                'title' => ['rendered' => 'Remote post'], 'content' => ['rendered' => ''], 'excerpt' => ['rendered' => ''],
                'fullcontent' => '', 'featured_media' => 0, 'post_categories' => [],
            ]])];
        }, 10, 3);
        add_filter('rest_post_dispatch', static function ($response, $server, $request) use (&$local) {
            $local[] = [$request->get_route(), $response->get_status()];

            return $response;
        }, 10, 3);
        add_filter('rest_pre_dispatch', static function ($result, $server, $request) use (&$local) {
            $local[] = 'route "'.$request->get_route().'"';

            return $result;
        }, 10, 3);
        add_filter('uamswp_news_syndicate_news_output', static function ($content, $posts) use (&$items) {
            $items = array_map(static fn ($post) => ((array) $post)['title'] ?? $post, array_values($posts));

            return '';
        }, 10, 2);
        $error = 'none';
        try {
            do_shortcode($shortcode);
        } catch (Throwable $e) {
            $error = get_class($e).': '.$e->getMessage();
        }
        fwrite(STDERR, PHP_EOL.'REPRO '.(is_multisite() ? 'multisite' : 'single').' '.$shortcode.PHP_EOL
            .'  REST requests on this site: '.json_encode($local, JSON_UNESCAPED_SLASHES).PHP_EOL
            .'  remote requests: '.json_encode($remote, JSON_UNESCAPED_SLASHES).PHP_EOL
            .'  listed: '.json_encode($items, JSON_UNESCAPED_SLASHES).PHP_EOL.'  error: '.$error.PHP_EOL);
        self::assertTrue(true);
    }

    public function shortcodes(): array
    {
        return [
            ['[uamswp_news site="news.uams.edu/research/" local="1" count="3"]'],
            ['[uamswp_news site="news.uams.edu/research/" local_only="1" count="3"]'],
            ['[uamswp_news host="news.uams.edu" local="1" count="3"]'],
        ];
    }
}
