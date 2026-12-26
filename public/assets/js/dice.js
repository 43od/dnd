document.getElementById('dice-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;
    const data = new FormData(form);

    const res = await fetch('/dice/roll', { method: 'POST', body: data });
    const json = await res.json();
    const box = document.getElementById('dice-result');

    if (!json.ok) {
        box.innerHTML = `<p class="error">Ошибка: ${json.error}</p>`;
        return;
    }

    const r = json.result;
    box.innerHTML = `
        <p class="dice-total">${r.total}</p>
        <p>Формула: ${r.formula}</p>
        <p>Кубы: [${r.rolls.join(', ')}] + ${r.modifier}</p>
    `;

    // Добавим строку в историю без перезагрузки
    const tbody = document.getElementById('dice-history-body');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>только что</td>
        <td>${data.get('count')}d${data.get('sides')} ${Number(data.get('modifier')) >= 0 ? '+' : ''}${data.get('modifier')}</td>
        <td>[${r.rolls.join(',')}]</td>
        <td><strong>${r.total}</strong></td>
        <td>${data.get('reason') || '—'}</td>
    `;
    tbody.prepend(tr);
});
