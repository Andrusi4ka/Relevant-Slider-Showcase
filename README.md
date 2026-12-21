# Relevant Slider — Showcase

The effects of [Relevant Slider](https://github.com/Andrusi4ka/Relevant-Slider), a WordPress plugin, on one page, on desktop, tablet and phone screens.

**Open it:** https://andrusi4ka.github.io/Relevant-Slider-Showcase/

A link straight to one effect: add `#` and the effect's name as the plugin's Effect setting has it, for example `#drift`. A name the showcase does not have yet opens the first effect.

The pages are built by the plugin's own code, so each example looks and behaves as it does on a site.

## Building the pages

On a local WordPress with Relevant Slider in `wp-content/plugins/wp-swiper`:

```
php tools/build.php <name>    one example, e.g. drift
php tools/build.php --all     every example
php tools/build.php           only the menu, the version and the files
```

Add `--wp=<folder of wp-load.php>` when the showcase is not cloned into the site's folder.

- `tools/effects.php`: the examples, in the order of the menu. Each has a name, a title, one line about it and the slider's settings.
- `tools/photos/`: the photos, in the order of their names. They are added to the site's media library once; a changed file is added again.

Only the plugin runs while the pages are built, without the site's theme or other plugins. Each run writes the menu and the plugin's version into `index.html`, copies the files the pages use into `wp-content/`, and deletes from there what no page uses any more.
