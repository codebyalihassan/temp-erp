(function () {
  'use strict';
  var cfg = window.artworkV4;
  var view = document.getElementById('adobe-dc-view');
  var fallback = document.getElementById('artwork-fallback');
  var dialog = document.getElementById('action-dialog');
  var form = document.getElementById('action-form');
  var message = document.getElementById('action-message');
  var mode = 'approve';
  function showFallback() { fallback.hidden = false; }
  function showArtwork() {
    if (!cfg.artworkUrl) { return; }
    if (!window.AdobeDC) { showFallback(); return; }
    try {
      var adobe = new window.AdobeDC.View({ clientId: cfg.adobeId, divId: 'adobe-dc-view' });
      adobe.previewFile({ content: { location: { url: cfg.artworkUrl } }, metaData: { fileName: cfg.filename } },
        { embedMode: 'SIZED_CONTAINER', showDownloadPDF: true, showPrintPDF: true })
        .catch(showFallback);
    } catch (error) { showFallback(); }
  }
  if (window.AdobeDC) { showArtwork(); }
  else { document.addEventListener('adobe_dc_view_sdk.ready', showArtwork, { once: true }); window.setTimeout(function () { if (!window.AdobeDC) { showFallback(); } }, 6000); }
  function open(which) {
    mode = which;
    var changes = which === 'changes';
    document.getElementById('dialog-heading').textContent = changes ? 'Request changes' : 'Approve artwork';
    document.getElementById('category-field').hidden = !changes;
    document.getElementById('comments-field').hidden = !changes;
    document.getElementById('ack-field').hidden = changes;
    document.getElementById('color-field').hidden = changes;
    document.getElementById('confirm-action').textContent = changes ? 'Send change request' : (cfg.signEnabled ? 'Continue to Zoho Sign' : 'Confirm approval');
    dialog.showModal();
  }
  var approve = document.getElementById('approve-button');
  var changes = document.getElementById('changes-button');
  if (approve) { approve.addEventListener('click', function () { open('approve'); }); }
  if (changes) { changes.addEventListener('click', function () { open('changes'); }); }
  document.getElementById('cancel-action').addEventListener('click', function () { dialog.close(); });
  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var fields = new FormData(form);
    if (mode === 'approve' && (!fields.has('acknowledgement') || !fields.has('color_acknowledgement'))) { message.textContent = 'Please confirm both review acknowledgements.'; return; }
    if (mode === 'changes' && !String(fields.get('comments') || '').trim()) { message.textContent = 'Please describe the changes required.'; return; }
    var button = document.getElementById('confirm-action');
    button.disabled = true;
    try {
      var response = await fetch(mode === 'approve' ? cfg.approveUrl : cfg.changesUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' }, body: fields });
      var result = await response.json();
      if (!response.ok || result.status !== 'success') { throw new Error(result.message || 'The request could not be completed.'); }
      if (result.redirect_url) { window.location.assign(result.redirect_url); return; }
      window.location.reload();
    } catch (error) { message.textContent = error.message; dialog.close(); }
    finally { button.disabled = false; }
  });
  if (cfg.returned && cfg.statusUrl) {
    var checks = 0;
    var poll = window.setInterval(async function () {
      if (++checks > 30) { window.clearInterval(poll); return; }
      try {
        var response = await fetch(cfg.statusUrl, { credentials: 'same-origin', cache: 'no-store' });
        var status = await response.json();
        if (status.message) { message.textContent = status.message; }
        if (status.terminal) { window.clearInterval(poll); window.location.assign(window.location.pathname); }
      } catch (error) { window.clearInterval(poll); }
    }, 4000);
  }
}());
