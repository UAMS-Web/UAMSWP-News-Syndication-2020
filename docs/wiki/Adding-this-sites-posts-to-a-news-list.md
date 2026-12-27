A list that shows a remote news feed can also include posts from the site the shortcode is on, merged into one list and sorted newest first. A list can also show this site's posts alone.

## Merge this site's posts into a remote feed

1. Add `local="1"` and, to set how many items show, a `count` to the shortcode:

   ```text
   [uamswp_news output="excerpts" host="news.example.edu" count="5" local="1"]
   ```

2. Preview the page. The five newest items across both sites are shown, newest first.

Up to `count` posts are taken from each site before the list is cut back to `count`. The local request is sent the same `category`, `tag` and `id` filters as the remote one; they narrow this site's posts only if this site supports the `filter` parameter (see [What the source site has to provide](Shortcode-attributes.md#what-the-source-site-has-to-provide)).

**Note:** `local` and `local_only` work on a single site and on a multisite network. Without `count`, the local request sends no `per_page`, so this site's posts come in the REST API's default page (10 posts).

## Show this site's posts only

1. Use `local_only="1"` instead:

   ```text
   [uamswp_news output="cards" count="3" local_only="1"]
   ```

2. Preview the page. Only this site's posts are listed, and no request is made to the remote host.

## Point the shortcode at this site

Setting `host` (or `site`) to this site's own address also lists this site's posts. The plugin sees that the requested site is the current one and reads its posts directly instead of over HTTP. It needs neither `local` nor `local_only`.

## Reference

- [`local` and `local_only`](Shortcode-attributes.md#where-the-posts-come-from)
- [`count`](Shortcode-attributes.md#how-many-and-which)
- [Caching](Caching.md): local results are refreshed whenever a post or page is saved.
