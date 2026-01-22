(function () {
  document.addEventListener('DOMContentLoaded', () => {
    // ===== DOM HOOKS (guarded) =====
    const calRoot   = document.getElementById('ama-cal');
    const monthEl   = document.getElementById('ama-month');
    const prevBtn   = document.getElementById('ama-prev');
    const nextBtn   = document.getElementById('ama-next');
    const slotsBox  = document.getElementById('ama-slots');
    const inputDate = document.getElementById('ama-date');
    const inputHour = document.getElementById('ama-hour');
    const formInputDetail = document.getElementById('ama-form-detail');
    const formInputAgreement = document.getElementById('ama-form-agreement');
    const formInputButton = document.getElementById('ama-form-button');

    // NEW: toggle pill elements (optional but recommended)
    const dateToggleWrap = document.getElementById('ama-date-toggle');
    const datePill       = document.getElementById('ama-date-pill');
    const datePillText   = document.getElementById('ama-date-pill-text');

    // Calendar column container (so we can hide/show the whole column neatly)
    const calContainer = calRoot ? calRoot.parentElement : null;

    // Your form + fields (guard if not present)
    const form = document.querySelector('form.formify-forms');
    const firstNameEl = form ? form.querySelector('input[name="first-name"]') : null;
    const lastNameEl  = form ? (form.querySelector('input[placeholder="Last Name"]') || form.querySelector('input[name="last-name"]')) : null;
    const emailEl     = form ? form.querySelector('input[type="email"]') : null;
    const phoneEl     = document.getElementById('phone');

    // If the picker container isn't on this page, bail quietly
    if (!calRoot || !monthEl || !prevBtn || !nextBtn || !slotsBox || !inputDate || !inputHour) {
      console.warn('[reserve-main] Picker elements not found. Skipping init.');
      return;
    }
    if (!form) {
      console.warn('[reserve-main] Form element not found. Submit hook not attached.');
    }

    const API_URL = '../api.php'; // adjust if api.php is elsewhere
    const maxFutureDays = 40;     // limit how far ahead user can book

    // ===== State =====
    const today = new Date(); today.setHours(0,0,0,0);
    let currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedDate = null; // 'YYYY-MM-DD'
    let selectedHour = null; // number
    let mode = 'date';       // 'date' | 'time'

    prevBtn.addEventListener('click', () => {
      currentMonth.setMonth(currentMonth.getMonth() - 1);
      renderCalendar();
    });
    nextBtn.addEventListener('click', () => {
      currentMonth.setMonth(currentMonth.getMonth() + 1);
      renderCalendar();
    });

    function pad2(n){ return String(n).padStart(2, '0'); }

    // Format a Date -> 'YYYY-MM-DD' in **local** time
    function toISODateLocal(d){
    return `${d.getFullYear()}-${pad2(d.getMonth()+1)}-${pad2(d.getDate())}`;
    }

    // Add days in **local** time (preserve local midnight)
    function addDaysLocal(d, n){
    const x = new Date(d.getFullYear(), d.getMonth(), d.getDate()); // local midnight
    x.setDate(x.getDate() + n);
    return x;
    }

    // Parse 'YYYY-MM-DD' -> Date at **local** midnight
    function parseISOToLocalDate(iso){
    const [y,m,da] = iso.split('-').map(Number);
    return new Date(y, (m-1), da); // local
    }

    const toISO = toISODateLocal;
    const addDays = addDaysLocal;
    
    // JP date label (e.g., 2025年11月2日(日))
    function formatJP(iso){
        const d = parseISOToLocalDate(iso);
        const wd = ['日','月','火','水','木','金','土'][d.getDay()];
        return `${d.getFullYear()}年${d.getMonth()+1}月${d.getDate()}日(${wd})`;
    }

    // Toggle calendar/time visibility based on mode
    function updateView(){
      if (!calContainer) return; // safety
      if (mode === 'date') {
        calContainer.classList.remove('ama-hidden');
        slotsBox.classList.add('ama-hidden');
        if (dateToggleWrap) dateToggleWrap.style.display = 'none';

        formInputDetail.style.display = 'none';
        formInputButton.style.display = 'none';
      } else {
        calContainer.classList.add('ama-hidden');
        slotsBox.classList.remove('ama-hidden');
        if (dateToggleWrap) {
          dateToggleWrap.style.display = 'block';
          if (datePillText) datePillText.textContent = selectedDate ? formatJP(selectedDate) : '—';
        }

        formInputDetail.style.display = 'block';
        formInputButton.style.display = 'block';
      }
    }

    async function fetchJSON(url){
      const r = await fetch(url, { credentials: 'same-origin' });
      if(!r.ok) throw new Error('Network');
      return r.json();
    }

    async function loadAvailability(iso){
      slotsBox.innerHTML = '<div class="ama-center">読み込み中…</div>';
      try{
        const data = await fetchJSON(`${API_URL}?action=availability&date=${iso}`);
        if (data.closed) {
          slotsBox.innerHTML = `
            <div class="ama-center">
              <div style="font-size:28px; margin-bottom:6px">😴</div>
              <div>休診日または受付時間外です</div>
              <div class="muted">別の日付をお選びください</div>
            </div>`;
          inputDate.value = ''; inputHour.value = '';
          selectedHour = null;
          return;
        }
        let html = `<div class="ama-grid">`;
        for (const s of data.slots) {
          const sel = (selectedHour===s.hour);
          html += `
            <button type="button" class="ama-chip ${s.disabled?'disabled':''} ${sel?'selected':''}"
                    data-hour="${s.hour}" ${s.disabled?'disabled':''}>
              <div style="font-weight:700">${s.label} - <small>${s.full ? '満席' : ('残り ' + s.remaining)}</small></div>
              
            </button>`;
        }
        html += `</div>`;
        slotsBox.innerHTML = html;

        Array.from(slotsBox.querySelectorAll('.ama-chip')).forEach(btn=>{
          btn.addEventListener('click', ()=>{
            if(btn.classList.contains('disabled')) return;
            selectedHour = parseInt(btn.getAttribute('data-hour'),10);
            inputHour.value = String(selectedHour);
            Array.from(slotsBox.querySelectorAll('.ama-chip')).forEach(b=>b.classList.remove('selected'));
            btn.classList.add('selected');
          });
        });
      }catch(e){
        slotsBox.innerHTML = '<div class="ama-center">読み込みに失敗しました</div>';
      }
    }

    function renderCalendar(){
  // month header
  monthEl.textContent = `${currentMonth.getFullYear()}年 ${currentMonth.getMonth()+1}月`;

  // start from the Sunday of the first week shown
  const first = new Date(currentMonth.getFullYear(), currentMonth.getMonth(), 1); // local
  const start = new Date(first);
  start.setDate(1 - first.getDay()); // go back to Sunday

  let html = '';
  const cells = [];
  for (let i = 0; i < 35; i++) { // 5 weeks * 7 days
    const d = addDaysLocal(start, i);
    const iso = toISODateLocal(d);
    const disabled = d < today || ((d - today) / 86400000) > maxFutureDays;
    const inMonth = d.getMonth() === currentMonth.getMonth();
    cells.push({ d, iso, disabled, inMonth });
  }

  // build 4 rows
  for (let r = 0; r < 5; r++) {
    html += '<div class="ama-week">';
    for (let c = 0; c < 7; c++) {
      const i = r * 7 + c, cell = cells[i];
      html += `
        <button type="button"
          class="ama-day ${cell.inMonth ? '' : 'muted'} ${selectedDate === cell.iso ? 'selected' : ''} ${cell.disabled ? 'disabled' : ''}"
          data-iso="${cell.iso}" ${cell.disabled ? 'disabled' : ''}>
          <div>${cell.d.getDate()}</div>
          <div class="ama-badge"><span class="ama-dot"></span></div>
        </button>`;
    }
    html += '</div>';
  }
  calRoot.innerHTML = html;

  // click a day → set date, load slots, switch to time mode
  Array.from(calRoot.querySelectorAll('.ama-day')).forEach(el => {
    el.addEventListener('click', async () => {
      const iso = el.getAttribute('data-iso');
      selectedDate = iso;
      inputDate.value = iso;

      // visual selection
      Array.from(calRoot.querySelectorAll('.ama-day')).forEach(b => b.classList.remove('selected'));
      el.classList.add('selected');

      // reset hour when date changes
      selectedHour = null;
      inputHour.value = '';

      await loadAvailability(iso);

      // show time picker view (if you use the toggle)
      if (typeof updateView === 'function') {
        mode = 'time';
        updateView();
      }
    });
  });

  // paint availability badge dots (green/amber/red/gray)
  Array.from(calRoot.querySelectorAll('.ama-day')).forEach(el => {
    const iso = el.getAttribute('data-iso');
    const d = parseISOToLocalDate(iso); // local midnight, not UTC
    if (d < today || ((d - today) / 86400000) > maxFutureDays) return;

    fetchJSON(`${API_URL}?action=availability&date=${iso}`)
      .then(j => {
        const dot = el.querySelector('.ama-dot');
        if (!dot) return;
        dot.classList.remove('green', 'amber', 'red', 'gray');
        dot.classList.add(j.closed ? 'gray' : (j.badge || 'green'));
      })
      .catch(() => {});
  });
    }

    // Intercept submit only if form exists
    if (form) {
      form.addEventListener('submit', async (e) => {
        if (!inputDate.value || !inputHour.value) {
          e.preventDefault();
          alert('日付と時間を選択してください');
          return;
        }
        e.preventDefault();

        const name = `${(firstNameEl?.value||'').trim()} ${(lastNameEl?.value||'').trim()}`.trim();
        const phone = (phoneEl?.value||'').trim();
        const email = (emailEl?.value||'').trim();

        try{
          const fd = new FormData();
          fd.append('name', name);
          fd.append('phone', phone);
          fd.append('email', email);
          fd.append('date', inputDate.value);
          fd.append('hour', inputHour.value);

          const res = await fetch(`${API_URL}?action=reserve`, { method:'POST', body: fd, credentials: 'same-origin' });
          const json = await res.json();

          if (json.ok) {
            // 1) reset your internal state & form
            form?.reset();
            selectedHour = null;
            selectedDate = null;
            inputHour.value = '';
            inputDate.value = '';
            slotsBox.innerHTML = '';

            mode = 'date';
            updateView();
            renderCalendar();

            // 2) show Bootstrap success modal
            const modalEl = document.getElementById('reserveSuccessModal');
            const okBtn   = document.getElementById('reserveSuccessOk');

            if (modalEl && okBtn && typeof bootstrap !== 'undefined') {
              const successModal = new bootstrap.Modal(modalEl);

              // attach click handler ONCE
              okBtn.onclick = () => {
                successModal.hide();
                // 3) refresh AFTER user confirms
                window.location.reload();
              };

              successModal.show();
            } else {
              // fallback: normal alert if modal not found
              alert('予約が完了しました。ありがとうございます。');
              window.location.reload();
            }

            return;
          }

        }catch(err){
          alert('通信に失敗しました');
        }
      });
    }

    // Pill click (戻る) → back to date mode, clear hour selection
    if (datePill) {
      datePill.addEventListener('click', () => {
        mode = 'date';
        selectedHour = null; inputHour.value = '';
        updateView();
      });
    }

    // init: start in date mode
    updateView();
    renderCalendar();

    // (Optional) Load terms from an external file instead of inline text
    // Uncomment to use: place terms.html in the same folder.
    // document.getElementById('termsModal').addEventListener('show.bs.modal', async () => {
    //   const body = document.getElementById('termsBody');
    //   if (body.dataset.loaded) return;
    //   try {
    //     const res = await fetch('terms.html', {cache:'no-store'});
    //     body.innerHTML = await res.text();
    //     body.dataset.loaded = '1';
    //   } catch(e) { body.innerHTML = '<p>Failed to load terms.</p>'; }
    // });

    // Accept → tick the checkbox and close
    const acceptBtn = document.getElementById('acceptTermsBtn');
    const agreeCheckbox = document.getElementById('checkbox');

    if (acceptBtn && agreeCheckbox) {
      acceptBtn.addEventListener('click', () => {
        agreeCheckbox.checked = true;
        // Close the modal
        const modalEl = document.getElementById('termsModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.hide();
      });
    }
  });
})();