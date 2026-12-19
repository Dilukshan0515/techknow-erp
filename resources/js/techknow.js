document.addEventListener('DOMContentLoaded', () => {
    const clock = document.getElementById('tk-clock');
    const dateEl = document.getElementById('tk-date');
    const greet = document.getElementById('tk-greet');

    function tick() {
        const now = new Date();
        if (clock) {
            let h = now.getHours();
            const ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            const m = String(now.getMinutes()).padStart(2, '0');
            clock.innerHTML = `${String(h).padStart(2, '0')}:${m}<small>${ampm}</small>`;
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('en-US', {
                weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
            });
        }
        if (greet) {
            const hr = now.getHours();
            greet.textContent = hr < 12 ? 'Good Morning,' : hr < 18 ? 'Good Afternoon,' : 'Good Evening,';
        }
    }
    tick();
    setInterval(tick, 1000);

    const calEl = document.getElementById('tk-cal');
    if (calEl) {
        const today = new Date();
        let view = new Date(today.getFullYear(), today.getMonth(), 1);
        const title = document.getElementById('tk-cal-title');

        const render = () => {
            const y = view.getFullYear();
            const m = view.getMonth();
            const first = new Date(y, m, 1).getDay();
            const days = new Date(y, m + 1, 0).getDate();
            const prevDays = new Date(y, m, 0).getDate();
            title.textContent = view.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
            let html = ['S', 'M', 'T', 'W', 'T', 'F', 'S'].map((d) => `<span class="tk-cal-head">${d}</span>`).join('');
            for (let i = first; i > 0; i--) {
                html += `<span class="tk-cal-day muted">${prevDays - i + 1}</span>`;
            }
            for (let d = 1; d <= days; d++) {
                const isToday = d === today.getDate() && m === today.getMonth() && y === today.getFullYear();
                html += `<span class="tk-cal-day${isToday ? ' today' : ''}">${d}</span>`;
            }
            calEl.innerHTML = html;
        };
        document.getElementById('tk-cal-prev').addEventListener('click', () => { view.setMonth(view.getMonth() - 1); render(); });
        document.getElementById('tk-cal-next').addEventListener('click', () => { view.setMonth(view.getMonth() + 1); render(); });
        render();
    }

    document.querySelectorAll('[data-tk-tabs]').forEach((group) => {
        const target = document.querySelector(group.dataset.tkTabs);
        group.querySelectorAll('[data-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                group.querySelectorAll('[data-filter]').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                const f = btn.dataset.filter;
                target.querySelectorAll('[data-group]').forEach((row) => {
                    row.classList.toggle('d-none', !(f === 'all' || row.dataset.group === f));
                });
            });
        });
    });
});
