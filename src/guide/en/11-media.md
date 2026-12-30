## WebP images and WebM videos

Creates a lighter copy of images (WebP) and videos (WebM) and puts it in the pages in place of the original. It does everything inside the site, with no external services and no limits.

The originals stay in the library under their own name. Pages, galleries and Bricks templates don't change: if you turn the module off, the site goes back to using the originals.

### Images

- New images are converted by themselves when you upload them. This applies to JPG and PNG, in all the sizes WordPress creates.
- For existing ones open **SupermegaYeah toolkit > Dashboard**, **WebP images and WebM videos** tab, and press **Convert the images**. If you close the page, next time it resumes from where it was.
- If the copy is larger than the original, or would change the colors, the original stays.
- If you change **WebP quality**, existing copies stay as they are. To redo them press **Delete the copies** and convert again.

The saving depends on the images. The panel shows the size before and after.

### Videos

Videos are converted by the browser of whoever uploads them, because almost no hosting can do it. You need Chrome or Edge on a computer, and the site over https.

1. Upload an MP4, M4V or MOV video as usual.
2. **WebM videos** appears at the bottom right with the progress.
3. Leave the page open until **Done**. If you close it, the video stays to be converted.

After an upload from elsewhere, for example from the Bricks editor, the conversion does not start by itself. In that case, and for existing videos, use the **Convert the video** button in the module's tab.

In the page the WebM comes first and the original stays as a fallback: visitors with an old browser see the original video. YouTube and Vimeo videos are not involved.

> The conversion can take as long as the video or longer, and uses the processor heavily. For long videos YouTube or Vimeo is a better choice.

### Excluding a file

In the library open the file and tick **Don't convert**, for example for a logo that loses sharpness in WebP. There you also see how large the copy is.

### What stays as it is

Images for social sharing, the site icon and links to download a file always use the original. GIF, SVG and AVIF are not touched.

### Space and cache

- The copies take up extra space on the server, because the originals stay. **Delete the copies** removes them all.
- If a page still shows the old images, clear the site's cache.
- If the site already uses another plugin that creates WebP, keep only one of the two on.
