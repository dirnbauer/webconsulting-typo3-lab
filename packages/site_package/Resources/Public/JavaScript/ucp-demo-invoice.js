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
            return node;
        }
        line("style", "body{max-width:42rem;margin:5% auto;padding:1rem;font:1rem/1.6 system-ui;color:#172125}h1{font-size:1.55rem}strong{color:#963014}p{padding:.75rem 0;border-bottom:1px solid #ccc}");
        line("strong", warning);
        line("h1", title);
        line("p", "Agent Nexus · UCP demo store · " + new Date().toISOString());
        const buyer = line("p", order.textContent + " · Alex Muster (demo)");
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
        receipt.append(link, billingForm(id, fields => {
            const address = [fields.name, fields.street, fields.zip, fields.city].filter(Boolean).join(" · ");
            buyer.textContent = order.textContent + " · " + (address ? address + " · AT" : "Alex Muster (demo)");
            link.href = "data:text/html;charset=utf-8," + encodeURIComponent("<!doctype html>" + copy.documentElement.outerHTML);
        }));
    };
    new MutationObserver(addInvoice).observe(receipt, {childList: true});
    addInvoice();
}

function billingForm(reference, updateCopy) {
    const details = document.createElement("details");
    details.dataset.invoiceBilling = "";
    details.innerHTML = `
        <summary>Use my billing details and email a demo invoice</summary>
        <p>Optional · Austrian addresses only. Your details stay out of the agent chat.
        Request a code within one hour of approval. No payment or delivery.</p>
        <form method="post">
            <label class="ucp-cc__field">Full name<input class="ucp-cc__input" name="name" autocomplete="billing name" maxlength="80" required></label>
            <label class="ucp-cc__field">Street and number<input class="ucp-cc__input" name="street" autocomplete="billing address-line1" maxlength="100" required></label>
            <label class="ucp-cc__field">Postcode<input class="ucp-cc__input" name="zip" autocomplete="billing postal-code" inputmode="numeric" pattern="[1-9][0-9]{3}" maxlength="4" required></label>
            <label class="ucp-cc__field">City<input class="ucp-cc__input" name="city" autocomplete="billing address-level2" maxlength="65" required></label>
            <label class="ucp-cc__field">Email<input class="ucp-cc__input" name="email" type="email" autocomplete="billing email" maxlength="160" required></label>
            <p role="status"></p>
            <label class="ucp-cc__field" hidden>Verification code<input class="ucp-cc__input" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required disabled></label>
            <button type="submit" class="ucp-cc__approve">Email a verification code</button>
            <button type="button" class="ucp-cc__decline" hidden>Request a new code</button>
        </form>`;
    const form = details.querySelector("form");
    const code = form.elements.code;
    const [submit, resend] = form.querySelectorAll("button");
    const status = form.querySelector("[role=status]");
    const browser = crypto.randomUUID();
    const messages = {
        code: "Check your inbox and enter the six-digit code within 10 minutes.",
        wrong: "Incorrect code. Try again.",
        expired: "Code expired. Request a new one.",
        sent: "Demo invoice sent. No payment or delivery.",
        invalid: "Check your billing details.",
        unavailable: "This sandbox order is no longer available.",
        limit: "Too many requests. Try again in an hour.",
        error: "Could not send email. Please try again.",
    };
    function verification(active) {
        code.disabled = code.parentElement.hidden = resend.hidden = !active;
        code.value = "";
        submit.textContent = active ? "Verify and send demo invoice" : "Email a verification code";
    }
    form.addEventListener("input", event => {
        if (event.target === code) return;
        verification(false);
        status.textContent = "";
        updateCopy(Object.fromEntries(new FormData(form)));
    });
    async function send(action) {
        if (submit.disabled) return;
        const body = new URLSearchParams(new FormData(form));
        body.set("demoInvoice", action);
        body.set("reference", reference);
        body.set("browser", browser);
        submit.disabled = resend.disabled = true;
        for (const input of form.querySelectorAll("input")) input.readOnly = true;
        let result;
        try {
            const response = await fetch(location.pathname, {method: "POST", headers: {"X-Demo-Invoice": "ucp"}, body});
            result = (await response.json()).status;
        } catch {
            result = "error";
        }
        status.textContent = messages[result] || messages.error;
        const done = result === "sent";
        for (const input of form.querySelectorAll("input")) input.readOnly = done;
        submit.hidden = done;
        submit.disabled = resend.disabled = done;
        verification(result === "code" || result === "wrong" || (result === "limit" && !code.disabled));
        if (!code.disabled) code.focus();
    }
    form.addEventListener("submit", event => {
        event.preventDefault();
        send(code.disabled ? "request" : "verify");
    });
    resend.addEventListener("click", () => send("request"));
    return details;
}
