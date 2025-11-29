document.addEventListener('DOMContentLoaded', () => {
  const root   = document.getElementById('events-list');
  const empty  = document.getElementById('empty');
  const qInput = document.getElementById('q');

  async function load(q = '') {
    root.innerHTML = '';
    empty.classList.add('hidden');

    const url = new URL('api/events.php', location.href);
    if (q.trim()) url.searchParams.set('q', q.trim());

    try {
      const res  = await fetch(url.toString(), { credentials: 'same-origin' });
      const text = await res.text();
      let data;
      try { data = JSON.parse(text); }
      catch (e) { console.error('Bad JSON from api/events.php:\n', text); throw e; }

      if (!data.ok || !Array.isArray(data.events) || data.events.length === 0) {
        empty.classList.remove('hidden');
        return;
      }

      for (const ev of data.events) {
        const mine = window.__ME__ && Number(window.__ME__.id) === Number(ev.user_id);
        const card = document.createElement('div');
        card.className = 'p-3 rounded-xl bg-white shadow flex flex-col gap-1';

        card.innerHTML = `
          <h3 class="font-semibold text-lg">${ev.title ?? ''}</h3>
          <p class="text-sm text-gray-600">${ev.venue ?? ''}</p>
          <p class="text-sm">${ev.starts_at ?? ''}${ev.ends_at ? ' – ' + ev.ends_at : ''}</p>
          <p class="text-sm">${ev.description ?? ''}</p>
          <p class="text-xs text-gray-500">Organizer: ${ev.organizer_name ?? ''}</p>

          <div class="mt-2 flex gap-2">
            <button type="button" class="btn btn-xs btn-primary js-reg"  data-id="${ev.id}">Register</button>
            <button type="button" class="btn btn-xs js-unreg"             data-id="${ev.id}">Unregister</button>

            <button type="button" class="btn btn-xs btn-outline js-edit ${mine ? '' : 'hidden'}"
                    data-id="${ev.id}">Edit</button>
            <button type="button" class="btn btn-xs btn-error js-del ${mine ? '' : 'hidden'}"
                    data-id="${ev.id}">Delete</button>
          </div>
        `;
        root.appendChild(card);
      }
    } catch (err) {
      console.error(err);
      root.innerHTML = '<p class="text-red-600">Could not load events.</p>';
    }
  }

  // Debounced search
  if (qInput) {
    let t;
    qInput.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => load(qInput.value || ''), 300);
    });
  }

  // One delegated click handler for all action buttons
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;

    // helper: POST FormData & robustly parse JSON
    async function postJson(url, fd) {
      const res  = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
      const text = await res.text();
      let j;
      try { j = JSON.parse(text); }
      catch { console.error(`Non-JSON from ${url}:\n`, text); return { ok:false, error:'bad_json', raw:text }; }
      return j;
    }

    // REGISTER
  if (btn.classList.contains('js-reg')) {
    const id = btn.dataset.id;
    const title = btn.dataset.title || '';
    // redirect to register.html with query params
    window.location.href = `registration.html?id=${encodeURIComponent(id)}&title=${encodeURIComponent(title)}`;
    return;
  }

    // UNREGISTER
    if (btn.classList.contains('js-unreg')) {
      const id = btn.dataset.id;
      const fd = new FormData();
      fd.append('event_id', id);
      fd.append('action', 'unregister');
      const j = await postJson('api/register.php', fd);
      console.log('unregister result:', j);
      if (!j?.ok) {
        if (j?.error === 'auth') alert('Please login first.');
        else alert('Unregister failed');
      } else {
        load(qInput?.value || '');
      }
      return;
    }

    // EDIT (prompt-based quick editor)
    if (btn.classList.contains('js-edit')) {
      const id = btn.dataset.id;
      const title      = prompt('New title:');              if (title === null) return;
      const venue      = prompt('Venue (optional):', '') ?? '';
      const starts_at  = prompt('Starts at (YYYY-MM-DD HH:MM:SS):', '') ?? '';
      const ends_at    = prompt('Ends at (optional):', '') ?? '';
      const capacity   = prompt('Capacity (optional number):', '') ?? '';
      const desc       = prompt('Description (optional):', '') ?? '';

      if (!title.trim() || !starts_at.trim()) { alert('Title and Starts at are required.'); return; }

      const fd = new FormData();
      fd.append('id', id);
      fd.append('title', title.trim());
      fd.append('venue', venue.trim());
      fd.append('starts_at', starts_at.trim());
      fd.append('ends_at', ends_at.trim());
      fd.append('capacity', capacity.trim());
      fd.append('description', desc.trim());

      const j = await postJson('api/update_event.php', fd);
      console.log('update result:', j);
      if (!j?.ok) alert('Update failed');
      else load(qInput?.value || '');
      return;
    }

    // DELETE
    if (btn.classList.contains('js-del')) {
      const id = btn.dataset.id;
      if (!confirm('Delete this event?')) return;
      const fd = new FormData();
      fd.append('id', id);
      const j = await postJson('api/delete_event.php', fd);
      console.log('delete result:', j);
      if (!j?.ok) alert('Delete failed');
      else load(qInput?.value || '');
      return;
    }
  });

  // initial render
  load('');
});
