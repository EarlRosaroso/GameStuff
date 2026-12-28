<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - Cashout Requests</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            max-width: 1400px;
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

        /* Header Section */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-message {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: var(--accent);
            color: white;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-weight: 500;
        }

        .back-btn:hover {
            background: var(--card-bg-light);
            transform: translateY(-2px);
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        /* Stats Panel */
        .stats-panel {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            min-width: 160px;
            flex: 1;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Success Message */
        .success-message {
            background: var(--success);
            color: white;
            padding: 15px 20px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .success-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
        }

        /* Table Container */
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-count {
            background: var(--accent);
            color: white;
            padding: 8px 16px;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Table Styles */
        .cashout-table-container {
            overflow-x: auto;
            border-radius: var(--radius-sm);
        }

        .cashout-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            overflow: hidden;
            min-width: 1000px;
        }

        .cashout-table th {
            background: var(--accent);
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--accent-dark);
            font-size: 0.9rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .cashout-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 0.85rem;
        }

        .cashout-table tr {
            transition: var(--transition);
        }

        .cashout-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .cashout-table tr:last-child td {
            border-bottom: none;
        }

        /* Highlight pending requests */
        .pending-request {
            background: rgba(255, 193, 7, 0.1);
        }

        .pending-request:hover {
            background: rgba(255, 193, 7, 0.15);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.8rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .approve-btn {
            background: var(--success);
            color: white;
        }

        .approve-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .reject-btn {
            background: var(--danger);
            color: white;
        }

        .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.3);
        }

        /* Status Badges */
        .status {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .status-pending {
            background: var(--warning);
            color: #212529;
        }

        .status-completed {
            background: var(--success);
            color: white;
        }

        .status-rejected {
            background: var(--danger);
            color: white;
        }

        /* Empty State */
        .empty-text {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Mobile Card View for Table */
        .mobile-cards {
            display: none;
            flex-direction: column;
            gap: 16px;
            padding: 20px;
        }

        .mobile-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .mobile-card.pending {
            background: rgba(255, 193, 7, 0.1);
        }

        .mobile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: var(--transition);
        }

        .mobile-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .mobile-card:hover::before {
            opacity: 1;
        }

        .mobile-card-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .mobile-card-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .mobile-card-label {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .mobile-card-value {
            color: var(--text-light);
            font-size: 14px;
            font-weight: 500;
            text-align: right;
        }

        .mobile-card-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }

        /* Form Styles */
        .action-form {
            display: inline;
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
            .cashout-table {
                font-size: 0.8rem;
            }
            
            .cashout-table th,
            .cashout-table td {
                padding: 10px 8px;
            }
            
            .stats-panel {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .welcome-message {
                font-size: 1.5rem;
            }
            
            .table-container {
                padding: 15px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 640px) {
            /* Hide table on mobile, show cards instead */
            .cashout-table {
                display: none;
            }
            
            .mobile-cards {
                display: flex;
            }
            
            .table-container {
                overflow: visible;
                max-height: none;
            }
            
            .section-title {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }
            
            .header {
                padding: 20px;
            }
            
            .welcome-message {
                font-size: 1.3rem;
            }
            
            .stat-card {
                min-width: 100%;
            }
            
            .mobile-card {
                padding: 16px;
            }
            
            .mobile-card-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            
            .mobile-card-value {
                text-align: left;
            }
            
            .mobile-card-actions {
                flex-direction: column;
            }
        }

        /* Scrollbar Styling */
        .cashout-table-container::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .cashout-table-container::-webkit-scrollbar-track {
            background: var(--card-bg);
            border-radius: 3px;
        }

        .cashout-table-container::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 3px;
        }

        .cashout-table-container::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <!-- Animated background elements -->
    <div class="bg-elements">
        <div class="bg-element"></div>
        <div class="bg-element"></div>
        <div class="bg-element"></div>
    </div>

    <!-- Main container -->
    <div class="container">
        <!-- Header Section -->
        <div class="header">
            <div class="welcome-section">
                <h1 class="welcome-message">
                    <i class="fas fa-money-bill-wave"></i> Cashout Requests
                </h1>
                <div class="admin-badge">
                    <i class="fas fa-shield-alt"></i>
                    Administrator
                </div>
            </div>

            <a href="{{ route('admin.dashboard') }}" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Success Message -->
        @if(session('success'))
            <div class="success-message">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        <!-- Stats Overview -->
        <div class="stats-panel">
            <div class="stat-card">
                <div class="stat-value">{{ $requests->count() }}</div>
                <div class="stat-label">Total Requests</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $requests->where('status', 'pending')->count() }}</div>
                <div class="stat-label">Pending Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $requests->where('status', 'completed')->count() }}</div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $requests->where('status', 'rejected')->count() }}</div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>

        <!-- Cashout Requests Table -->
        <div class="table-container">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-list"></i> All Cashout Requests
                </h2>
                <span class="section-count">{{ $requests->count() }} records</span>
            </div>
            
            @if($requests->isEmpty())
                <p class="empty-text">No cashout requests found.</p>
            @else
                <div class="cashout-table-container">
                    <table class="cashout-table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>User ID</th>
                                <th>Username</th>
                                <th>GCash Number</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Requested At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $req)
                                <tr class="{{ $req->status == 'pending' ? 'pending-request' : '' }} cashout-row">
                                    <td><strong>#{{ $req->id }}</strong></td>
                                    <td>{{ $req->user_id }}</td>
                                    <td>
                                        @if($req->user)
                                            <strong>{{ $req->user->username }}</strong>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>{{ $req->gcash_number }}</td>
                                    <td><strong>₱{{ number_format($req->amount, 2) }}</strong></td>
                                    <td>
                                        @if($req->status == 'pending')
                                            <span class="status status-pending">
                                                <i class="fas fa-clock"></i> Pending
                                            </span>
                                        @elseif($req->status == 'completed')
                                            <span class="status status-completed">
                                                <i class="fas fa-check"></i> Completed
                                            </span>
                                        @else
                                            <span class="status status-rejected">
                                                <i class="fas fa-times"></i> Rejected
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $req->created_at->format('M j, Y g:i A') }}</td>
                                    <td>
                                        @if($req->status == 'pending')
                                            <div class="action-buttons">
                                                <form action="{{ route('admin.cashout.update', $req->id) }}" method="POST" class="action-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" class="action-btn approve-btn" onclick="return confirmAction('approve', this)">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.cashout.update', $req->id) }}" method="POST" class="action-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="action-btn reject-btn" onclick="return confirmAction('reject', this)">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span style="color: var(--text-muted); font-style: italic;">No actions available</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    
                    <!-- Mobile Card View -->
                    <div class="mobile-cards">
                        @foreach($requests as $req)
                            <div class="mobile-card {{ $req->status == 'pending' ? 'pending' : '' }}">
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Request ID</span>
                                    <span class="mobile-card-value"><strong>#{{ $req->id }}</strong></span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">User ID</span>
                                    <span class="mobile-card-value">{{ $req->user_id }}</span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Username</span>
                                    <span class="mobile-card-value">
                                        @if($req->user)
                                            <strong>{{ $req->user->username }}</strong>
                                        @else
                                            N/A
                                        @endif
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">GCash Number</span>
                                    <span class="mobile-card-value">{{ $req->gcash_number }}</span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Amount</span>
                                    <span class="mobile-card-value"><strong>₱{{ number_format($req->amount, 2) }}</strong></span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Status</span>
                                    <span class="mobile-card-value">
                                        @if($req->status == 'pending')
                                            <span class="status status-pending">
                                                <i class="fas fa-clock"></i> Pending
                                            </span>
                                        @elseif($req->status == 'completed')
                                            <span class="status status-completed">
                                                <i class="fas fa-check"></i> Completed
                                            </span>
                                        @else
                                            <span class="status status-rejected">
                                                <i class="fas fa-times"></i> Rejected
                                            </span>
                                        @endif
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Requested At</span>
                                    <span class="mobile-card-value">{{ $req->created_at->format('M j, Y g:i A') }}</span>
                                </div>
                                @if($req->status == 'pending')
                                    <div class="mobile-card-actions">
                                        <form action="{{ route('admin.cashout.update', $req->id) }}" method="POST" class="action-form">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="action-btn approve-btn" onclick="return confirmAction('approve', this)">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.cashout.update', $req->id) }}" method="POST" class="action-form">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="action-btn reject-btn" onclick="return confirmAction('reject', this)">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-value" style="color: var(--text-muted); font-style: italic;">No actions available</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

