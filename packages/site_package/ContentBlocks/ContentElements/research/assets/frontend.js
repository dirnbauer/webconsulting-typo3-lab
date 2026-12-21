const locale = document.documentElement.lang || "en";

async function related(panel) {
    const status = panel.querySelector("p");
    panel.hidden = false;
    status.textContent = panel.dataset.loading;
    try {
        const url = new URL(location.pathname, location.origin);
        url.searchParams.set("r[related]", panel.dataset.related);
        const response = await fetch(url, { referrerPolicy: "no-referrer", signal: AbortSignal.timeout(12000) });
        if (!response.ok) throw new Error();
        const data = await response.json();
        status.textContent = (data.status || data.topic).replace("@date@", new Date(data.fetched).toLocaleString(locale));
        if (data.stale) status.textContent += " · " + panel.dataset.stale;
        for (const work of data.items) {
            const item = document.createElement("li");
            const link = document.createElement("a");
            link.href = work.url;
            link.rel = "noreferrer";
            const title = document.createElement("span");
            title.lang = work.language || "und";
            title.textContent = work.title;
            link.append(title);
            const date = new Date(work.date).toLocaleDateString(locale, { timeZone: "UTC" });
            item.append(link, panel.dataset.external + " · " + new URL(work.url).hostname + " · " + work.institution + " · " + date);
            panel.querySelector("ul").append(item);
        }
    } catch {
        status.textContent = panel.dataset.offline;
    }
}

document.querySelectorAll(".research [data-related]").forEach(related);

for (const form of document.querySelectorAll(".research form#treffer")) {
    const root = form.closest(".research");
    const filters = form.querySelector(".d-solr-filters");
    const input = form.querySelector('input[type="search"]');
    const wide = matchMedia("(min-width: 900px)");
    const sync = () => { filters.open = wide.matches || !!form.querySelector('[role="alert"]'); };
    wide.addEventListener("change", sync);
    sync();

    // A delayed response from autocomplete can arrive after the search was submitted.
    const closeSuggestions = () => {
        if (input.getAttribute("aria-expanded") === "true" && document.activeElement !== input) {
            input.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        }
    };
    new MutationObserver(closeSuggestions).observe(input, { attributeFilter: ["aria-expanded"] });

    // Reuse the server-rendered Fluid components and keep the live Desiderio combobox.
    let pending;
    async function update(url, push) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        form.setAttribute("aria-busy", "true");
        try {
            const response = await fetch(url, { signal: AbortSignal.any([controller.signal, AbortSignal.timeout(15000)]) });
            if (!response.ok || response.redirected) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), "text/html");
            const next = doc.querySelector(".research form#treffer");
            if (controller.signal.aborted) return;
            if (!next?.querySelector("[data-research-results]")) throw new Error();
            for (const selector of [".d-solr-filters__body", "[data-research-results]"]) {
                form.querySelector(selector).replaceWith(next.querySelector(selector));
            }
            for (const field of form.querySelectorAll('input[type="hidden"], input[type="search"]')) {
                field.value = next.elements.namedItem(field.name).value;
            }
            form.dataset.suggest = next.dataset.suggest;
            sync();
            const previous = root.querySelector("[data-related]");
            const panel = doc.querySelector(".research [data-related]");
            if (panel?.dataset.related !== previous?.dataset.related) {
                previous?.remove();
                if (panel) {
                    root.append(panel);
                    related(panel);
                }
            }
            if (push) history.pushState({ research: true }, "", url);
            root.querySelector("[data-research-status]").textContent =
                form.querySelector('[data-slot="result-bar"] [role="status"]')?.textContent || "";
            form.focus({ preventScroll: true });
            closeSuggestions();
            if (push || url.hash === "#treffer") form.scrollIntoView({ block: "start" });
        } catch {
            if (!controller.signal.aborted) location.assign(url);
        } finally {
            if (pending === controller) form.removeAttribute("aria-busy");
        }
    }

    form.addEventListener("submit", event => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        update(url, true);
    });
    form.addEventListener("click", event => {
        const link = event.target.closest(".d-solr-active-facets a, .research-actions a, .d-pagination a");
        if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        event.preventDefault();
        update(url, true);
    });
    window.addEventListener("popstate", () => update(new URL(location.href), false));
}
