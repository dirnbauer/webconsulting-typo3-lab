async function related(panel) {
    const status = panel.querySelector("p");
    panel.hidden = false;
    const jump = panel.closest(".research").querySelector("[data-related-link]");
    if (jump) jump.hidden = false;
    status.textContent = "Aktuelle Veröffentlichungen werden geladen …";
    try {
        const url = new URL(location.pathname, location.origin);
        url.searchParams.set("r[related]", panel.dataset.related);
        const response = await fetch(url, { referrerPolicy: "no-referrer", signal: AbortSignal.timeout(12000) });
        if (!response.ok) throw new Error();
        const data = await response.json();
        status.textContent = data.items.length
            ? `Zum Thema „${data.topic}“ · OpenAlex · Stand ${new Date(data.fetched).toLocaleString("de-AT")}`
            : `Keine aktuellen Veröffentlichungen zum Thema „${data.topic}“ bei OpenAlex gefunden.`;
        if (data.stale) status.textContent += " · Aktualisierung derzeit nicht möglich.";
        for (const work of data.items) {
            const item = document.createElement("li");
            const link = document.createElement("a");
            link.href = work.url;
            link.rel = "noreferrer";
            link.lang = work.language;
            link.textContent = work.title;
            item.append(link, `Extern · ${new URL(work.url).hostname} · ${work.institution} · ${work.date.split("-").reverse().join(".")}`);
            panel.querySelector("ul").append(item);
        }
    } catch {
        status.textContent = "OpenAlex ist derzeit nicht erreichbar. Die Suche im Portal bleibt verfügbar.";
    }
}

document.querySelectorAll(".research [data-related]").forEach(related);

// Keep native disclosure semantics in sync with Desiderio's desktop sidebar.
for (const filters of document.querySelectorAll(".research .d-solr-filters")) {
    const wide = matchMedia("(min-width: 900px)");
    const sync = () => { filters.open = wide.matches || !!filters.closest("form").querySelector('[role="alert"]'); };
    wide.addEventListener("change", sync);
    sync();
}
