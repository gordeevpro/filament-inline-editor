(function () {
  const editor = document.querySelector('[data-inline-editor]');
  if (!editor) {
    return;
  }

  const fields = Array.from(document.querySelectorAll('[data-edit]'));
  const status = editor.querySelector('[data-edit-status]');
  const save = editor.querySelector('[data-edit-save]');
  const exit = editor.querySelector('[data-edit-exit]');
  const read = (field) => (field.dataset.editKind === 'rich' ? field.innerHTML : field.textContent.trim());
  const initial = new Map(fields.map((field) => [field, read(field)]));
  const dirty = () => fields.filter((field) => read(field) !== initial.get(field));
  let saving = false;

  function update() {
    const changed = new Set(dirty());
    fields.forEach((field) => field.toggleAttribute('data-edit-dirty', changed.has(field)));
    if (save) {
      save.disabled = saving || changed.size === 0;
    }
  }

  function guard(event) {
    if (dirty().length > 0) {
      event.preventDefault();
      event.returnValue = '';
    }
  }

  if (fields.length === 0 && status) {
    status.textContent = editor.dataset.empty || '';
  }

  for (const field of fields) {
    field.contentEditable = field.dataset.editKind === 'rich' ? 'true' : 'plaintext-only';
    field.addEventListener('input', update);
    field.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && field.dataset.editKind === 'plain') {
        event.preventDefault();
      }
    });
    field.addEventListener('paste', (event) => {
      event.preventDefault();
      const text = event.clipboardData ? event.clipboardData.getData('text/plain') : '';
      document.execCommand('insertText', false, text);
    });
    field.addEventListener('drop', (event) => event.preventDefault());
    field.addEventListener('click', (event) => {
      if (event.target.closest('a')) {
        event.preventDefault();
      }
    });
  }

  window.addEventListener('beforeunload', guard);

  if (exit) {
    exit.addEventListener('click', (event) => {
      if (saving || (dirty().length > 0 && !window.confirm(editor.dataset.discard || ''))) {
        event.preventDefault();
      } else {
        window.removeEventListener('beforeunload', guard);
      }
    });
  }

  if (save) {
    save.addEventListener('click', async () => {
      if (saving || dirty().length === 0) {
        return;
      }

      const changes = dirty().map((field) => ({ path: field.dataset.edit, value: read(field) }));
      saving = true;
      fields.forEach((field) => {
        field.contentEditable = 'false';
      });
      update();

      try {
        const response = await fetch(editor.dataset.url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': editor.dataset.token || '',
          },
          body: JSON.stringify({
            locale: editor.dataset.locale,
            hash: editor.dataset.hash,
            changes,
          }),
        });

        if (!response.ok) {
          const result = await response.json().catch(() => ({}));
          if (status) {
            status.textContent = result.errors?.changes?.[0] ?? (response.status === 409 ? result.message : editor.dataset.failed);
          }
          return;
        }

        window.removeEventListener('beforeunload', guard);
        if (exit) {
          window.location.assign(exit.href);
        }
      } catch (_error) {
        if (status) {
          status.textContent = editor.dataset.failed || '';
        }
      } finally {
        saving = false;
        fields.forEach((field) => {
          field.contentEditable = field.dataset.editKind === 'rich' ? 'true' : 'plaintext-only';
        });
        update();
      }
    });
  }
})();
