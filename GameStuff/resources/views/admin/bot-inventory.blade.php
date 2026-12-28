<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Bot Inventory - GameStuff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

        /* Header Section */
        .header-logo {
            flex: 0 0 auto;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-icon {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .logo-text {
            font-family: 'Torus', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .main-header {
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-titles {
            flex: 1;
            text-align: center;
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
        }

        .nav-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .header-subtitle {
            text-align: center;
            margin-top: 15px;
            margin-bottom: 20px;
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

        /* Bot Inventory Container */
        .bot-inventory-container {
            background: rgba(42, 39, 48, 0.3);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .bot-inventory-container::before {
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

        .bot-inventory-container:hover::before {
            opacity: 1;
        }

        /* Toggle Buttons */
        .toggle-btns {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .toggle-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .toggle-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .toggle-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .toggle-btn i {
            font-size: 1.1rem;
        }

        /* Total Items - Centered */
        .total-items-container {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .total-items-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: rgba(92, 68, 169, 0.1);
            border: 1px solid rgba(92, 68, 169, 0.3);
            border-radius: var(--radius);
            color: var(--accent);
            font-weight: 600;
        }

        .total-count {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .total-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Errors */
        .errors {
            background: rgba(217, 83, 79, 0.1);
            border: 1px solid rgba(217, 83, 79, 0.3);
            border-radius: var(--radius-sm);
            padding: 15px 20px;
            margin-bottom: 20px;
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Inventory Sections */
        .inventory-section {
            margin-top: 30px;
        }

        .game-section {
            margin-bottom: 40px;
        }

        .game-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }

        .game-header h2 {
            color: var(--text-light);
            font-size: 1.5rem;
            font-weight: 600;
        }

        .game-count {
            background: rgba(92, 68, 169, 0.2);
            color: var(--accent);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .cs2-icon {
            color: #ff6b35;
        }

        .dota2-icon {
            color: #e74c3c;
        }

        /* Inventory Grid */
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }

        /* Item Card */
        .item-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 280px;
        }

        .item-card::before {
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

        .item-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .item-card:hover::before {
            opacity: 1;
        }

        .item-image-container {
            width: 100%;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            padding: 10px;
            flex-shrink: 0;
        }

        .item-card img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .item-name {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
            font-size: 1rem;
            line-height: 1.3;
            flex-shrink: 0;
            min-height: 2.6em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .item-game {
            display: inline-block;
            padding: 4px 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }

        .item-ids {
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--radius-sm);
            padding: 10px;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: auto;
        }

        .item-ids div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .item-ids div:last-child {
            margin-bottom: 0;
        }

        .id-label {
            font-weight: 600;
            color: var(--text-light);
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 40px;
        }

        .empty-icon {
            font-size: 5rem;
            margin-bottom: 24px;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .empty-state h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.6;
        }

        /* Utility Classes */
        .hidden {
            display: none !important;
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
            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .header-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .header-logo {
                order: 1;
            }

            .header-titles h1 {
                font-size: 2rem;
            }

            .bot-inventory-container {
                padding: 20px;
            }
            
            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 20px;
            }
            
            .toggle-btns {
                flex-direction: column;
                align-items: center;
            }
            
            .toggle-btn {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }

            .item-card {
                min-height: 260px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .logo-text {
                font-size: 24px;
            }

            .header-titles h1 {
                font-size: 1.6rem;
            }

            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 16px;
            }

            .item-card {
                padding: 16px;
                min-height: 240px;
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
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <div class="header-content">
                <!-- Logo -->
                <div class="header-logo">
                    <div class="logo">
                        <i class="fas fa-gamepad logo-icon"></i>
                        <span class="logo-text">GameStuff</span>
                    </div>
                </div>

                <!-- Centered Title -->
                <div class="header-titles">
                    <h1>Bot Inventory</h1>
                </div>

                <!-- Navigation Actions -->
                <div class="header-actions">
                    <a href="{{ route('admin.dashboard') }}" class="nav-btn">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Manage and monitor bot inventory items</p>
            </div>
        </header>

        <!-- Total Items - Centered -->
        <div class="total-items-container">
            <div class="total-items-badge">
                <i class="fas fa-box-open"></i>
                <span class="total-count" id="totalCount">
                    @php
                        $totalItems = 0;
                        foreach(['market', 'auction'] as $owner) {
                            $totalItems += count($items[$owner] ?? []);
                        }
                        echo $totalItems;
                    @endphp
                </span>
                <span class="total-label">items</span>
            </div>
        </div>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Bot Inventory Container -->
            <div class="bot-inventory-container">
                <!-- Toggle buttons -->
                <div class="toggle-btns">
                    <button class="toggle-btn active" id="market-btn" onclick="switchInventory('market')">
                        <i class="fas fa-store"></i> Market Items
                    </button>
                    <button class="toggle-btn" id="auction-btn" onclick="switchInventory('auction')">
                        <i class="fas fa-gavel"></i> Auction Items
                    </button>
                </div>

                @if(!empty($errors))
                    <div class="errors">
                        @foreach($errors as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                @foreach(['market','auction'] as $owner)
                <div id="{{ $owner }}" class="inventory-section {{ $owner == 'auction' ? 'hidden' : '' }}">
                    {{-- CS2 Items --}}
                    @php
                        $cs2Items = array_filter($items[$owner] ?? [], fn($i) => $i['game'] === 'CS2');
                    @endphp
                    @if(count($cs2Items) > 0)
                        <div class="game-section">
                            <div class="game-header">
                                <i class="fas fa-crosshairs cs2-icon"></i>
                                <h2>CS2 Items</h2>
                                <span class="game-count">{{ count($cs2Items) }} items</span>
                            </div>
                            <div class="inventory-grid">
                                @foreach($cs2Items as $item)
                                <div class="item-card">
                                    <div class="item-image-container">
                                        <img src="https://steamcommunity-a.akamaihd.net/economy/image/{{ $item['icon_url'] }}" alt="{{ $item['name'] }}" 
                                             onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    </div>
                                    <h3 class="item-name">{{ $item['name'] }}</h3>
                                    <span class="item-game">{{ $item['game'] }}</span>
                                    <div class="item-ids">
                                        <div><span class="id-label">AssetID:</span> {{ $item['assetid'] }}</div>
                                        <div><span class="id-label">ClassID:</span> {{ $item['classid'] }}</div>
                                        <div><span class="id-label">InstanceID:</span> {{ $item['instanceid'] }}</div>
                                        <div><span class="id-label">AppID:</span> {{ $item['appid'] }}</div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-crosshairs empty-icon"></i>
                            <h3>No CS2 Items</h3>
                            <p>No CS2 items found in {{ $owner }} bot inventory.</p>
                        </div>
                    @endif

                    {{-- Dota 2 Items --}}
                    @php
                        $dotaItems = array_filter($items[$owner] ?? [], fn($i) => $i['game'] === 'Dota 2');
                    @endphp
                    @if(count($dotaItems) > 0)
                        <div class="game-section">
                            <div class="game-header">
                                <i class="fas fa-shield-alt dota2-icon"></i>
                                <h2>Dota 2 Items</h2>
                                <span class="game-count">{{ count($dotaItems) }} items</span>
                            </div>
                            <div class="inventory-grid">
                                @foreach($dotaItems as $item)
                                <div class="item-card">
                                    <div class="item-image-container">
                                        <img src="https://steamcommunity-a.akamaihd.net/economy/image/{{ $item['icon_url'] }}" alt="{{ $item['name'] }}"
                                             onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    </div>
                                    <h3 class="item-name">{{ $item['name'] }}</h3>
                                    <span class="item-game">{{ $item['game'] }}</span>
                                    <div class="item-ids">
                                        <div><span class="id-label">AssetID:</span> {{ $item['assetid'] }}</div>
                                        <div><span class="id-label">ClassID:</span> {{ $item['classid'] }}</div>
                                        <div><span class="id-label">InstanceID:</span> {{ $item['instanceid'] }}</div>
                                        <div><span class="id-label">AppID:</span> {{ $item['appid'] }}</div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-shield-alt empty-icon"></i>
                            <h3>No Dota 2 Items</h3>
                            <p>No Dota 2 items found in {{ $owner }} bot inventory.</p>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </main>
    </div>

    <script>
        function switchInventory(type) {
            document.getElementById('market').classList.add('hidden');
            document.getElementById('auction').classList.add('hidden');
            document.getElementById(type).classList.remove('hidden');

            document.getElementById('market-btn').classList.remove('active');
            document.getElementById('auction-btn').classList.remove('active');
            document.getElementById(type + '-btn').classList.add('active');
        }
    </script>
</body>
</html>