# Theme editor

Open [Design system → Theme editor](https://typo3-lab.webconsulting.at/desiderio/theme-editor/) for the
3 min 32 s walkthrough, its transcript and twelve screenshots. The film uses the English interface. You can switch subtitles
between English, German, Hungarian and Chinese.

## Try the menu at the top

1. On [Themes](https://typo3-lab.webconsulting.at/desiderio/themes/), open **Theme editor** in the footer.
   Choose **Ember** under **Base theme**, then **Light** under **Colour scheme**.
2. Hover over **Design system** in the header. On touch devices close the editor and tap the navigation
   button. The active **Themes** link is orange on a dark surface.
3. Switch **Menu** to **Default / Solid** and reopen the same dropdown. Keep **Menu accent** on **Bold**.

![Default / Solid keeps the bold orange highlight and turns the menu white.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-light-f5a77438.webp)

4. Change **Menu accent** to **Subtle**, then **Menu** to **Inverted / Translucent**. You can see the page
   through the menu. Switch the accent back to **Bold** to compare the same link.

![Bold brings the orange highlight back on the same translucent menu.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-bold-eef465be.webp)

5. Compare **Marine**, **Bloom** and **Midnight**. Each base resets the individual style choices.
   Choose the base before fine-tuning fonts, icons, corners, controls, focus, shadows, spacing, width,
   divider, header and footer. Default neutral keeps its original solid menu and subtle accent.

## Check the result on a real page

Save a copy and open [Pricing](https://typo3-lab.webconsulting.at/pricing/). Open the editor in
the footer and scroll the page back to **Support plans**. Leave the editor open on a desktop.
On a phone, close the panel after each change.

| Film | What to try | Where to look |
| --- | --- | --- |
| 0:00 | Choose a base theme, menu surface and accent | Open Design system in the header and point to an entry. |
| 0:50 | Change Headings, Body font and Icons | Compare the plan names, line breaks and check marks. |
| 1:15 | Switch Corners from None to Full | Look at the top corners of the cards. |
| 1:24 | Compare None, Small, Medium and Large under Shadow | Watch the area below the plan buttons. The close-up starts at 1:40. |
| 1:47 | Change Control size and Focus ring | Tab to a plan button to see its outline. |
| 2:05 | Switch Colour scheme, Divider and Spacing | Compare the light and dark pages, then the line and gap above Support plans. Dividers appear between plain sections. |
| 2:33 | Try Narrow and Wide, then Solid and Sticky | Count the plans per row on a desktop and scroll to see whether the header stays visible. |
| 2:52 | Change Footer from Centered to Minimal | Look for the site name above the links. |
| 3:02 | Compare three bases and save one | Picking a base resets individual overrides. Save your changes before comparing. |

### Compare the shadows

Keep the same two plans in view. Start at **1:24** and watch the bottom edge below each
button. At **1:40** the film zooms in so you can compare **None** with **Large**.

| None | Small |
| --- | --- |
| ![Only the fine card border remains.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-shadow-none-cfabe9ca.webp) | ![The shadow stays close to the lower edge.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-shadow-small-f7e780f3.webp) |
| **Medium** | **Large** |
| ![The shadow reaches farther below the card.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-shadow-medium-a3f050cf.webp) | ![A broad shadow is visible below both cards.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-shadow-large-924330b7.webp) |

At **2:05**, keep **Shadow** on **Large** and switch **Colour scheme** to **Dark**.
Look at the top edge of each card. The highlight gets brighter as you go from Small to Large.

![Large adds a fine highlight across the top of the dark cards.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-shadow-dark-5d600164.webp)

**From theme** restores the original shadow for each component. With a manual setting, reopen
the header menu to see the same choice on the dropdown. The preset samples on Themes keep
their own styling so you can compare them.

![The first button has a 3 px keyboard focus ring.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-focus-2f215d3d.webp)

## Save a copy or publish the design

Enter a name and choose **Save**. Your saved design follows you between pages and languages on
this site in this browser. Choose it under **My themes** to edit it, or use **Site theme** to return
to the site's design while retaining your copy. Clearing this site's browser data removes saved themes.

![Evening is a saved copy of Midnight. Use ↓ YAML to download its settings.](../../packages/site_package/Resources/Public/Walkthroughs/stills/theme-editor-saved-7a1f17df.webp)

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
