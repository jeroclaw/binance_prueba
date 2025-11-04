{{-- resources/views/binance/dashboard.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Binance — BTC en tiempo real + Balance
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                {{-- =======================
                     PRECIO BTC EN TIEMPO REAL
                     ======================= --}}
                <div class="mb-8">
                    <h3 class="text-lg font-semibold mb-2">BTC/USDT (en vivo)</h3>
                    <div id="btcPrice" class="text-4xl font-mono">—</div>
                    <p id="tickerInfo" class="text-sm text-gray-500 mt-1">
                        Conectando a WebSocket…
                    </p>
                </div>

                {{-- =======================
                     BALANCE DE LA CUENTA
                     ======================= --}}
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <h3 class="text-lg font-semibold">Balance de mi cuenta</h3>
                        <button id="btnLoadBalance"
                            class="ml-auto px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                            Actualizar
                        </button>
                    </div>

                    <div id="balanceState" class="text-sm text-gray-500 mb-2">—</div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm" id="balanceTable" style="display:none;">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-1 pr-4">Asset</th>
                                    <th class="text-right py-1 pr-4">Free</th>
                                    <th class="text-right py-1">Locked</th>
                                </tr>
                            </thead>
                            <tbody id="balanceBody"></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- =======================
         SCRIPT PRINCIPAL
         ======================= --}}
    <script>
        (function() {
            // === 1) WebSocket de Binance para precio en tiempo real ===
            let wsUrl = 'wss://stream.binance.com:9443/ws/btcusdt@ticker';
            // Si usás testnet, podés cambiar por:
            // wsUrl = 'wss://testnet.binance.vision/ws/btcusdt@ticker';

            const priceEl = document.getElementById('btcPrice');
            const infoEl  = document.getElementById('tickerInfo');
            let socket = null;
            let lastPrice = null;

            function connectWS() {
                socket = new WebSocket(wsUrl);

                socket.onopen = () => {
                    infoEl.textContent = 'Conectado. Actualizando cada ~100ms…';
                };

                socket.onmessage = (event) => {
                    try {
                        const data = JSON.parse(event.data);
                        const p = parseFloat(data.c);
                        if (!isNaN(p)) {
                            priceEl.textContent = p.toLocaleString(undefined, {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                            // animación verde/roja al subir o bajar
                            if (lastPrice !== null) {
                                if (p > lastPrice) priceEl.style.color = '#16a34a';
                                else if (p < lastPrice) priceEl.style.color = '#dc2626';
                                setTimeout(() => priceEl.style.color = '', 350);
                            }
                            lastPrice = p;
                        }
                    } catch (e) {
                        infoEl.textContent = 'Error parseando datos del WebSocket.';
                    }
                };

                socket.onerror = () => {
                    infoEl.textContent = 'Error en el WebSocket.';
                };

                socket.onclose = () => {
                    infoEl.textContent = 'Desconectado. Reintentando en 2s…';
                    setTimeout(connectWS, 2000);
                };
            }

            connectWS();

            // === 2) Balance de la cuenta (REST vía backend Laravel) ===
            const btn = document.getElementById('btnLoadBalance');
            const stateEl = document.getElementById('balanceState');
            const table = document.getElementById('balanceTable');
            const tbody = document.getElementById('balanceBody');

            async function loadBalance() {
                stateEl.textContent = 'Cargando balance…';
                table.style.display = 'none';
                tbody.innerHTML = '';
                try {
                    const res = await fetch('{{ route('binance.balance') }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin'
                    });
                    const json = await res.json();
                    if (!json.ok) {
                        stateEl.textContent = 'Error: ' + (json.error || 'no se pudo obtener el balance');
                        return;
                    }
                    if (!json.balances || json.balances.length === 0) {
                        stateEl.textContent = 'No hay balances con saldo distinto de cero.';
                        return;
                    }
                    json.balances.forEach(b => {
                        const tr = document.createElement('tr');
                        tr.className = 'border-b';
                        tr.innerHTML = `
                            <td class="py-1 pr-4">${b.asset}</td>
                            <td class="py-1 pr-4 text-right">${parseFloat(b.free).toFixed(8)}</td>
                            <td class="py-1 text-right">${parseFloat(b.locked).toFixed(8)}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                    stateEl.textContent = `Actualizado: ${new Date().toLocaleString()}`;
                    table.style.display = '';
                } catch (e) {
                    stateEl.textContent = 'Error consultando balance: ' + e.message;
                }
            }

            btn.addEventListener('click', loadBalance);
        })();
    </script>
</x-app-layout>

