// The UCP widget owns the sandbox order. Keep the demo copy local to the
// approved receipt and never include the visitor's licence email or chat.
for (const widget of document.querySelectorAll("[data-ucp-checkout]")) {
    const receipt = widget.querySelector("[data-ucp-receipt]");
    const warning = "DEMO · No payment, delivery or fiscal value";
    const notice = widget.querySelector(".ucp-cc__sim");
    if (notice) notice.textContent = warning + ". Approve a sandbox order to download a sample invoice.";
    const email = widget.querySelector("[data-ucp-email]");
    if (email) {
        email.autocomplete = "off";
        email.value = "alex@example.invalid";
        email.readOnly = true;
    }
    if (!receipt) continue;

    const addInvoice = () => {
        const [order, total] = receipt.querySelectorAll(".ucp-cc__receipt-row b");
        if (!order || !total || receipt.querySelector("[data-demo-invoice]")) return;
        const id = order.textContent.match(/Sandbox order ([A-Z0-9]+)$/i)?.[1];
        if (!id) return;
        const title = "Sample invoice · DEMO-UCP-" + id;
        const copy = document.implementation.createHTMLDocument(title);
        copy.documentElement.lang = "en";
        function line(tag, text) {
            const node = copy.createElement(tag);
            node.textContent = text;
            copy.body.append(node);
        }
        line("style", "body{max-width:42rem;margin:5% auto;padding:1rem;font:1rem/1.6 system-ui;color:#172125}h1{font-size:1.55rem}strong{color:#963014}p{padding:.75rem 0;border-bottom:1px solid #ccc}");
        line("strong", warning);
        line("h1", title);
        line("p", "Agent Nexus · UCP demo store · " + new Date().toISOString());
        line("p", order.textContent + " · Alex Muster (demo)");
        for (const row of widget.querySelectorAll(".ucp-cc__cart-row")) {
            line("p", Array.from(row.children, item => item.textContent.trim()).join(" · "));
        }
        line("h2", "Total · " + total.textContent);
        line("strong", warning);
        const link = document.createElement("a");
        link.dataset.demoInvoice = "";
        link.textContent = "Download demo invoice · HTML";
        link.download = "DEMO-UCP-" + id + ".html";
        link.href = "data:text/html;charset=utf-8," + encodeURIComponent("<!doctype html>" + copy.documentElement.outerHTML);
        receipt.append(link);
    };
    new MutationObserver(addInvoice).observe(receipt, {childList: true});
    addInvoice();
}
