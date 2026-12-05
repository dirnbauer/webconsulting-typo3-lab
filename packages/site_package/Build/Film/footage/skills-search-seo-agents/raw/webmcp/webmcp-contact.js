// typo3-webmcp: one page-scoped tool for the visible contact form. It fills the fields a visitor
// can fill and stops: it never ticks the consent box and never submits. Progressive enhancement:
// without document.modelContext nothing happens.
const form = document.querySelector('form[id^="contact-"]');
const mc = document.modelContext;
if (form && mc && typeof mc.registerTool === 'function') {
  const field = (id) => form.querySelector(`[name$="[${id}]"]`);
  const controller = new AbortController();
  mc.registerTool({
    name: 'prepare_contact_message',
    description: 'Fill the contact form on this page with a name, an email address and a message. Does not tick the consent box and does not send: the visitor reviews and sends.',
    inputSchema: {
      type: 'object',
      properties: {
        name: { type: 'string', minLength: 1, maxLength: 120, description: 'Full name of the sender' },
        email: { type: 'string', format: 'email', maxLength: 200, description: 'Reply address' },
        message: { type: 'string', minLength: 1, maxLength: 2000, description: 'The message text' },
      },
      required: ['name', 'email', 'message'],
      additionalProperties: false,
    },
    annotations: { readOnlyHint: false, untrustedContentHint: false, consequentialHint: false },
    async execute(args) {
      const clip = (v, n) => String(v ?? '').slice(0, n);
      const values = { name: clip(args.name, 120), email: clip(args.email, 200), message: clip(args.message, 2000) };
      if (!values.name || !values.message || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email)) {
        return { content: [{ type: 'text', text: 'Invalid input: name, a valid email address and a message are required.' }], isError: true };
      }
      for (const [id, value] of Object.entries(values)) {
        const el = field(id);
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
      }
      field('consent')?.focus();
      return { content: [{ type: 'text', text: JSON.stringify({ filled: Object.keys(values), consent: 'left for the visitor', submitted: false }) }] };
    },
  }, { signal: controller.signal });
  window.addEventListener('pagehide', () => controller.abort(), { once: true });
}
