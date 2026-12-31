# rushes.cc video embeds for WordPress

A WordPress plugin that turns rushes video links into the rushes player.
`readme.txt` is the wordpress.org listing and describes what it does for
site owners; this file is for working on it.

## How it works

- `includes/class-rushes-embed.php` adds rushes to WordPress' trusted oEmbed
  providers (`https://www.rushes.cc/oembed`, the endpoint rushes-rs serves
  from `src/controllers/sharing.rs`). On every embed it rebuilds the iframe
  from the oEmbed answer, accepting only `https://(www.)rushes.cc/embed/{id}`,
  and wraps it in `.rushes-embed`, which takes the video's shape
  (`assets/rushes-embed.css`).
- Player options (Settings > rushes, and the `[rushes]` shortcode) are
  applied to the player address. rushes answers with an address that
  follows the creator's saved settings (`/embed/{id}?v=2`), so the plugin
  names only the options the site sets: "on" as `=1`, "off" as `=0`.
  Everything else, and anything the creator changes later, still comes
  from rushes. An older address that WordPress cached before `v=2` carries
  the settings in full: the plugin changes the parameters the site sets
  and adds `nosaved=1` so the player uses the address as given.
- Options are limited to ones any rushes plan can change. Plan-gated flags
  (`norushes`) are never added: the player honours them as given.
- `assets/rushes-block.js` registers a "rushes" variation of the core embed
  block. No build step.

## Releasing to wordpress.org

1. Bump the version in `rushes-cc-video-embeds.php` (header and constant) and
   `Stable tag` in `readme.txt`, and add a changelog entry.
2. Zip the plugin as a folder called `rushes-cc-video-embeds`, leaving out the
   files listed in `.distignore`.
3. The first release is submitted at wordpress.org/plugins/developers/add/;
   later releases go through the SVN repository wordpress.org gives you.
