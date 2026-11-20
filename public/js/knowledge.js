(() => {
  const field = document.querySelector('[data-knowledge-search]');
  const list = document.getElementById('knowledge-suggestions');
  if (!field || !list) return;
  let timer, pending;
  field.addEventListener('input', () => {
    clearTimeout(timer);
    if (pending) pending.abort();
    list.replaceChildren();
    if (field.value.trim().length < 2) return;
    timer = setTimeout(async () => {
      const controller = new AbortController(); pending = controller;
      try {
        const response = await fetch(field.dataset.knowledgeSearch + '?q=' + encodeURIComponent(field.value.trim()), {signal: controller.signal, headers: {Accept: 'application/json'}});
        if (!response.ok) return;
        const results = await response.json();
        if (pending !== controller) return;
        list.replaceChildren();
        results.forEach(result => {
          if (!/^\/(knowledge-center|faqs)\//.test(result.url)) return;
          const item = document.createElement('li'); item.className = 'list-group-item';
          const link = document.createElement('a'); link.href = result.url; link.textContent = result.title;
          item.append(link); list.append(item);
        });
      } catch (error) { if (error.name !== 'AbortError') list.replaceChildren(); }
    }, 250);
  });
})();
