# Sample upload documents

Seven neutral files for testing file uploads: the AI chat, the MCP workspace, forms.
Everything in them is fictional. Each one says so in its footer.

| File | What it is |
| --- | --- |
| `sample-order-confirmation.pdf` | Order confirmation of a shop, two items, one page |
| `sample-utility-bill.pdf` | Annual gas bill with the consumption of each month, two pages |
| `sample-invoice.pdf` | Invoice for a workshop, with net amount, VAT and total, one page |
| `sample-annual-statement.pdf` | Annual tax statement of a securities account, one page |
| `sample-ticket.pdf` | Ticket from an issue tracker, with acceptance criteria and a history, one page |
| `sample-screenshot.png` | A made-up application window with a table of tasks, 1600 × 1000 pixels |
| `sample-image.png` | A plain landscape graphic, 1200 × 800 pixels |

The sums in the documents are right, so a question like "what is the balance due?" has one
correct answer.

## Use these, not real documents

`public/fileadmin` is public. A file uploaded to the chat or to the MCP workspace lands in
`fileadmin/ai-chat/` or `fileadmin/mcp/`, where anyone who knows its address can fetch it, and
a data push carries it to production. Upload only these samples when you test.

## Rebuild

The PDFs are printed from the HTML files in `Build/SampleUploads/`, the pictures are drawn by
`make-images.py` in the same folder:

```bash
packages/site_package/Build/SampleUploads/build.sh
```

The script needs a Chromium (it finds Playwright's headless shell by itself), Python 3 with
Pillow, and exiftool.
