/* Administrator-only Stripe test authorization. No Hostaway or reservation operation. */
(() => {
  const root = document.querySelector('#ssb-stripe-test'), config = window.SiloSuitesStripeTest;
  if (!root || !config) return;
  const form = root.querySelector('form'), message = root.querySelector('[data-message]');
  let stripe, elements, paymentElement, busy = false;
  function setBusy(value) { busy = value; root.querySelectorAll('button').forEach(button => { button.disabled = value; }); }
  function clearForm() { if (paymentElement) paymentElement.destroy(); paymentElement = null; elements = null; form.hidden = true; }
  async function request(operation) {
    const response = await fetch(config.endpoint, {method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: {'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce}, body: JSON.stringify({operation})});
    const data = await response.json();
    if (!response.ok || data.status === 'error') throw new Error(data.message || 'Test request failed. Retry this same test.');
    if (data.mode !== 'test' || data.amount_minor !== 100 || data.currency !== 'USD' || data.reservation_created !== false) throw new Error('Test response could not be verified.');
    return data;
  }
  function showState(data) { message.textContent = data.message; if (['requires_capture', 'canceled', 'succeeded', 'reset'].includes(data.payment_status)) clearForm(); }
  async function perform(operation) {
    if (busy) return;
    setBusy(true); message.textContent = 'Checking Stripe test state…';
    try {
      const data = await request(operation); showState(data);
      if (operation === 'start' && data.client_secret && data.publishable_key?.startsWith('pk_test_')) {
        clearForm(); stripe = window.Stripe(data.publishable_key);
        elements = stripe.elements({clientSecret: data.client_secret});
        paymentElement = elements.create('payment', {layout: 'tabs'}); paymentElement.mount(root.querySelector('[data-payment-element]')); form.hidden = false;
        paymentElement.on('loaderror', () => { message.textContent = 'Stripe could not load the test form. Verify the test-key pairing and connection; no reservation was created.'; });
      }
    } catch (error) { message.textContent = error.message || 'Could not complete this test. Check status before retrying.'; }
    finally { setBusy(false); }
  }
  root.querySelector('[data-start]').addEventListener('click', () => perform('start'));
  root.querySelector('[data-status]').addEventListener('click', () => perform('status'));
  root.querySelector('[data-cancel]').addEventListener('click', () => perform('cancel'));
  root.querySelector('[data-reset]').addEventListener('click', () => perform('reset'));
  form.addEventListener('submit', async event => {
    event.preventDefault(); if (busy || !stripe || !elements) return;
    setBusy(true); message.textContent = 'Authorizing in Stripe test mode…';
    try {
      const result = await stripe.confirmPayment({elements, redirect: 'if_required'});
      if (result.error) { message.textContent = result.error.message || 'Test authorization failed. Correct the test details or check status.'; return; }
      // Never trust the browser's payment result as a booking or verified authorization.
      showState(await request('status'));
    } catch (_) { message.textContent = 'The result is uncertain. Use Check status to reconcile this same test before retrying.'; }
    finally { setBusy(false); }
  });
})();
