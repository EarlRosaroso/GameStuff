document.addEventListener("DOMContentLoaded", () => {
    // Helper: safely parse JSON from dataset
    const parseData = (el, key) => {
        try {
            return JSON.parse(el.dataset[key] || "[]");
        } catch (e) {
            console.error(`Failed to parse dataset for ${key}:`, e);
            return [];
        }
    };

    // Elements
    const lineEl = document.getElementById("topupLineChart");
    const methodEl = document.getElementById("paymentMethodChart");
    const statusEl = document.getElementById("statusPieChart");

    // Get data injected from Blade (stringified JSON)
    const chartLabels = parseData(lineEl, "labels");
    const chartData = parseData(lineEl, "values");

    const paymentMethods = parseData(methodEl, "methods");
    const paymentCounts = parseData(methodEl, "counts");

    const statusLabels = parseData(statusEl, "labels");
    const statusCounts = parseData(statusEl, "counts");

    // ---- Line Chart: Top-Up Volume Over Time ----
    new Chart(lineEl, {
        type: "line",
        data: {
            labels: chartLabels,
            datasets: [{
                label: "Total Amount (₱)",
                data: chartData,
                borderColor: "#007bff",
                backgroundColor: "rgba(0,123,255,0.1)",
                fill: true,
                tension: 0.3,
                borderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => `₱${ctx.formattedValue}`
                    }
                }
            },
            scales: {
                x: { ticks: { autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, ticks: { callback: val => `₱${val}` } }
            }
        }
    });

    // ---- Bar Chart: Payment Methods ----
    new Chart(methodEl, {
        type: "bar",
        data: {
            labels: paymentMethods,
            datasets: [{
                label: "Transactions",
                data: paymentCounts,
                backgroundColor: "rgba(40,167,69,0.6)",
                borderColor: "#28a745",
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.formattedValue} transactions`
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    // ---- Pie Chart: Status Distribution ----
    new Chart(statusEl, {
        type: "pie",
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusCounts,
                backgroundColor: [
                    "rgba(40,167,69,0.7)",   // completed
                    "rgba(255,193,7,0.7)",   // pending
                    "rgba(220,53,69,0.7)"    // failed
                ],
                borderColor: "#fff",
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: "bottom",
                    labels: { boxWidth: 12, padding: 10 }
                },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.label}: ${ctx.formattedValue}`
                    }
                }
            }
        }
    });
});
