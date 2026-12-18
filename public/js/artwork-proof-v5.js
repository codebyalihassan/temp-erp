(function () {
  'use strict';
  var cfg = window.artworkV5;
  var fallback = document.getElementById('artwork-fallback');
  var dialog = document.getElementById('action-dialog');
  var form = document.getElementById('action-form');
  var message = document.getElementById('action-message');
  var mode = 'approve';

  function toastHost() {
    var host = document.getElementById('proof-toasts');
    if (host) { return host; }
    host = document.createElement('div');
    host.id = 'proof-toasts';
    host.setAttribute('aria-live', 'polite');
    document.body.appendChild(host);
    return host;
  }

  function notify(type, text) {
    if (!text) { return; }
    var el = document.createElement('div');
    el.className = 'proof-toast proof-toast--' + (type || 'warning');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'proof-toast-close';
    close.setAttribute('aria-label', 'Dismiss');
    close.textContent = '\u00d7';
    var body = document.createElement('span');
    body.textContent = text;
    el.appendChild(close);
    el.appendChild(body);
    toastHost().appendChild(el);
    var remove = function () {
      el.classList.add('proof-toast--out');
      window.setTimeout(function () { el.remove(); }, 250);
    };
    close.addEventListener('click', remove);
    window.setTimeout(remove, type === 'error' ? 9000 : 5500);
  }

  function showFallback() { fallback.hidden = false; }
  function showArtwork() {
    if (!cfg.artworkUrl) { return; }
    if (!window.AdobeDC) { showFallback(); return; }
    try {
      var adobe = new window.AdobeDC.View({ clientId: cfg.adobeId, divId: 'adobe-dc-view' });
      adobe.previewFile({ content: { location: { url: cfg.artworkUrl } }, metaData: { fileName: cfg.filename } },
        {
          embedMode: 'SIZED_CONTAINER',
          showDownloadPDF: cfg.showDownloadPDF !== false,
          showPrintPDF: cfg.showPrintPDF !== false
        }).catch(showFallback);
    } catch (error) { showFallback(); }
  }
  if (window.AdobeDC) { showArtwork(); }
  else {
    document.addEventListener('adobe_dc_view_sdk.ready', showArtwork, { once: true });
    window.setTimeout(function () { if (!window.AdobeDC) { showFallback(); } }, 6000);
  }

  function setDialogLoading(on, text) {
    var loading = document.getElementById('dialog-loading');
    var loadingText = document.getElementById('dialog-loading-text');
    var cancel = document.getElementById('cancel-action');
    var confirm = document.getElementById('confirm-action');
    if (loadingText && text) { loadingText.textContent = text; }
    if (loading) { loading.hidden = !on; }
    if (cancel) { cancel.disabled = !!on; }
    if (confirm) { confirm.disabled = !!on; }
  }

  function open(which) {
    mode = which;
    var changes = which === 'changes';
    var commentsField = document.getElementById('comments-field');
    setDialogLoading(false);
    document.getElementById('dialog-heading').textContent = changes ? 'Request changes' : 'Send artwork for signature';
    document.getElementById('dialog-description').hidden = changes;
    if (commentsField) {
      commentsField.hidden = !changes;
      // V6 native Zoho email: never show "Changes required" on the send/signature dialog.
      // dialog label { display:block } can override the [hidden] attribute alone.
      if (cfg.nativeZohoEmail) {
        commentsField.style.display = changes ? '' : 'none';
      }
    }
    document.getElementById('ack-field').hidden = changes;
    document.getElementById('color-field').hidden = changes;
    document.getElementById('confirm-action').textContent = changes
      ? 'Send change request'
      : (cfg.nativeZohoEmail ? 'Send via Zoho Sign' : 'Send Zoho Sign Link');
    dialog.showModal();
  }

  var approve = document.getElementById('approve-button');
  var changes = document.getElementById('changes-button');
  if (approve) { approve.addEventListener('click', function () { open('approve'); }); }
  if (changes) { changes.addEventListener('click', function () { open('changes'); }); }
  document.getElementById('cancel-action').addEventListener('click', function () {
    if (document.getElementById('confirm-action').disabled) { return; }
    dialog.close();
  });
  dialog.addEventListener('cancel', function (event) {
    if (document.getElementById('confirm-action').disabled) { event.preventDefault(); }
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var fields = new FormData(form);
    if (mode === 'approve' && (!fields.has('acknowledgement') || !fields.has('color_acknowledgement'))) {
      var ackMsg = 'Please accept both confirmations before sending the signing link.';
      message.textContent = ackMsg;
      notify('warning', ackMsg);
      return;
    }
    if (mode === 'changes' && !String(fields.get('comments') || '').trim()) {
      var changeMsg = 'Please describe the changes required.';
      message.textContent = changeMsg;
      notify('warning', changeMsg);
      return;
    }

    var busyText = mode === 'approve'
      ? (cfg.nativeZohoEmail ? 'Sending to Zoho Sign… this can take a moment.' : 'Preparing and emailing the secure signing link…')
      : 'Sending change request…';
    setDialogLoading(true, busyText);
    message.textContent = busyText;
    try {
      var response = await fetch(mode === 'approve' ? cfg.approveUrl : cfg.changesUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' }, body: fields
      });
      var result = await response.json();
      if (!response.ok || result.status !== 'success') { throw new Error(result.message || 'The request could not be completed.'); }
      var okMsg = result.message || 'Request completed.';
      setDialogLoading(true, okMsg);
      message.textContent = okMsg;
      notify('success', okMsg);
      window.setTimeout(function () {
        dialog.close();
        setDialogLoading(false);
        if (result.invitation_sent || result.reload) { window.location.reload(); }
      }, result.invitation_sent || result.reload ? 1200 : 400);
    } catch (error) {
      setDialogLoading(false);
      var errMsg = error.message || 'The request could not be completed.';
      message.textContent = errMsg;
      notify('error', errMsg);
      dialog.close();
    }
  });
}());
