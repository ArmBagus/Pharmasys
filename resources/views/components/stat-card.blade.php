@props(['title', 'value', 'subtitle' => null, 'icon' => 'bi-bar-chart', 'badgeClass' => null, 'badgeText' => null])

<div class="ps-stat-card">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <div class="text-muted small fw-medium mb-1">{{ $title }}</div>
            <h3 class="fw-bold mb-0">{{ $value }}</h3>
        </div>
        <div class="ps-stat-icon">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
    @if($subtitle || $badgeText)
    <div class="d-flex align-items-center gap-2 small">
        @if($badgeText)
        <span class="badge rounded-pill {{ $badgeClass ?? 'ps-badge-info' }}">{{ $badgeText }}</span>
        @endif
        @if($subtitle)
        <span class="text-muted">{{ $subtitle }}</span>
        @endif
    </div>
    @endif
</div>