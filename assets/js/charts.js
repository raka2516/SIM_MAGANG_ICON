// =============================================
// SIM-MAGANG ICON+ — Chart.js Utilities
// =============================================

/**
 * Bar chart: Aktivitas per Minggu (User Dashboard)
 */
function createActivityBarChart(canvasId, labels, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Aktivitas Selesai',
        data: data,
        backgroundColor: 'rgba(12, 45, 87, 0.8)',
        borderColor: '#0C2D57',
        borderWidth: 1,
        borderRadius: 6,
        borderSkipped: false,
        barPercentage: 0.6,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0C2D57',
          titleFont: { family: 'Inter', size: 12 },
          bodyFont: { family: 'Inter', size: 12 },
          padding: 10,
          cornerRadius: 8,
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { family: 'Inter', size: 11 }, color: '#94A3B8' }
        },
        y: {
          beginAtZero: true,
          grid: { color: '#F1F5F9' },
          ticks: {
            font: { family: 'Inter', size: 11 }, color: '#94A3B8',
            stepSize: 1,
          }
        }
      }
    }
  });
}

/**
 * Bar chart: Status Distribusi
 */
function createStatusBarChart(canvasId, done, notYet, other) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const total = (done || 0) + (notYet || 0) + (other || 0);
  if (total === 0) return;

  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: ['Selesai', 'Belum Selesai', 'Lainnya'],
      datasets: [{
        label: 'Jumlah Aktivitas',
        data: [done, notYet, other],
        backgroundColor: ['#10B981', '#F59E0B', '#94A3B8'],
        borderRadius: 6,
        barPercentage: 0.6,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0C2D57',
          titleFont: { family: 'Inter', size: 12 },
          bodyFont: { family: 'Inter', size: 12 },
          padding: 10, cornerRadius: 8,
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { family: 'Inter', size: 12, weight: 500 }, color: '#334155' }
        },
        y: {
          beginAtZero: true,
          grid: { color: '#F1F5F9' },
          ticks: { font: { family: 'Inter', size: 11 }, color: '#94A3B8', stepSize: 1 }
        }
      }
    }
  });
}

/**
 * Horizontal bar: Aktivitas per User (Admin Dashboard)
 */
function createUserActivityChart(canvasId, names, counts) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  // Generate gradient-like colors
  const colors = names.map((_, i) => {
    const hue = 210 + (i * 15) % 60;
    return `hsla(${hue}, 65%, 45%, 0.85)`;
  });

  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: names,
      datasets: [{
        label: 'Aktivitas Selesai',
        data: counts,
        backgroundColor: colors,
        borderRadius: 6,
        borderSkipped: false,
        barPercentage: 0.7,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0C2D57',
          titleFont: { family: 'Inter', size: 12 },
          bodyFont: { family: 'Inter', size: 12 },
          padding: 10, cornerRadius: 8,
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { color: '#F1F5F9' },
          ticks: { font: { family: 'Inter', size: 11 }, color: '#94A3B8', stepSize: 1 }
        },
        y: {
          grid: { display: false },
          ticks: { font: { family: 'Inter', size: 12, weight: 600 }, color: '#334155' }
        }
      }
    }
  });
}
