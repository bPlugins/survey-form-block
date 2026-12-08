/**
 * What scripts/i18n.mjs and scripts/bundle.mjs need to know about this plugin.
 *
 * Those two scripts are the same in every bPlugins block with a Pro version;
 * this file is the only part that differs. Its Pro-only regions are removed
 * from the WordPress.org tree by scripts/build-free.mjs.
 */

export default {
  // WordPress.org slug: the text domain, the folder inside the zips, and the
  // name of the generated WordPress.org tree.
  slug: "survey-form-block",
  mainFile: "survey-form-block.php",


  i18n: {
    // Scanned: build/ (the scripts as WordPress registers them) and the PHP.
    exclude: ["src", "tests", "vendor", "node_modules", "scripts", "assets", "docs"],
    // Built scripts WP-CLI's parser cannot read, and where their strings are.
    unparseable: [
      { built: "build/index.js", sources: ["src/index.js", "src/Edit.js", "src/Settings.js", "src/Components", "src/utils"] },
      { built: "build/view.js", sources: ["src/view.js", "src/Form.js", "src/Style.js", "src/Components/FrontEnd", "src/utils"] },
      { built: "build/admin-script.js", sources: ["src/admin"] },
      { built: "build/admin-dashboard.js", sources: ["src/bplugins-admin"] },
    ],
  },

  zip: {
    skipDirs: ["assets", "scratchpad"],
    skipFiles: ["mess.txt", "features.txt", "pricing-features.txt"],
    // Must be present, or the zip is not worth shipping.
    required: [
      "build/index.js",
      "build/view.js",
      "includes/PostType.php",
      "vendor/freemius-lite/start.php",
      // The Lite SDK draws its opt-in screen from this.
      "vendor/freemius-lite/build/opt-in-form.js",
      // The dashboard's images, shipped so the screen loads nothing remotely.
      "admin/images/icon-128x128.png",
    ],
    // Runs the data cleanup; the Pro build does it through Freemius instead.
    requiredFree: ["uninstall.php"],
    requiredPro: [
    ],
    // Must never be in the WordPress.org zip.
    forbiddenFree: [
    ],
  },
};
