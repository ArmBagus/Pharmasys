@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="mb-0 fw-bold">Pusat Notifikasi</h4>
            <small class="text-muted">{{ $unreadCount }} notifikasi belum dibaca</small>
        </div>
        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('notifications.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="unread" @selected($status === 'unread')>Belum Dibaca</option>
                    <option value="read" @selected($status === 'read')>Sudah Dibaca</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Tipe</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Tipe</option>
                    <option value="info" @selected($type === 'info')>Info</option>
                    <option value="success" @selected($type === 'success')>Success</option>
                    <option value="warning" @selected($type === 'warning')>Warning</option>
                    <option value="danger" @selected($type === 'danger')>Danger</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    {{-- Daftar Notifikasi --}}
    <div class="card border-0 shadow-sm">
        <div class="list-group list-group-flush">
            @forelse($notifications as $item)
                @php
                    $badgeColor = match($item->notification_type) {
                        'success' => 'bg-success',
                        'warning' => 'bg-warning text-dark',
                        'danger'  => 'bg-danger',
                        default   => 'bg-primary',
                    };
                @endphp
                <div class="list-group-item py-3 {{ $item->is_read ? '' : 'bg-light' }}">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge {{ $badgeColor }}">{{ strtoupper($item->notification_type) }}</span>
                                <span class="fw-semibold">{{ $item->title }}</span>
                                @unless($item->is_read)
                                    <span class="badge rounded-pill bg-danger">Baru</span>
                                @endunless
                            </div>
                            <p class="mb-1 text-muted small">{{ $item->message }}</p>
                            <small class="text-secondary">{{ $item->created_at->diffForHumans() }}</small>
                        </div>

                        <div class="d-flex gap-1 flex-shrink-0">
                            @if(!$item->is_read || $item->link_url)
                                <form action="{{ route('notifications.read', $item) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        {{ $item->link_url ? 'Buka' : 'Tandai Dibaca' }}
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('notifications.destroy', $item) }}" method="POST"
                                  onsubmit="return confirm('Hapus notifikasi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-4 text-center text-muted">
                    Tidak ada notifikasi ditemukan.
                </div>
            @endforelse
        </div>
    </div>

    <div class="mt-3">
        {{ $notifications->links() }}
    </div>
</div>
@endsection