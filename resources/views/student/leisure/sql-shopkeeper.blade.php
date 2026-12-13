@extends('layout')
@section('title', 'SQL Shopkeeper 3D')
@section('content')
<link rel="stylesheet" href="/assets/sql-shopkeeper.css?v=20261029-7">
@php($mission = $missions[$highestLevel] ?? $missions[5])
<div class="shopkeeper-page" id="shopkeeper-game"
     data-query-url="{{ $queryUrl }}" data-action-url="{{ $actionUrl }}" data-history-url="{{ $historyUrl }}"
     data-missions="{{ json_encode($missions) }}"
     data-initial-state="{{ json_encode(['inventory' => $gameState['inventory'], 'balance' => $gameState['balance'], 'reputation' => $gameState['reputation'], 'servedCount' => $gameState['served_count'], 'waiting' => $gameState['customer_queue'][0] ?? null, 'queueCount' => count($gameState['customer_queue']), 'highestLevel' => $highestLevel, 'completedLevels' => $gameState['completed_levels'], 'restockedItems' => $gameState['restocked_items'], 'queryPassed' => $gameState['query_passed'], 'tables' => $tables]) }}"
     data-products="{{ json_encode($items) }}"
     data-user-name="{{ auth()->user()->name }}">
    <nav class="shopkeeper-crumb"><a href="/siswa/dashboard">Dashboard</a><span>›</span><a href="{{ $catalogUrl }}">SQL Mini Games</a><span>›</span><b>SQL Shopkeeper 3D</b><a class="shopkeeper-back" href="{{ $catalogUrl }}">← Back</a></nav>
    <header class="shopkeeper-topline">
        <div><div class="shopkeeper-brand"><span class="shopkeeper-logo">R</span><span>RPL MART <small>SQL SHOPKEEPER</small></span></div><div class="shopkeeper-day">DAY <b id="shop-day">01</b><i></i> STORE OPEN <span id="shop-clock">08:00</span></div></div>
        <div class="shopkeeper-hud">
            <div class="shop-hud-card"><span>Store Balance</span><b id="shop-balance">Rp {{ number_format($gameState['balance'], 0, ',', '.') }}</b></div>
            <div class="shop-hud-card"><span>Reputation</span><b><i class="shop-status-dot"></i><span id="shop-reputation">{{ $gameState['reputation'] }}</span>%</b></div>
            <button type="button" class="shop-sql-open" data-open-terminal>⌘ <span>SQL Terminal</span></button>
        </div>
    </header>

    <nav class="shop-tools" aria-label="Game tools">
        <button type="button" data-open-panel="map"><span>⌖</span> Store Map</button>
        <button type="button" data-open-panel="history"><span>◷</span> Query History</button>
        <button type="button" data-open-panel="settings"><span>⚙</span> Settings</button>
    </nav>

    <div class="shopkeeper-layout">
        <main class="shopkeeper-main">
            <section class="shop-world-card" aria-label="3D store environment">
                <canvas id="shop-world" aria-label="3D Store, move your character with arrow keys or WASD"></canvas>
                <canvas id="shop-minimap" class="world-minimap" width="160" height="104" hidden aria-hidden="true"></canvas>
                <div class="shop-world-vignette"></div>
                <div class="world-top-left"><span class="world-live"><i></i> SIMULATION ACTIVE</span><span>RPL MART · FLOOR 1</span><span class="world-carry-pill" id="world-carry-pill" hidden></span></div>
                <div class="world-top-right"><button type="button" data-toggle-map aria-label="Show mini map">▦</button><button type="button" data-fullscreen aria-label="Fullscreen">⛶</button></div>
                <div class="world-crosshair" aria-hidden="true">+</div>
                <div class="world-interaction" id="world-interaction" aria-live="polite"><span id="world-interaction-key">E</span><span id="world-interaction-text">Approach an object to interact</span><button id="world-interaction-button" type="button" hidden>Interact</button></div>
                <div class="world-object-labels" aria-hidden="true"><span>PRODUCT RACK</span><span>CASHIER</span><span>STOCKROOM</span></div>
                <div class="world-mission-pill"><span>✦ DAILY MISSION</span><b id="customer-mission-text">{{ $gameState['served_count'] }}/5 customers served</b><span class="world-mission-track"><i id="customer-progress" style="width:{{ min(100, $gameState['served_count'] * 20) }}%"></i></span></div>
                <div class="world-controls-hint" id="world-controls-hint"><kbd>↑</kbd> Forward <kbd>↓</kbd> Back <kbd>←</kbd> Left <kbd>→</kbd> Right</div>
                <div class="world-fps" id="world-fps" hidden>FPS <b>60</b></div>
                <div class="shop-touch-actions"><button type="button" data-touch-run aria-label="Run">⇧</button><button type="button" data-touch-interact aria-label="Interact">E</button></div>
                <div class="world-toast" id="shop-toast" role="status" aria-live="polite"></div>
            </section>

            <section class="shop-terminal" id="shop-terminal" aria-label="SQL Terminal">
                <div class="terminal-heading"><div><span class="terminal-icon">⌘</span><div><b>Store SQL Terminal</b><small>PRACTICE DATABASE · SQLITE IN-MEMORY</small></div></div><div class="terminal-heading-actions"><span class="terminal-ready"><i></i> READY</span><button type="button" data-close-terminal aria-label="Close terminal">×</button></div></div>
                <div class="terminal-task"><div><span class="terminal-level" id="terminal-level">LEVEL {{ $highestLevel }} / 5</span><span class="terminal-concept" id="terminal-concept">{{ $mission['concept'] }}</span><h2 id="mission-title">{{ $mission['title'] }}</h2><p id="mission-brief">{{ $mission['brief'] }}</p></div><button type="button" class="terminal-hint" id="shop-hint" data-hint="0">✦ <span>Hint</span></button></div>
                <div class="terminal-editor-wrap"><div class="terminal-line-gutter" id="terminal-lines">1</div><textarea id="shop-query" spellcheck="false" autocapitalize="off" autocomplete="off" aria-label="SQL query editor" maxlength="4000">{{ (($gameState['last_query']['level'] ?? 0) === $highestLevel) ? ($gameState['last_query']['query'] ?? $mission['starter']) : $mission['starter'] }}</textarea></div>
                <div class="terminal-footer"><span class="terminal-tip">Use SELECT to read data. Queries cannot modify the database.</span><div><button type="button" class="terminal-run" id="shop-run">▶ Run Query</button><button type="button" class="terminal-submit" id="shop-submit">✓ Submit Mission</button></div></div>
                <div class="terminal-message" id="terminal-message" role="status" aria-live="polite"></div>
                <section class="terminal-results" id="terminal-results" hidden><div class="terminal-results-head"><b>Query Results</b><span id="result-count"></span></div><div class="terminal-table-scroll"><table><thead id="result-head"></thead><tbody id="result-body"></tbody></table></div></section>
                <section class="terminal-evidence"><div class="evidence-title"><span>◈</span><div><b>STORE NOTES</b><small>DATABASE SCHEMA</small></div><button type="button" id="schema-toggle" aria-expanded="false">Show tables⌄</button></div><div class="schema-list" id="schema-list" hidden><div><b>barang</b><span>id · nama_barang · kategori · stok · harga · stok_minimum · pemasok_id</span></div><div><b>penjualan</b><span>id · pelanggan_id · nama_pelanggan · total · hari</span></div><div><b>detail_penjualan</b><span>id · penjualan_id · barang_id · jumlah · harga_satuan · subtotal</span></div><div><b>pemasok</b><span>id · nama_pemasok · kota</span></div><div><b>pelanggan</b><span>id · nama</span></div></div></section>
            </section>
        </main>

        <aside class="shopkeeper-side">
            <section class="shop-side-card mission-card"><div class="side-card-heading"><span class="side-icon mission-icon">✦</span><div><small>LEVEL {{ $highestLevel }} · {{ ['1' => 'BEGINNER', '2' => 'BEGINNER', '3' => 'BEGINNER', '4' => 'INTERMEDIATE', '5' => 'INTERMEDIATE'][$highestLevel] }}</small><h2>Store Mission</h2></div><span class="mission-badge">{{ $highestLevel }}/5</span></div><p>{{ $mission['brief'] }}</p><div class="mission-action"><span>NEXT STEP</span><b>{{ $mission['action'] }}</b></div><div class="mission-levels">@foreach($missions as $number => $item)<a href="#" class="{{ $number < $highestLevel ? 'is-complete' : ($number === $highestLevel ? 'is-current' : 'is-locked') }}" data-mission-level="{{ $number }}" aria-label="Level {{ $number }}{{ $number > $highestLevel ? ', locked' : '' }}">@if($number < $highestLevel)✓@elseif($number === $highestLevel){{ $number }}@else⌑@endif</a>@endforeach</div></section>
            <section class="shop-side-card inventory-card"><div class="side-card-heading"><span class="side-icon stock-icon">▤</span><div><small>STOCKROOM &amp; RACKS</small><h2>Inventory</h2></div><span class="inventory-count">{{ count($items) }} items</span></div><div class="inventory-list" id="inventory-list">@foreach($tables['barang'] as $item)<button type="button" class="inventory-item {{ $item['stok'] < $item['stok_minimum'] ? 'is-low' : '' }}" data-item-id="{{ $item['id'] }}"><span class="inventory-art art-{{ $item['id'] }}">{{ [1 => '🥤', 2 => '🍜', 3 => '🍞', 4 => '🥛', 5 => '🧋'][$item['id']] }}</span><span class="inventory-name"><b>{{ $item['nama_barang'] }}</b><small>{{ $item['kategori'] }} · min. {{ $item['stok_minimum'] }}</small></span><span class="inventory-stock"><b data-stock-for="{{ $item['id'] }}">{{ $item['stok'] }}</b><small>stock</small></span></button>@endforeach</div><div class="inventory-legend"><span><i></i> Stock OK</span><span><i></i> Needs restock</span></div></section>
            <section class="shop-side-card customer-card"><div class="side-card-heading"><span class="side-icon customer-icon">♙</span><div><small>CHECKOUT QUEUE</small><h2>Customers</h2></div><span class="queue-pill" id="queue-count">{{ count($gameState['customer_queue']) }} waiting</span></div><div class="waiting-customer" id="waiting-customer">@if($gameState['customer_queue'])<span class="customer-avatar">{{ mb_substr($gameState['customer_queue'][0]['name'], 0, 1) }}</span><span><b id="customer-name">{{ $gameState['customer_queue'][0]['name'] }}</b><small>Looking for {{ $items[$gameState['customer_queue'][0]['item_id']]['nama_barang'] }} · {{ $gameState['customer_queue'][0]['qty'] }} unit(s)</small></span>@else<span class="customer-empty">Customer queue cleared. Great job!</span>@endif</div><button type="button" class="serve-customer" data-serve-customer @disabled(!$gameState['customer_queue'])>Serve customer <span>→</span></button><p class="customer-note">Walk up to the cashier and press E, or use this button.</p></section>
            <section class="shop-side-card staff-card"><div class="staff-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div><div><b>{{ auth()->user()->name }}</b><small>RPL Mart Owner</small></div><span class="staff-level">Lv. {{ min(5, $highestLevel) }}</span></section>
        </aside>
    </div>

    <section class="shop-panel" data-shop-panel hidden aria-modal="true" role="dialog" aria-labelledby="shop-panel-title">
        <div class="shop-panel-backdrop" data-close-panel></div>
        <div class="shop-panel-dialog">
            <header class="shop-panel-heading"><div><span class="panel-kicker">RPL MART · SQL SHOPKEEPER</span><h2 id="shop-panel-title">Store Map</h2></div><button type="button" class="panel-close" data-close-panel aria-label="Close">×</button></header>
            <div class="shop-panel-tabs" role="tablist" aria-label="Game menu">
                <button type="button" role="tab" data-panel-tab="map">⌖ Store Map</button><button type="button" role="tab" data-panel-tab="history">◷ Query History</button><button type="button" role="tab" data-panel-tab="settings">⚙ Settings</button>
            </div>
            <div class="shop-panel-body">
                <section class="panel-view" data-panel-view="map" hidden>
                    <p class="panel-intro">The map mirrors the game area coordinates. Select a marker to view its function and status.</p>
                    <div class="map-layout"><div class="store-map" id="store-map" aria-label="2D store map">
                        <div class="map-zone map-zone-stock">STOCKROOM</div><div class="map-zone map-zone-floor">STORE FLOOR</div><div class="map-zone map-zone-entrance">ENTRANCE</div>
                        <div class="map-shelf-row"><button type="button" data-map-object="rack-left" data-x="-6" data-z="6">Beverage Rack</button><button type="button" data-map-object="rack-mid-left" data-x="-2.4" data-z="6">Food Rack</button><button type="button" data-map-object="rack-mid" data-x="1.2" data-z="6">Product Rack</button></div>
                        <button type="button" class="map-object map-fridge" data-map-object="fridge" data-x="5.8" data-z="5.5">Chiller Fridge</button>
                        <button type="button" class="map-object map-counter" data-map-object="counter" data-x="4.8" data-z="12.1">Cashier</button>
                        <button type="button" class="map-object map-terminal" data-map-object="terminal" data-x="-7.5" data-z="13.1">SQL Terminal</button>
                        <button type="button" class="map-object map-stockroom" data-map-object="stockroom" data-x="8.5" data-z="3.2">Stockroom</button>
                        <span class="map-marker map-player" id="map-player" aria-label="Player position">▲<b>You</b></span>
                        <span class="map-marker map-customer" id="map-customer" hidden aria-label="Customer">●</span>
                        <span class="map-marker map-objective" id="map-objective" hidden aria-label="Active objective">✦</span>
                    </div><aside class="map-info"><b id="map-info-title">RPL Mart Map</b><p id="map-info-text">The blue dot shows your character position and direction. The purple marker shows your active mission objective.</p><div class="map-legend"><span><i class="legend-player"></i> Player</span><span><i class="legend-rack"></i> Product rack</span><span><i class="legend-cashier"></i> Cashier</span><span><i class="legend-objective"></i> Objective</span></div><div class="map-distance" id="map-distance"></div></aside></div>
                </section>
                <section class="panel-view" data-panel-view="history" hidden>
                    <p class="panel-intro">History records queries actually executed by the store SQL sandbox. Up to five preview rows are saved.</p>
                    <form class="history-filters" id="history-filters"><label class="history-search">Search SQL<input name="q" type="search" maxlength="200" placeholder="SELECT ..."></label><label>Command<select name="command"><option value="">All commands</option><option>SELECT</option><option>INSERT</option><option>UPDATE</option><option>DELETE</option><option>OTHER</option></select></label><label>Status<select name="status"><option value="">All statuses</option><option value="success">Success</option><option value="failed">Failed</option></select></label><label>Sort<select name="sort"><option value="newest">Newest</option><option value="oldest">Oldest</option></select></label><button type="submit">Apply</button></form>
                    <div class="history-list" id="history-list" aria-live="polite"><p class="history-empty">Loading history…</p></div><div class="history-pagination" id="history-pagination"></div>
                </section>
                <section class="panel-view" data-panel-view="settings" hidden>
                    <p class="panel-intro">These preferences are stored in your browser and do not alter mission progress.</p>
                    <form class="settings-form" id="shop-settings">
                        <label>Canvas Graphics<select name="quality"><option value="low">Low · battery saver</option><option value="medium">Medium · balanced</option><option value="high">High · maximum detail</option></select><small>Controls simulation rendering resolution.</small></label>
                        <label>Camera sensitivity <output id="camera-sensitivity-value">5</output><input name="sensitivity" type="range" min="1" max="10" step="1"><small>Controls how quickly the camera follows your character.</small></label>
                        <label>Camera zoom <output id="camera-zoom-value">100%</output><input name="zoom" type="range" min="80" max="130" step="5"><small>Simulation view distance.</small></label>
                        <label class="setting-check"><input name="miniMap" type="checkbox"> Show mini map</label>
                        <label class="setting-check"><input name="controls" type="checkbox"> Show controls hint</label>
                        <label class="setting-check"><input name="fps" type="checkbox"> Show FPS counter</label>
                        <div class="settings-controls"><p>Controls: <kbd>W A S D</kbd> move · <kbd>E</kbd> interact · <kbd>Shift</kbd> sprint</p><p>Theme: DBLab RPL dark theme</p><button type="button" class="camera-reset" data-camera-reset>Reset camera position &amp; angle</button></div>
                        <footer><button type="button" class="settings-reset" data-settings-reset>Restore Defaults</button><button type="submit" class="settings-save">Save Settings</button></footer>
                    </form>
                </section>
            </div>
        </div>
    </section>
</div>
<script src="/assets/three.min.js" defer></script>
<script src="/assets/sql-shopkeeper3d.js?v=20261213-3" defer></script>
@endsection
