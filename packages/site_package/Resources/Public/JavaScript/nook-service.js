const printReview = document.querySelector("[data-print-order]");
if (printReview) {
    printReview.hidden = false;
    printReview.addEventListener("click", () => window.print());
}

const personal = document.querySelector("[data-finish] [name=personal]");
if (personal) {
    const refresh = () => {
        for (const input of document.querySelectorAll("#nook-billing input")) {
            input.disabled = !personal.checked;
            input.required = personal.checked && input.type !== "checkbox";
        }
    };
    personal.addEventListener("change", refresh);
    window.addEventListener("pageshow", refresh);
    refresh();
}
