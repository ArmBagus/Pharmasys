@props([
'title',
'value',
'subtitle' => null,
'icon' => 'bi-bar-chart',
'badgeClass' => 'ps-badge-success',
'badgeText' => null,
'featured' => false
])

<div class="ps-stat-card {{ $featured ? 'ps-card-featured' : '' }}">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <div class="text-muted small fw-semibold mb-1">{{ $title }}</div>
            <h3 class="fw-bold mb-0" style="letter-spacing: -0.02em;">{{ $value }}</h3>
        </div>
        <div class="ps-stat-icon">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
    @if($subtitle || $badgeText)
    <div class="d-flex align-items-center gap-2 small">
        @if($badgeText)
        <span class="badge rounded-pill {{ $featured ? 'ps-badge-lime' : $badgeClass }}" style="font-size: 0.72rem;">
            {{ $badgeText }}
        </span>
        @endif
        @if($subtitle)
        <span class="text-muted" style="font-size: 0.78rem;">{{ $subtitle }}</span>
        @endif
    </div>
    @endif
</div>