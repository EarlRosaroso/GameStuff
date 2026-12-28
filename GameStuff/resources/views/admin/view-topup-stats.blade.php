<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStuff - Top-Up Statistics (Admin)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --danger: #d9534f;
            --warning: #ffc107;
            --success: #28a745;
            
            /* Dark Theme Colors */
            --dark-bg: #19171b;
            --card-bg: #2a2730;
            --card-bg-light: #332e3c;
            --border: #3d3845;
            
            /* Text Colors */
            --text: #ffffff;
            --text-light: #e8e8eb;
            --text-muted: #a8a8b3;
            
            /* Design System */
            --radius: 12px;
            --radius-sm: 8px;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.6);
            --transition: all 0.2s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--dark-bg);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        .bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: float 15s infinite linear;
        }

        .bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Container */
        .container {
            max-width: 1300px;
            margin: 0 auto;
            animation: fadeIn 0.4s ease;
            position: relative;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header Layout */
        .main-header {
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            position: relative;
        }

        .header-left,
        .header-right {
            flex: 1;
            display: flex;
            min-width: 200px;
        }

        .header-left {
            justify-content: flex-start;
        }

        .header-right {
            justify-content: flex-end;
        }

        .header-titles {
            flex: 2;
            text-align: center;
            min-width: 300px;
            padding: 0 20px;
        }

        .header-titles h1 {
            font-family: 'Torus', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
        }

        .header-subtitle {
            width: 100%;
            text-align: center;
            margin-top: 15px;
            order: 3;
        }

        .nav-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .nav-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 5px 0;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Stats Summary */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            display: flex;
            align-items: flex-start;
            gap: 18px;
            transition: var(--transition);
            overflow: hidden;
            position: relative;
        }

        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-icon.transactions {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
            border: 1px solid rgba(196, 43, 72, 0.3);
        }

        .stat-icon.amount {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .stat-icon.average {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .stat-icon.methods {
            background: rgba(92, 68, 169, 0.1);
            color: var(--accent);
            border: 1px solid rgba(92, 68, 169, 0.3);
        }

        .stat-info {
            flex: 1;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text);
            line-height: 1;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--text-light);
            font-weight: 500;
            margin-bottom: 6px;
        }

        .stat-description {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            height: fit-content;
            min-height: 400px;
            position: relative;
            overflow: hidden;
        }

        .chart-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: var(--transition);
        }

        .chart-card:hover::before {
            opacity: 1;
        }

        .chart-card.full-width {
            grid-column: 1 / -1;
            min-height: 450px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h3 {
            color: var(--text);
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-legend {
            display: flex;
            gap: 15px;
        }

        .legend-item {
            font-size: 12px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-item.completed i {
            color: var(--success);
        }

        .legend-item.pending i {
            color: var(--warning);
        }

        .legend-item.failed i {
            color: var(--danger);
        }

        .chart-container {
            position: relative;
            height: 300px;
            min-height: 300px;
        }

        /* Chart Empty State */
        .chart-empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            min-height: 300px;
            text-align: center;
            color: var(--text-muted);
            padding: 40px 20px;
        }

        .chart-empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
            color: var(--text-muted);
        }

        .chart-empty-state p {
            font-size: 14px;
            margin: 0;
            color: var(--text-muted);
        }

        /* Custom font for Torus */
        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1741113468.bin') format('woff2');
            font-weight: 400;
            font-display: swap;
        }

        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1136468793.bin') format('woff2');
            font-weight: 600;
            font-display: swap;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .charts-grid {
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .header-left,
            .header-right {
                justify-content: center;
                width: 100%;
                min-width: auto;
            }

            .header-titles {
                order: 1;
                min-width: auto;
                padding: 0;
            }

            .header-left {
                order: 2;
            }

            .header-right {
                order: 3;
            }

            .header-subtitle {
                order: 4;
            }

            body {
                padding: 16px;
            }

            .header-titles h1 {
                font-size: 2rem;
            }

            .stats-summary,
            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-card.full-width {
                grid-column: 1;
            }

            .chart-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .chart-legend {
                justify-content: flex-start;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .header-titles h1 {
                font-size: 1.6rem;
            }

            .stat-card,
            .chart-card {
                gap: 12px;
                padding: 16px;
            }

            .stat-value {
                font-size: 24px;
            }

            .stat-label {
                font-size: 12px;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-card {
                min-height: 350px;
            }
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-elements">
        <div class="bg-element"></div>
        <div class="bg-element"></div>
        <div class="bg-element"></div>
    </div>

    <div class="container">
      <!-- Header Section -->
        <header class="main-header">
            <!-- Left side: Top-Up History button -->
            <div class="header-left">
                <a href="{{ route('admin.view.topup.reports') }}" class="nav-btn">
                    <i class="fas fa-history"></i> Top-Up History
                </a>
            </div>

            <!-- Centered Title -->
            <div class="header-titles">
                <h1>Top-Up Statistics</h1>
            </div>

            <!-- Right side: Back to Dashboard button -->
            <div class="header-right">
                <a href="{{ route('admin.dashboard') }}" class="nav-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Analytics Dashboard</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="stat-card">
                    <div class="stat-icon transactions">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">{{ number_format($totalTopUps) }}</div>
                        <div class="stat-label">Total Transactions</div>
                        <div class="stat-description">All-time top-up count</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon amount">
                        <i class="fas fa-peso-sign"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">₱{{ number_format($totalAmount, 2) }}</div>
                        <div class="stat-label">Total Amount</div>
                        <div class="stat-description">Total revenue generated</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon average">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">₱{{ number_format($avgAmount, 2) }}</div>
                        <div class="stat-label">Average Top-Up</div>
                        <div class="stat-description">Per transaction average</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon methods">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">{{ $paymentMethods->count() }}</div>
                        <div class="stat-label">Payment Methods</div>
                        <div class="stat-description">Different methods used</div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Line Chart: Top-Up Amounts Over Time -->
                <div class="chart-card full-width">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Top-Up Volume (Last 30 Days)</h3>
                        <div class="chart-legend">
                            <span class="legend-item completed"><i class="fas fa-square"></i> Amount</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="topupLineChart"
                            data-labels='@json($chartLabels)'
                            data-values='@json($chartData)'></canvas>
                    </div>
                </div>

                <!-- Payment Method & Status Distribution -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-coins"></i> Top-Ups by Payment Method</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="paymentMethodChart"
                            data-methods='@json($paymentMethods->keys()->values())'
                            data-counts='@json($paymentMethods->values()->values())'></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-circle-notch"></i> Top-Up Status Distribution</h3>
                        <div class="chart-legend">
                            <span class="legend-item completed"><i class="fas fa-square"></i> Completed</span>
                            <span class="legend-item pending"><i class="fas fa-square"></i> Pending</span>
                            <span class="legend-item failed"><i class="fas fa-square"></i> Failed</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="statusPieChart"
                            data-labels='@json($statusCounts->keys()->values())'
                            data-counts='@json($statusCounts->values()->values())'></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Helper function to show empty state
            function showChartEmptyState(chartId, icon, message) {
                const chartContainer = document.getElementById(chartId).parentElement;
                chartContainer.innerHTML = `
                    <div class="chart-empty-state">
                        <i class="${icon}"></i>
                        <p>${message}</p>
                    </div>
                `;
            }

            // Initialize Line Chart
            const lineChartEl = document.getElementById('topupLineChart');
            if (lineChartEl) {
                const labels = JSON.parse(lineChartEl.dataset.labels);
                const values = JSON.parse(lineChartEl.dataset.values);
                
                // Check if there's any data
                const hasData = values && values.length > 0 && values.some(v => v > 0);
                
                if (!hasData) {
                    showChartEmptyState('topupLineChart', 'fas fa-chart-line', 'No top-up data available for the selected period');
                } else {
                    new Chart(lineChartEl, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Top-Up Amount',
                                data: values,
                                borderColor: 'rgba(196, 43, 72, 1)',
                                backgroundColor: 'rgba(196, 43, 72, 0.1)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.4,
                                pointBackgroundColor: 'rgba(196, 43, 72, 1)',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 5,
                                pointHoverRadius: 7
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#ffffff',
                                    borderColor: 'rgba(196, 43, 72, 1)',
                                    borderWidth: 1,
                                    callbacks: {
                                        label: function(context) {
                                            return '₱' + context.parsed.y.toLocaleString();
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        color: 'rgba(255, 255, 255, 0.1)'
                                    },
                                    ticks: {
                                        color: '#cccccc'
                                    }
                                },
                                y: {
                                    grid: {
                                        color: 'rgba(255, 255, 255, 0.1)'
                                    },
                                    ticks: {
                                        color: '#cccccc',
                                        callback: function(value) {
                                            return '₱' + value.toLocaleString();
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            }

            // Initialize Payment Method Chart
            const paymentChartEl = document.getElementById('paymentMethodChart');
            if (paymentChartEl) {
                const methods = JSON.parse(paymentChartEl.dataset.methods);
                const counts = JSON.parse(paymentChartEl.dataset.counts);
                
                // Check if there's any data
                const hasData = counts && counts.length > 0 && counts.some(v => v > 0);
                
                if (!hasData) {
                    showChartEmptyState('paymentMethodChart', 'fas fa-coins', 'No payment method data available');
                } else {
                    const colors = [
                        'rgba(196, 43, 72, 0.8)',
                        'rgba(92, 68, 169, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(33, 37, 41, 0.8)'
                    ];
                    
                    new Chart(paymentChartEl, {
                        type: 'bar',
                        data: {
                            labels: methods,
                            datasets: [{
                                label: 'Transactions',
                                data: counts,
                                backgroundColor: colors,
                                borderColor: colors.map(color => color.replace('0.8', '1')),
                                borderWidth: 2,
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#ffffff'
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        color: 'rgba(255, 255, 255, 0.1)'
                                    },
                                    ticks: {
                                        color: '#cccccc'
                                    }
                                },
                                y: {
                                    grid: {
                                        color: 'rgba(255, 255, 255, 0.1)'
                                    },
                                    ticks: {
                                        color: '#cccccc',
                                        beginAtZero: true
                                    }
                                }
                            }
                        }
                    });
                }
            }

            // Initialize Status Pie Chart
            const statusChartEl = document.getElementById('statusPieChart');
            if (statusChartEl) {
                const labels = JSON.parse(statusChartEl.dataset.labels);
                const counts = JSON.parse(statusChartEl.dataset.counts);
                
                // Check if there's any data
                const hasData = counts && counts.length > 0 && counts.some(v => v > 0);
                
                if (!hasData) {
                    showChartEmptyState('statusPieChart', 'fas fa-circle-notch', 'No status data available');
                } else {
                    const statusColors = {
                        'completed': 'rgba(40, 167, 69, 0.8)',
                        'pending': 'rgba(255, 193, 7, 0.8)',
                        'failed': 'rgba(217, 83, 79, 0.8)'
                    };
                    
                    const backgroundColors = labels.map(label => statusColors[label.toLowerCase()] || 'rgba(108, 117, 125, 0.8)');
                    
                    new Chart(statusChartEl, {
                        type: 'doughnut',
                        data: {
                            labels: labels,
                            datasets: [{
                                data: counts,
                                backgroundColor: backgroundColors,
                                borderColor: backgroundColors.map(color => color.replace('0.8', '1')),
                                borderWidth: 2,
                                hoverOffset: 15
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        color: '#cccccc',
                                        padding: 20,
                                        usePointStyle: true,
                                        pointStyle: 'circle'
                                    }
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#ffffff'
                                }
                            },
                            cutout: '60%'
                        }
                    });
                }
            }

            // Add hover animations to cards
            const cards = document.querySelectorAll('.stat-card, .chart-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-6px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>