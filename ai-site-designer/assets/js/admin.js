(function () {
  const btn = document.getElementById('aisd-generate-btn');
  if (!btn) return;

  const typeEl = document.getElementById('aisd-type');
  const promptEl = document.getElementById('aisd-prompt');
  const targetPageEl = document.getElementById('aisd-target-page');
  const resultEl = document.getElementById('aisd-result');
  const linkWrapEl = document.getElementById('aisd-link-wrap');
  const editLinkEl = document.getElementById('aisd-edit-link');

  btn.addEventListener('click', async function () {
    const prompt = (promptEl.value || '').trim();
    if (!prompt) {
      resultEl.textContent = 'Please enter a prompt.';
      return;
    }

    btn.disabled = true;
    resultEl.textContent = AISD_CONFIG.i18n.generating;
    linkWrapEl.style.display = 'none';

    try {
      const response = await fetch(`${AISD_CONFIG.restBase}/generate`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': AISD_CONFIG.nonce,
        },
        body: JSON.stringify({
          type: typeEl.value,
          prompt,
          targetPageId: parseInt(targetPageEl.value || '0', 10),
        }),
      });

      const data = await response.json();
      if (!response.ok) {
        throw new Error(data.message || 'Request failed');
      }

      resultEl.textContent = JSON.stringify(data.data, null, 2);

      if (data.data && data.data.edit_link) {
        editLinkEl.href = data.data.edit_link;
        linkWrapEl.style.display = 'block';
      }
    } catch (err) {
      resultEl.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });
})();
