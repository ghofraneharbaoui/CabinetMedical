import Chart from 'chart.js/auto';

const canvas = document.getElementById('specialtyChart');
if (canvas) {
    const data = JSON.parse(canvas.dataset.stats);
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.map((d) => d.name),
            datasets: [{ label: 'Rendez-vous par spécialité', data: data.map((d) => Number(d.total)), backgroundColor: '#0d6efd' }],
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });
}