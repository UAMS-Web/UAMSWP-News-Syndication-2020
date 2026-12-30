<?php

declare(strict_types=1);
/**
 * A base class for UAMS syndicate shortcodes.
 *
 * Class UAMS_Syndicate_News_Base
 */
class UAMS_Syndicate_News_Base
{
    /**
     * Default path used to consume the REST API from an individual site.
     *
     * @var string
     */
    public $default_path = 'wp-json/wp/v2/';

    // A property default is not an executable line, so coverage never attributes it to a test and
    // its mutants report as uncovered. NewsBaseTest pins every value of it.
    // RemoveArrayItem makes one mutant per item of this one array (23), so no marker here can remove one
    // mutant per mutator it names; tests/mutate-ignore-breadth.baseline.json records the finding (#131).
    // @pest-mutate-ignore:RemoveArrayItem,FalseToTrue,EmptyStringToNotEmpty,IncrementInteger,DecrementInteger
    /**
     * Default attributes applied to all shortcodes that extend this base.
     *
     * @var array
     */
    public $defaults_atts = [
        'object' => 'json_data',
        'output' => 'json',
        'host' => 'news.uams.edu',
        'scheme' => 'https',
        'news_title' => 'News &amp; Announcements',
        'hide_title' => false,
        'site' => '',
        'category' => '',
        'advanced_cat' => '',
        'tag' => '',
        'style' => '',
        'query' => 'posts',
        'local' => false,
        'local_only' => false,
        'count' => false,
        'date_format' => 'F j, Y',
        'offset' => 0,
        'id' => '',
        'include_link' => false,
        'hide_img' => false,
        'news_position' => 'left',
        'hide_author' => false,
        'hide_date' => false,
    ];

    /**
     * Defaults for individual base attributes can be overridden for a
     * specific shortcode.
     *
     * @var array
     */
    public $local_default_atts = [];

    /**
     * Defaults can be extended with additional keys by a specific shortcode.
     *
     * @var array
     */
    public $local_extended_atts = [];

    // An empty-string property default is not an executable line, so coverage never attributes it to a test.
    // @pest-mutate-ignore:EmptyStringToNotEmpty
    /**
     * @var string The shortcode name.
     */
    public $shortcode_name = '';

    /**
     * A common constructor that initiates the shortcode.
     */
    public function construct()
    {
        $this->add_shortcode();
    }

    /**
     * Required to add a shortcode definition.
     */
    public function add_shortcode() {}

    /**
     * Required to display the content of a shortcode.
     *
     * @param  array  $atts  A list of attributes assigned to the shortcode.
     * @return string Final output for the shortcode.
     */
    public function display_shortcode($atts)
    {
        return '';
    }

    /**
     * Enqueue the scripts and styles when a page with the proper shortcode tag is being displayed.
     */
    // public function enqueue_syndication_scripts() {
    // 	// if ( ! is_singular() ) {
    // 	// 	return;
    // 	// }

    // 	$post = get_post();
    // 	if ( isset( $post->post_content ) && has_shortcode( $post->post_content, 'uamswp_news' ) ) {
    // 		//wp_register_style( 'uamswp-syndication-news', UAMS_NEWS_ROOT_URL . 'css/uamswp-syndication-news.css' );
    // 	}
    // }

    /**
     * Process passed attributes for a shortcode against arrays of base defaults,
     * local defaults, and extended local defaults.
     *
     * @param  array  $atts  Attributes passed to a shortcode.
     * @return array Fully populated list of attributes expected by the shortcode.
     */
    public function process_attributes($atts)
    {
        $defaults = apply_filters('uamswp_news_syndicate_default_atts', $this->defaults_atts);

        $defaults = shortcode_atts($defaults, $this->local_default_atts);
        $defaults = array_merge($defaults, $this->local_extended_atts);

        $local_defaults = [];
        // Allow for different attribute values to be passed when results from the
        // local site are merged into results from a remote site.
        foreach ($defaults as $attribute => $value) {
            // The core default attributes should stay the same
            if (array_key_exists($attribute, $this->defaults_atts)) {
                continue;
            }

            $local_defaults['local_'.$attribute] = $value;
        }

        $defaults = array_merge($defaults, $local_defaults);

        $atts = shortcode_atts($defaults, $atts, $this->shortcode_name);

        // Shortcode attributes are text, so `false` arrives as a truthy string. Read each on/off attribute once, here,
        // so every format sees a real boolean.
        foreach (['hide_title', 'local', 'local_only', 'include_link', 'hide_img', 'hide_author', 'hide_date'] as $attribute) {
            if (array_key_exists($attribute, $atts)) {
                $atts[$attribute] = $this->read_on_off($atts[$attribute]);
            }
        }

        // Attributes that are echoed into markup or script only accept the values they can hold.
        if (($atts['scheme'] ?? null) !== 'http') {
            $atts['scheme'] = 'https';
        }

        if (! preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', (string) ($atts['object'] ?? null))) {
            $atts['object'] = 'json_data';
        }

        if (($atts['news_position'] ?? null) !== 'right') {
            $atts['news_position'] = 'left';
        }

        $style_classes = array_map(sanitize_html_class(...), preg_split('/\s+/', trim((string) ($atts['style'] ?? ''))));
        $atts['style'] = implode(' ', array_filter($style_classes));

        return $atts;
    }

