const printReview = document.querySelector("[data-print-order]");
if (printReview) {
    printReview.hidden = false;
    printReview.addEventListener("click", () => window.print());
}
