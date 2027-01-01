const el = id => document.getElementById(id);
const {questions, answers, flags} = exam;
let index = exam.index;
let deadline = Date.now() + exam.remaining * 1000;
const pending = new Map();
let saving = false;

function update() {
    const count = Object.values(answers).filter(v => v != null).length;
    el('progress').value = count;
    el('answered').textContent = count + '/110 dijawab';
    el('summary').textContent = (110-count) + ' soal kosong dan ' +
        Object.values(flags).filter(Boolean).length + ' soal ditandai ragu-ragu.';
    el('flag').checked = !!flags[index];
    el('reset').disabled = answers[index] == null;
    document.querySelectorAll('#numbers button').forEach((button, i) => {
        button.className = flags[i] ? 'marked' : answers[i] != null ? 'answered' : '';
        button.setAttribute('aria-current', i === index ? 'step' : 'false');
    });
}

function show(i) {
    index = i;
    const question = questions[i];
    el('topic').textContent = question.section;
    el('counter').textContent = 'Soal ' + (i+1) + ' dari 110';
    el('prompt').textContent = question.prompt;
    el('prompt').classList.toggle('long-prompt', question.prompt.length > 195);
    el('choices').replaceChildren();
    question.choices.forEach((text, n) => {
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'choice';
        input.checked = answers[i] === n;
        input.onchange = () => { answers[i] = n; change(); };
        label.append(input, ' ' + 'ABCDE'[n] + '. ' + text);
        el('choices').append(label);
    });
    el('prev').disabled = !i;
    el('next').textContent = i === 109 ? 'Selesai' : 'Berikutnya →';
    update();
    window.scrollTo(0, 0);
}

function change() {
    pending.set(index, {id: exam.id, index, choice: answers[index] ?? null, flag: !!flags[index]});
    update();
    sync();
}

// Serialize writes and keep the newest edit per question for a retry.
async function sync() {
    if (saving) return;
    saving = true;
    el('done').disabled = el('next').disabled = el('prev').disabled = true;
    el('retry').hidden = true;
    el('status').textContent = 'Menyimpan…';
    try {
        while (pending.size) {
            const [key, data] = pending.entries().next().value;
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: {'Content-Type':'application/json', 'Accept':'application/json',
                    'X-CSRF-TOKEN': el('submitExam').elements._token.value},
                body: JSON.stringify(data), signal: AbortSignal.timeout(12000)
            });
            if (response.status === 409) { location.replace(resultUrl); return; }
            if (!response.ok) throw Error();
            const {remaining} = await response.json();
            deadline = Date.now() + remaining * 1000;
            if (pending.get(key) === data) pending.delete(key);
        }
        el('status').textContent = '✓ Tersimpan';
    } catch {
        el('status').textContent = 'Belum tersimpan. Periksa koneksi atau sesi.';
        el('retry').hidden = false;
    } finally {
        saving = false;
        el('done').disabled = !!pending.size;
        el('next').disabled = index === 109 && !!pending.size;
        el('prev').disabled = !index;
    }
}

questions.forEach((q, i) => {
    const btn = document.createElement('button');
    btn.textContent = i+1;
    btn.title = q.section + ' ' + (i+1);
    btn.onclick = () => show(i);
    el('numbers').append(btn);
});
el('flag').onchange = event => { flags[index] = event.target.checked; change(); };
el('reset').onclick = () => { answers[index] = null; show(index); change(); };
el('retry').onclick = sync;
el('prev').onclick = () => show(index-1);
el('next').onclick = () => index === 109 ? el('done').click() : show(index+1);
el('done').onclick = () => el('confirm').showModal();
el('cancel').onclick = () => el('confirm').close();
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
function tick() {
    const seconds = Math.max(0, Math.ceil((deadline-Date.now())/1000));
    el('clock').textContent = 'Sisa waktu  ' + Math.floor(seconds/60) + ':' + String(seconds%60).padStart(2,'0');
    if (!seconds) location.replace(resultUrl);
}
show(index);
tick();
setInterval(tick, 500);