<script>
function confirmAction(action, button) {
    const row = button.closest('tr') || button.closest('.mobile-card');
    let amount, username;
    
    if (row.classList.contains('mobile-card')) {
        amount = row.querySelector('.mobile-card-row:nth-child(5) .mobile-card-value').textContent;
        username = row.querySelector('.mobile-card-row:nth-child(3) .mobile-card-value strong').textContent;
    } else {
        amount = row.querySelector('td:nth-child(5)').textContent;
        username = row.querySelector('td:nth-child(3) strong').textContent;
    }
    
    const actionText = action === 'approve' ? 'approve' : 'reject';
    
    return confirm(`Are you sure you want to ${actionText} the cashout request of ${amount} for user ${username}?`);
}

document.addEventListener('DOMContentLoaded', function () {
    // Auto-hide success message after 5 seconds
    const successMessage = document.querySelector('.success-message');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.opacity = '0';
            successMessage.style.transition = 'opacity 0.5s ease';
            setTimeout(() => successMessage.remove(), 500);
        }, 5000);
    }

    // Add hover effects to table rows
    document.querySelectorAll('.cashout-row').forEach(row => {
        row.addEventListener('mouseenter', () => {
            row.style.transform = 'translateX(5px)';
            row.style.transition = 'transform 120ms ease';
        });
        row.addEventListener('mouseleave', () => {
            row.style.transform = 'translateX(0)';
        });
    });

    // Add click animation for mobile cards
    const mobileCards = document.querySelectorAll('.mobile-card');
    mobileCards.forEach(card => {
        card.addEventListener('click', function() {
            this.style.transform = 'translateY(-3px)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });
});
</script>

</body>
</html>