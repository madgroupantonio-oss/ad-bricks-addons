## Layered scenes

A scene is an animated composition: images, text, SVG and shapes that enter, move and leave on a timeline.

### Creating a scene

1. Open **Scenes > New scene** and choose **From an example** to see how it works, or **Empty**.
2. Add layers with **+ Text**, **+ Image**, **+ SVG** and **+ Shape**, then drag them in the preview.
3. Click a layer to open its properties: **Content**, **Position**, **Motion**.
4. In the timeline drag the blocks to change start and duration. The layer at the top of the list is the one in front.
5. Choose **Phone** and press **Arrange the layers for phone**. Otherwise the computer scene is only scaled down and small text becomes hard to read.
6. Press **Save**.

To change when the scene starts, click outside the layers: the scene options appear on the right. If it moves endlessly, turn on **Show a button to stop it**.

### Putting it in a page

- One scene: `[ad_scene id="1"]`. Copy the exact shortcode from the scene list.
- Several scenes that alternate: `[ad_scene id="1,2" hold="4" fx="slide"]`. `hold` is the pause in seconds, `fx` can be `fade`, `slide` or `none`.

If you trash a scene, it also disappears from the pages where you put it.

In Bricks you can build it in the editor with **SupermegaYeah Scene**. Every element placed directly inside is a layer, and its timing is in the **SupermegaYeah Layer** group. **SupermegaYeah Scene sequence** holds several scenes and alternates them.
