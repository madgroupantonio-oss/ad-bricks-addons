## Progressive scale

Enlarges or shrinks the whole page according to the window width, so the layout keeps its proportions.

1. In **Reference width** enter the width you design on. With 1920, a 1536 px window shows the page at 80%.
2. **Minimum scale** and **Maximum scale** set a limit. With a maximum of 1 the page is never enlarged.
3. If text gets small, raise **Font increase**.

At first the module works only from 992 px up and on devices with a mouse. The other items correct vh heights, sliders and lightboxes: leave them as they are unless something looks wrong.

### Only on enlarged displays

Many Windows laptops enlarge everything to 125%, and the site looks too big. To shrink it only there:

1. In **When it applies** choose **Only at a certain display scaling**.
2. In **Display scaling** leave 125.
3. In **Scale at that display scaling** choose how much to shrink. With 0.75 the page goes down to 75%.

On every other screen the page stays as it is. Browser zoom counts too: a visitor who sets it to 125% sees the reduced page.

### Text

- **Text keeps its own size**: spacing and images shrink, text does not.
- **Headings on the same number of lines**: if an enlarged heading wraps more times than you designed, it shrinks just enough.

If the site already has a snippet that zooms the page, turn it off when you turn on the module: together they give wrong sizes. Keep it aside until you have checked the pages. To see a page without the scale add `?ad-scale=off` to the address.
