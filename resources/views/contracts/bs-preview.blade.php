@php($analysis = $analysis ?? null)
@php($notice = $notice ?? null)
@php($merc = (float) ($merc ?? 0))

@php($greekLabels = ['delta' => 'Delta', 'gamma' => 'Gamma', 'vega' => 'Vega', 'theta' => 'Theta', 'rho' => 'Rho'])

@if ($analysis === null)
    @if ($initial ?? false)
        <p class="empty">Clique em <strong>Análise BS</strong> para ver o preço teórico, IV e gregos.</p>
    @else
        <p class="empty">{{ $notice ?? 'Não foi possível calcular a análise BS.' }}</p>
    @endif
@else
    <div class="bs-table">
        <div class="bs-row bs-head">
            <span class="bs-label">Preço Teórico (BS)</span>
            <span class="bs-value">R$ {{ money((float) $analysis['theoretical_price']) }}</span>
        </div>

        @if ($merc > 0)
            <div class="bs-row">
                <span class="bs-label">Preço de Mercado</span>
                <span class="bs-value">R$ {{ money($merc) }}</span>
            </div>
            @php($diff = (float) $analysis['theoretical_price'] - $merc)
            <div class="bs-row">
                <span class="bs-label">Teórica vs Mercado</span>
                <span class="bs-value {{ $diff >= 0 ? 'text-up' : 'text-down' }}">
                    {{ $diff >= 0 ? '+' : '' }}{{ money($diff) }}
                </span>
            </div>
        @endif

        <div class="bs-row">
            <span class="bs-label">Vencimento</span>
            <span class="bs-value">{{ br_date($analysis['expiry_date'] ?? null, false) }}</span>
        </div>

        <div class="bs-row">
            <span class="bs-label">Spot</span>
            <span class="bs-value">R$ {{ money((float) $analysis['spot']) }}</span>
        </div>

        <div class="bs-row">
            <span class="bs-label">Strike</span>
            <span class="bs-value">R$ {{ money((float) $analysis['strike']) }}</span>
        </div>

        <div class="bs-row">
            <span class="bs-label">Vol. do modelo</span>
            <span class="bs-value">{{ round((float) $analysis['volatility'] * 100, 2) }}%</span>
        </div>

        @if (($analysis['implied_vol'] ?? null) !== null)
            <div class="bs-row">
                <span class="bs-label">IV implícita (mercado)</span>
                <span class="bs-value">{{ round((float) $analysis['implied_vol'] * 100, 2) }}%</span>
            </div>
        @endif
    </div>

    <div class="bs-greeks">
        @foreach ($analysis['greeks'] as $key => $val)
            <div class="bs-cell">
                <span class="bs-label">{{ e($greekLabels[$key] ?? strtoupper((string) $key)) }}</span>
                <span class="bs-value">{{ round((float) $val, 4) }}</span>
            </div>
        @endforeach
    </div>
@endif
