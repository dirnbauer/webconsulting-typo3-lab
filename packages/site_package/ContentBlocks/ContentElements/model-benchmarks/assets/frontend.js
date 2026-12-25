// The complete values are already in the ranking. Fit as many labels as the
// plot allows, reserving room for the highlighted models and every point.
function labelPoints(plot, dots) {
    for (const dot of dots) dot.dataset.label = "measure";
    // Layout coordinates stay stable while a page section is fading or sliding into view.
    const width = plot.clientWidth;
    const height = plot.clientHeight;
    const points = dots.map((dot) => ({
        dot, x: dot.offsetLeft, y: dot.offsetTop,
        w: dot.firstElementChild.offsetWidth, h: dot.firstElementChild.offsetHeight,
        active: dot.classList.contains("is-active"),
    }));
    const occupied = points.map(({ x, y, active }) => {
        const radius = active ? 10 : 6;
        return { left: x - radius, right: x + radius, top: y - radius, bottom: y + radius };
    });
    points.sort((a, b) => Number(b.active) - Number(a.active));
    for (const { dot, x, y, w, h, active } of points) {
        const gap = active ? 13 : 9;
        const positions = [[x + gap, y - h / 2], [x - gap - w, y - h / 2]];
        // A selected point in a dense cluster can use a short vertical leader.
        for (let distance = gap; distance <= (active ? height : gap); distance += 8) {
            for (const offset of active ? [0.5, 0.9, 0.1] : [0.5]) {
                const left = Math.max(0, Math.min(x - w * offset, width - w));
                positions.push([left, y - distance - h], [left, y + distance]);
            }
        }
        dot.dataset.label = "hidden";
        dot.style.removeProperty("--leader");
        for (const [left, top] of positions) {
            const right = left + w;
            const bottom = top + h;
            if (left < 0 || right > width || top < 0 || bottom > height) continue;
            if (occupied.some((box) => left < box.right && right > box.left && top < box.bottom && bottom > box.top)) continue;
            occupied.push({ left, right, top, bottom });
            dot.dataset.label = "placed";
            dot.firstElementChild.style.left = `${left - x}px`;
            dot.firstElementChild.style.top = `${top - y}px`;
            if (active && (bottom < y - gap || top > y + gap)) {
                dot.style.setProperty("--leader", `${Math.max(y - bottom, top - y) - gap}px`);
                dot.dataset.label = bottom < y ? "above" : "below";
            }
            break;
        }
    }
}

for (const chart of document.querySelectorAll(".lab-comparison")) {
    const plot = chart.querySelector(".lab-scatter");
    const dots = [...plot.querySelectorAll("[data-point]")];
    const select = chart.querySelector("select");
    if (!dots.length) continue;
    const initial = dots.filter((dot) => dot.classList.contains("is-active"));
    if (initial.length > 1) {
        select.add(new Option(initial.map((dot) => dot.textContent.trim()).join(" + "), ""), 0);
    }
    select.value = initial.length > 1 ? "" : (initial[0] ?? dots[0]).dataset.point;
    select.parentElement.hidden = false;
    const update = () => {
        const selected = select.value ? [select.value] : initial.map((dot) => dot.dataset.point);
        for (const dot of dots) dot.classList.toggle("is-active", selected.includes(dot.dataset.point));
        for (const row of chart.querySelectorAll("[data-rank]")) row.classList.toggle("is-active", selected.includes(row.dataset.rank));
        labelPoints(plot, dots);
    };
    select.addEventListener("change", update);
    for (const dot of dots) {
        dot.addEventListener("click", () => {
            select.value = dot.dataset.point;
            update();
        });
    }
    new ResizeObserver(() => labelPoints(plot, dots)).observe(plot);
    document.fonts.ready.then(() => labelPoints(plot, dots));
}