    /**
     * Read an on/off attribute. `0`, `false`, `no`, `off` and an empty value, in any case (a boolean `false` casts to empty),
     * are off, and anything else is on.
     *
     * @param  mixed  $value  The attribute value.
     * @return bool True if the option is on.
     */
    private function read_on_off($value): bool
    {
        return ! in_array(strtolower(trim((string) $value)), ['', '0', 'false', 'no', 'off'], true);
    }

    /**
     * Hosts that the shortcode is allowed to request content from. A host matches when it
     * equals an entry or is a subdomain of one.
     *
     * @return array List of allowed host names.
     */
    public function get_allowed_hosts()
    {
        $hosts = ['uams.edu', 'uamshealth.com'];
        $home_host = wp_parse_url(get_home_url(), PHP_URL_HOST);
        if ($home_host) {
            $hosts[] = $home_host;
        }

        if (is_multisite()) {
            $hosts[] = get_site()->domain;
        }

        return apply_filters('uamswp_news_syndicate_allowed_hosts', array_unique($hosts));
    }

    /**
     * Check a host name against the allowed hosts.
     *
     * @param  string  $host  Host name taken from the requested URL.
     * @return bool True if the host may be requested, false if not.
     */
    public function is_allowed_host($host): bool
    {
        $host = strtolower($host);
        foreach ($this->get_allowed_hosts() as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a hash of all attributes to use as a cache key. If any attribute changes,
     * then the cache will regenerate on the next load.
     *
     * @param  array  $atts  List of attributes used for the shortcode.
     * @param  string  $shortcode  Shortcode being displayed.
     * @return bool|string False if cache is not available or expired. Content if available.
     */
    public function get_content_cache($atts, $shortcode)
    {
        $atts_key = md5(serialize($atts)); // @codingStandardsIgnoreLine

        $content = wp_cache_get($atts_key, $shortcode);

        return $content;
    }

    /**
     * Store generated content from the shortcode in cache.
     *
     * @param  array  $atts  List of attributes used for the shortcode.
     * @param  string  $shortcode  Shortcode being displayed.
     * @param  string  $content  Generated content after processing the shortcode.
     */
    public function set_content_cache($atts, $shortcode, $content)
    {
        $atts_key = md5(serialize($atts)); // @codingStandardsIgnoreLine

        wp_cache_set($atts_key, $content, $shortcode, 600);
    }

    /**
     * The route under the REST base that a list reads, limited to path characters.
     *
     * @param  mixed  $query  The `query` attribute.
     * @return string Route under `wp/v2/`; `posts` when nothing is left.
     */
    protected function sanitized_query($query): string
    {
        $query = trim(preg_replace('#[^a-z0-9_/-]#i', '', (string) $query), '/');

        return $query === '' ? 'posts' : $query;
    }

    /**
     * Processes a given site URL and shortcode attributes into data to be used for the
     * request.
     *
     * @since 0.10.0
     *
     * @param  array  $site_url  Contains host and path of the requested URL.
     * @param  array  $atts  Contains the original shortcode attributes.
     * @return array List of request information.
     */
    public function build_initial_request($site_url, $atts)
    {
        $url_scheme = 'https';
        $local_site_id = false;
        // Account for a previous version that allowed "local" as a manual scheme.
        if ($atts['scheme'] === 'local') {
            $atts['scheme'] = 'http';
        }

        $home_url_data = wp_parse_url(trailingslashit(get_home_url()));
        if ($home_url_data['host'] === $site_url['host'] && $home_url_data['path'] === $site_url['path']) {
            $local_site_id = 1;
            $url_scheme = $home_url_data['scheme'];
            // Local is assigned as a scheme only if the requesting site is the requested site.
            $atts['scheme'] = 'local';
        } elseif (is_multisite()) {
            $local_site = get_blog_details([
                'domain' => $site_url['host'],
                'path' => $site_url['path'],
            ], false);
            if ($local_site) {
                $local_site_id = $local_site->blog_id;
                $local_home_url = get_home_url($local_site_id);
                $url_scheme = wp_parse_url($local_home_url, PHP_URL_SCHEME);
                $atts['scheme'] = $url_scheme;
            }
        }

        $query = $this->sanitized_query($atts['query']);

        // rest_url() is this site's REST address under any permalink structure; a plain one has no `wp-json` path.
        $request_url = $atts['scheme'] === 'local'
            ? rest_url('wp/v2/'.$query)
            : esc_url($url_scheme.'://'.$site_url['host'].$site_url['path'].$this->default_path).$query;
        // echo '<script>console.log("URL: '. $request_url .'");</script>';
        $request = [
            'url' => $request_url,
            'scheme' => $atts['scheme'],
            'site_id' => $local_site_id,
        ];

        return $request;
    }

    /**
     * Determine what the base URL should be used for REST API data.
     *
     * @param  array  $atts  List of attributes used for the shortcode.
     * @return bool|array host and path if available, false if not.
     */
    public function get_request_url($atts)
    {
        // If a site attribute is provided, it overrides the host attribute.
        if (! empty($atts['site'])) {
            $site_url = trailingslashit(esc_url($atts['site']));
        } else {
            $site_url = trailingslashit(esc_url($atts['host']));
        }

        $site_url = wp_parse_url($site_url);
        if (empty($site_url['host']) || ! $this->is_allowed_host($site_url['host'])) {
            return false;
        }

        return $site_url;
    }

    /**
     * Add proper filters to a given URL to handle lookup by University taxonomies and
     * built in WordPress taxonomies.
     *
     * @param  array  $atts  List of attributes used for the shortcode.
     * @param  string  $request_url  REST API URL being built.
     * @return string Modified REST API URL.
     */
    public function build_taxonomy_filters($atts, $request_url)
    {

        $request_url = apply_filters('uamswp_news_syndicate_taxonomy_filters', $request_url, $atts, $request_url);

        if (! empty($atts['advanced_cat'])) {
            // $terms = $this->sanitized_terms( $atts['university_location_slug'] );
            $terms = $this->sanitized_ids($atts['advanced_cat']);
            $request_url = add_query_arg([
                'filter[cat]' => $terms,
            ], $request_url);
        }

        if (! empty($atts['category'])) {
            $terms = $this->sanitized_terms($atts['category']);
            $request_url = add_query_arg([
                'filter[category_name]' => $terms,
            ], $request_url);
        }

        if (! empty($atts['tag'])) {
            $terms = $this->sanitized_terms($atts['tag']);
            $request_url = add_query_arg([
                'filter[tag]' => $terms,
            ], $request_url);
        }

        if (! empty($atts['id'])) {
            $terms = $this->sanitized_ids($atts['id']);
            $request_url = add_query_arg([
                'filter[p]' => $terms,
            ], $request_url);
        }

        return $request_url;
    }

    /**
     * Explode comma-separated terms into an array, sanitize each term, implode into a string.
     *
     * @since 0.10.0
     *
     * @param  string  $terms  Comma separated list of terms.
     * @return string Sanitized comma separated list of terms.
     */
    public function sanitized_terms($terms): string
    {
        $term_array = explode(',', (string) $terms);
        $sanitize_term_array = array_map(sanitize_key(...), $term_array);

        return implode(',', $sanitize_term_array);
    }

    /**
     * Explode comma-separated ids into an array, sanitize each id, implode into a string.
     *
     * @since 0.10.0
     *
     * @param  string  $terms  Comma separated list of ids.
     * @return string Sanitized comma separated list of ids.
     */
    public function sanitized_ids($terms): string
    {
        $term_array = explode(',', (string) $terms);
        $sanitize_term_array = array_map(intval(...), $term_array);

        return implode(',', $sanitize_term_array);
    }
}
