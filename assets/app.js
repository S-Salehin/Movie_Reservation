(function(){
  const $ = (s, r=document)=>r.querySelector(s);
  const $$ = (s, r=document)=>Array.from(r.querySelectorAll(s));

  const modeRadios = $$('input[name="mode"]');
  const manualBox = $('#manualBox');
  const groupBox = $('#groupBox');
  const seatInputs = $('#seatsInput');
  const groupInput = $('#groupInput');
  const seatMap = $('.seat-grid');

  function setModeUI(){
    const mode = $('input[name="mode"]:checked').value;
    manualBox.classList.toggle('hidden', mode!=='manual');
    groupBox.classList.toggle('hidden', mode!=='group');
  }
  modeRadios.forEach(r=>r.addEventListener('change', setModeUI));
  setModeUI();

  // Build seat picks for manual mode
  if (seatMap) {
    seatMap.addEventListener('click', (e)=>{
      const seat = e.target.closest('.seat');
      if (!seat || seat.classList.contains('taken')) return;
      const mode = $('input[name="mode"]:checked').value;
      if (mode !== 'manual') return;

      seat.classList.toggle('picked');
      let picked = $$('.seat.picked').map(x=>x.dataset.label);
      if (picked.length > 2) {
        // rollback last
        seat.classList.remove('picked');
        picked = $$('.seat.picked').map(x=>x.dataset.label);
        alert('Manual mode: You can select up to 2 seats.');
      }
      seatInputs.value = picked.join(',');
    });
  }

  // Basic client validation
  const form = $('#bookingForm');
  if (form) {
    form.addEventListener('submit', (e)=>{
      const studentId = $('#student_id').value.trim();
      if (!studentId) {
        e.preventDefault(); alert('Enter your Student ID'); return;
      }
      const movie = $('#movie_id').value;
      if (!movie) { e.preventDefault(); alert('Choose a movie'); return; }

      const mode = $('input[name="mode"]:checked').value;
      if (mode === 'manual') {
        const seats = seatInputs.value.split(',').filter(Boolean);
        if (seats.length === 0 || seats.length > 2) {
          e.preventDefault(); alert('Pick 1-2 seats in manual mode.'); return;
        }
      } else {
        const n = parseInt(groupInput.value || '0', 10);
        if (isNaN(n) || n < 1 || n > 4) {
          e.preventDefault(); alert('Enter group size between 1 and 4.'); return;
        }
      }
    });
  }
})();
