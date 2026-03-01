@extends('layouts.dash')

@section('content')
<style>
    .dashboard-title {
        font-size: 2rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 0;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
    }
    /* Statistics cards - enhanced styling */
    .stat-card {
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: none;
        overflow: hidden;
        height: 100%;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }
    
    .stat-card .card-body {
        padding: 1.5rem;
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }
    
    .icon-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .icon-success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .icon-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .icon-warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin: 0;
        color: #2c3e50;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #7f8c8d;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    /* Force horizontal layout */
    .stats-row {
        display: flex;
        flex-wrap: nowrap;
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .stats-row .col {
        flex: 1;
        min-width: 0;
    }
    
    /* Most Viewed section */
    .most-viewed-item {
        padding: 15px;
        border-bottom: 1px solid #eee;
        display: flex;
        align-items: center;
        transition: background-color 0.3s ease;
    }
    
    .most-viewed-item:hover {
        background-color: #f8f9fa;
    }
    
    .most-viewed-item:last-child {
        border-bottom: none;
    }
    
    .item-number {
        font-weight: bold;
        margin-right: 15px;
        color: #666;
        width: 20px;
    }
    
    /* Activity items */
    .activity-item {
        border-left: 2px solid #e9ecef;
        padding-left: 15px;
        margin-bottom: 15px;
        transition: border-color 0.3s ease;
    }
    
    .activity-item:hover {
        border-left-color: #007bff;
    }
    
    .activity-icon {
        width: 30px;
        text-align: center;
    }
    
    /* Card styling */
    .card {
        border-radius: 10px;
        border: none;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .card-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px 10px 0 0 !important;
        border: none;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .stat-number {
            font-size: 1.8rem;
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            font-size: 1.2rem;
        }
        .stat-card .card-body {
            padding: 1rem;
        }
        .stats-row {
            flex-wrap: wrap;
        }
        .stats-row .col {
            flex: 1 1 calc(50% - 0.5rem);
            margin-bottom: 1rem;
        }
    }
    
    @media (max-width: 480px) {
        .stats-row .col {
            flex: 1 1 100%;
        }
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="dashboard-title">Dashboard</h1>
        <small class="text-muted">{{ now()->format('F j, Y') }}</small>
    </div>
    
    @if (session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif
    
    <!-- Statistics Cards - FORCED HORIZONTAL Layout -->
    <div class="stats-row">
        @if(isset($statisticsCards))
            @foreach($statisticsCards as $index => $card)
                <div class="col">
                    <div class="stat-card">
                        <div class="card-body d-flex align-items-center">
                            <div class="stat-icon icon-{{ $card['color'] }} me-3">
                                <i class="{{ $card['icon'] }}"></i>
                            </div>
                            <div class="flex-grow-1 text-end">
                                <div class="stat-number">{{ $card['value'] }}</div>
                                <div class="stat-label">{{ $card['title'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
    
    <!-- Content in two columns -->
    <div class="row g-3">
        <!-- Most Viewed Section -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-line me-2"></i>Most Viewed
                        </h5>
                        <a href="#" class="btn btn-sm btn-light">View All</a>
                    </div>
                    <small class="d-block mt-1 opacity-75">List of most viewed assets</small>
                </div>
                <div class="card-body">
                    @if(isset($mostViewedItems) && count($mostViewedItems) > 0)
                        @foreach($mostViewedItems as $index => $item)
                            <div class="most-viewed-item">
                                <span class="item-number">{{ $index + 1 }}</span>
                                <div class="me-3">
                                    <i class="{{ $item['icon'] ?? 'fas fa-file-alt' }} text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">{{ $item['name'] }}</h6>
                                    <!-- @if(isset($item['description']))
                                        <small class="text-muted">{{ $item['description'] }}</small>
                                    @endif -->
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary">{{ $item['views'] ?? 0 }} views</span>
                                    @if(isset($item['last_viewed']))
                                        <small class="text-muted d-block mt-1">
                                            {{ \Carbon\Carbon::parse($item['last_viewed'])->diffForHumans() }}
                                        </small>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No viewed items yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-clock me-2"></i>Recent Activities
                    </h5>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    @if(isset($recentActivities) && count($recentActivities) > 0)
                        @foreach($recentActivities as $activity)
                            <div class="activity-item">
                                <div class="d-flex align-items-start">
                                    <div class="activity-icon me-3">
                                        <i class="{{ $activity['icon'] ?? 'fas fa-circle' }} text-{{ $activity['type'] ?? 'primary' }}"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <p class="mb-1">{{ $activity['description'] }}</p>
                                        <small class="text-muted">
                                            {{ \Carbon\Carbon::parse($activity['created_at'])->diffForHumans() }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent activities</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection