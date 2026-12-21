# Theme editor

Open [Desiderio → Theme editor](https://typo3-lab.webconsulting.at/desiderio/theme-editor/) for the film,
its transcript and six screenshots. The film uses the English interface. You can switch subtitles
between English, German, Hungarian and Chinese.

## Try the menu at the top

1. On [Themes](https://typo3-lab.webconsulting.at/themes/), open **Theme editor** in the footer.
   Choose **Ember** under **Base theme**, then **Light** under **Colour scheme**.
2. Hover over **Desiderio** in the header. On touch devices close the editor and tap the navigation
   button. The active **Themes** link is orange on a dark surface.
3. Switch **Menu** to **Default / Solid** and reopen the same dropdown. Keep **Menu accent** on **Bold**.

![Default / Solid keeps the bold orange highlight and turns the menu white.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-light-ae802f26.webp)

4. Change **Menu accent** to **Subtle**, then **Menu** to **Inverted / Translucent**. You can see the page
   through the menu. Switch the accent back to **Bold** to compare the same link.

![Bold brings the orange highlight back on the same translucent menu.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-bold-d9372bac.webp)

5. Compare **Marine**, **Bloom** and **Midnight**. Each base resets the individual style choices.
   Choose the base before fine-tuning fonts, icons, corners, controls, focus, shadows, spacing, width,
   divider, header and footer. Default neutral keeps its original solid menu and subtle accent.

## Save a copy or publish the design

Enter a name and choose **Save**. Your saved design follows you between pages and languages on
this site in this browser. Choose it under **My themes** to edit it, or use **Site theme** to return
to the site's design while retaining your copy. Clearing this site's browser data removes saved themes.

![Evening is a saved copy of Midnight. Use ↓ YAML to download its settings.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-saved-d4610854.webp)

Choose **↓ YAML** to download `desiderio-theme.yaml`. Merge its 16 settings into
`config/sites/<site-identifier>/settings.yaml` and flush the TYPO3 caches. Check the site with
**Site theme** selected. The following three lines reproduce the menu in the second screenshot.

```yaml
desiderio.shadcn.preset: ember
desiderio.shadcn.menuColor: inverted-translucent
desiderio.shadcn.menuAccent: bold
```

Set both menu keys to `preset` to use each page's own pair. To offer visitors the footer editor,
enable `desiderio.theme.editor: true` in the site settings. The editor is optional.
See the [extension configuration](https://github.com/dirnbauer/desiderio/blob/main/Documentation/Configuration/Index.rst)
for the available values.
