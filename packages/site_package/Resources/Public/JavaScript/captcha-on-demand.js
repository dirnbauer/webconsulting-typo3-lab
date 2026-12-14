// The local SDK creates remote frames as soon as it runs. Leave the existing
// server-side challenge and validation in place, including on failed requests.
(() => {
  const loader = document.currentScript;
  const src = new URL(loader.dataset.sdk, document.baseURI);
  if (src.origin !== location.origin) return;

  let loading = false;
  function activate(event) {
    const form = event.target.closest?.('form');
    const widget = form?.querySelector('.frc-captcha[data-sitekey]');
    if (!widget || loading) return;
    loading = true;
    // The first focus event has already happened when the SDK arrives.
    widget.dataset.start = 'auto';
    const script = document.createElement('script');
    script.src = src.href;
    if (loader.nonce) script.nonce = loader.nonce;
    script.onload = () => {
      for (const type of events) document.removeEventListener(type, activate, true);
    };
    script.onerror = () => {
      script.remove();
      loading = false;
    };
    document.head.append(script);
  }
  const events = ['focusin', 'input', 'click'];
  for (const type of events) document.addEventListener(type, activate, true);
})();
