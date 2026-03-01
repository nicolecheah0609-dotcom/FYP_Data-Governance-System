<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Governance System</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-link:hover {
            background-color: #333;
        }
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background-color: white;
            border-bottom: 1px solid #eaeaea;
        }
        .search-bar {
            display: flex;
            align-items: center;
            position: relative;
            max-width: 400px;
            width: 100%;
        }
        .search-bar input {
            padding: 0.5rem 2.5rem 0.5rem 1rem;
            border: 1px solid #eaeaea;
            border-radius: 8px;
            width: 100%;
            outline: none;
            transition: all 0.3s ease;
        }
        .search-bar input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .search-bar .search-icon {
            position: absolute;
            right: 12px;
            color: #6b7280;
            cursor: pointer;
        }
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
            display: none;
        }
        .search-result-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f3f4f6;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .search-result-item:hover {
            background-color: #f9fafb;
        }
        .search-result-item:last-child {
            border-bottom: none;
        }
        .search-category {
            font-size: 12px;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
        }
        .search-title {
            font-weight: 600;
            color: #1f2937;
            margin: 4px 0;
        }
        .search-description {
            font-size: 14px;
            color: #6b7280;
        }
        .search-highlight {
            background-color: #fef3c7;
            padding: 1px 2px;
            border-radius: 2px;
        }
        .page-content {
            flex: 1;
            padding: 1rem;
            overflow: auto;
        }
        .search-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 999;
            display: none;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-48 bg-black text-white flex flex-col">
            <div class="p-4 flex justify-center">
                <div class="bg-white rounded-full p-3 w-24 h-24 flex items-center justify-center">
                    <div class="relative text-blue-500"> 
                        <img src="{{ asset('images/logo.png') }}" alt="Company Logo" 
                            style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 mt-6">
                <ul>
                    <li class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                        <a href="{{ route('dashboard') }}" class="block w-full text-white">Home</a>
                    </li>
                    <li class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                        <a href="{{ route('policy_module.policy_list') }}" class="block w-full text-white">Add Policy</a>
                    </li>
                    <li class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                        <a href="{{route('data_catalog.data_list')}}" class="block w-full text-white">Data Catalog</a>
                    </li>
                    <li class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                        <a href="{{route('data_lineage.index')}}" class="block w-full text-white">Data Lineage</a>
                    </li>
                    <li class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                        <a href="{{route('data_analysis.data_preview_choice')}}" class="block w-full text-white">Data Analysis & Quality</a>
                    </li>
                </ul>
            </nav>

            <!-- Bottom Icons -->
            <div class="mt-auto mb-4">
                <div class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                    <a href="{{ route('audit.log') }}" class="block w-full text-white">
                        <div class="flex items-center">
                            <i class="fas fa-file-alt"></i>
                            <span class="ml-2">Audit Log</span>
                        </div>
                    </a>
                </div>
                <div class="px-4 py-2 flex items-center sidebar-link cursor-pointer relative" id="settings-container">
                    <i class="fas fa-cog"></i>
                    <span class="ml-2">Setting</span>
                    <div id="settings-dropdown" class="settings-dropdown" 
                        style="display: none; position: absolute; top: 0; left: 100%; background: #fff; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); z-index: 1000;">
                        <ul style="list-style: none; margin: 0; padding: 10px;">
                            <li style="margin-bottom: 10px;">
                                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" style="text-decoration: none; color: #333; font-size: 14px;">Logout</a>
                            </li>
                            <li style="margin-bottom: 10px;">
                                {{-- <a href="{{ route('user.profile') }}" style="text-decoration: none; color: #333; font-size: 14px;">Backup Data</a> --}}
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Add the logout form -->
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
                               
                <div class="px-4 py-2 sidebar-link cursor-pointer hover:bg-gray-700">
                    <a href="{{ route('database.connection') }}" class="block w-full text-white">
                        <div class="flex items-center">
                            <i class="fas fa-database"></i>
                            <span class="ml-2">Database Connection</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="main-content flex-1">
            <div class="header">
                <!-- Enhanced Search Bar -->
                <div class="search-bar">
                    <input 
                        type="text" 
                        id="globalSearch" 
                        placeholder="Search connections, policies, data..." 
                        autocomplete="off"
                    >
                    <i class="fas fa-search search-icon" onclick="performSearch()"></i>
                    
                    <!-- Search Results Dropdown -->
                    <div id="searchResults" class="search-results">
                        <div id="searchResultsContent">
                            <!-- Results will be populated here -->
                        </div>
                    </div>
                </div>
              
                 <div class="user-icon-container">
                    <div class="user-icon" 
                         title="{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}"
                         onclick="window.location.href='{{ route('profile.show') }}'"
                         style="cursor: pointer; position: relative;">
                        <!-- Display user initials -->
                        <span class="user-initials">
                            {{ strtoupper(substr(auth()->user()->first_name ?? 'U', 0, 1) . substr(auth()->user()->last_name ?? 'S', 0, 1)) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="page-content">
                @yield('content')
            </div>
        </div>
    </div>

    <!-- Search Overlay -->
    <div id="searchOverlay" class="search-overlay" onclick="closeSearch()"></div>

    <script>
        // Global variables
        let searchTimeout;
        let searchCache = {};

        // Wait for DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function () {
            console.log('DOM Content Loaded'); // Debug log
            
            // Initialize all elements with error handling
            try {
                initializeSearchFunctionality();
                initializeSettingsDropdown();
                initializeKeyboardShortcuts();
            } catch (error) {
                console.error('Initialization error:', error);
            }
        });

        function initializeSearchFunctionality() {
            const searchInput = document.getElementById('globalSearch');
            
            if (!searchInput) {
                console.error('Search input not found');
                return;
            }

            console.log('Search input found, adding event listeners');

            // Input event for real-time search
            searchInput.addEventListener('input', function(e) {
                const query = e.target.value.trim();
                
                clearTimeout(searchTimeout);
                
                if (query.length < 2) {
                    hideSearchResults();
                    return;
                }
                
                searchTimeout = setTimeout(() => {
                    performSearchAsync(query);
                }, 300);
            });

            // Focus event to show existing results
            searchInput.addEventListener('focus', function() {
                if (this.value.length >= 2) {
                    showSearchResults();
                }
            });

            // Close search when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.search-bar')) {
                    hideSearchResults();
                }
            });
        }

        function initializeSettingsDropdown() {
            const settingsContainer = document.getElementById('settings-container');
            const settingsDropdown = document.getElementById('settings-dropdown');
            
            if (!settingsContainer || !settingsDropdown) {
                console.warn('Settings elements not found');
                return;
            }

            console.log('Settings dropdown found, adding event listeners');

            settingsContainer.addEventListener('click', function(e) {
                e.stopPropagation();
                const isVisible = settingsDropdown.style.display !== 'none';
                settingsDropdown.style.display = isVisible ? 'none' : 'block';
            });

            document.addEventListener('click', function(e) {
                if (!settingsContainer.contains(e.target)) {
                    settingsDropdown.style.display = 'none';
                }
            });
        }

        function initializeKeyboardShortcuts() {
            document.addEventListener('keydown', function(e) {
                const searchInput = document.getElementById('globalSearch');
                
                // Ctrl+K to focus search
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    if (searchInput) {
                        searchInput.focus();
                        searchInput.select();
                    }
                }
                
                // Escape to close search
                if (e.key === 'Escape') {
                    hideSearchResults();
                    if (searchInput) {
                        searchInput.blur();
                    }
                }
            });
        }

        // Async search function
        async function performSearchAsync(query) {
            console.log('Performing search for:', query);
            
            if (!query || query.length < 2) return;

            // Check cache first
            if (searchCache[query]) {
                displaySearchResults(searchCache[query], query);
                return;
            }

            try {
                const response = await fetch('/global-search', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ query: query })
                });

                console.log('Response status:', response.status);
                
                const data = await response.json();
                console.log('Response data:', data);
                
                searchCache[query] = data;
                displaySearchResults(data, query);
                
            } catch (error) {
                console.error('Search error:', error);
                displaySearchError();
            }
        }

        // Manual search trigger for onclick
        function performSearch() {
            const searchInput = document.getElementById('globalSearch');
            if (searchInput && searchInput.value.length >= 2) {
                performSearchAsync(searchInput.value);
            }
        }

        function displaySearchResults(data, query) {
            const resultsContainer = document.getElementById('searchResultsContent');
            
            if (!resultsContainer) {
                console.error('Search results container not found');
                return;
            }
            
            if (!data.success || !data.data || data.data.length === 0) {
                resultsContainer.innerHTML = `
                    <div class="search-result-item text-center py-8">
                        <i class="fas fa-search text-gray-400 text-2xl mb-2"></i>
                        <div class="search-title">No results found for "${query}"</div>
                        <div class="search-description">Try searching for database connections, policies, or navigation items</div>
                    </div>
                `;
                showSearchResults();
                return;
            }

            // Group results by category
            const groupedResults = {};
            data.data.forEach(item => {
                const category = item.category || 'General';
                if (!groupedResults[category]) {
                    groupedResults[category] = [];
                }
                groupedResults[category].push(item);
            });

            let html = '';
            Object.keys(groupedResults).forEach(category => {
                html += `<div class="search-category px-4 py-2 bg-gray-50">${category}</div>`;
                
                groupedResults[category].forEach(item => {
                    const highlightedTitle = highlightText(item.title, query);
                    const highlightedDescription = highlightText(item.description || '', query);
                    
                    html += `
                        <div class="search-result-item" onclick="navigateToResult('${item.url}')">
                            <div class="search-title">${highlightedTitle}</div>
                            <div class="search-description">${highlightedDescription}</div>
                            ${item.meta ? `<div class="text-xs text-gray-500 mt-1">${item.meta}</div>` : ''}
                        </div>
                    `;
                });
            });

            resultsContainer.innerHTML = html;
            showSearchResults();
        }

        function displaySearchError() {
            const resultsContainer = document.getElementById('searchResultsContent');
            
            if (!resultsContainer) {
                console.error('Search results container not found');
                return;
            }
            
            resultsContainer.innerHTML = `
                <div class="search-result-item text-center py-8">
                    <i class="fas fa-exclamation-triangle text-red-400 text-2xl mb-2"></i>
                    <div class="search-title">Search Error</div>
                    <div class="search-description">Please try again later</div>
                </div>
            `;
            showSearchResults();
        }

        function highlightText(text, query) {
            if (!text || !query) return text;
            
            const regex = new RegExp(`(${query.split(' ').join('|')})`, 'gi');
            return text.replace(regex, '<span class="search-highlight">$1</span>');
        }

        function showSearchResults() {
            const searchResults = document.getElementById('searchResults');
            const searchOverlay = document.getElementById('searchOverlay');
            
            if (searchResults) {
                searchResults.style.display = 'block';
            }
            if (searchOverlay) {
                searchOverlay.style.display = 'block';
            }
        }

        function hideSearchResults() {
            const searchResults = document.getElementById('searchResults');
            const searchOverlay = document.getElementById('searchOverlay');
            
            if (searchResults) {
                searchResults.style.display = 'none';
            }
            if (searchOverlay) {
                searchOverlay.style.display = 'none';
            }
        }

        function navigateToResult(url) {
            window.location.href = url;
        }

        function closeSearch() {
            hideSearchResults();
        }
    </script>
</body>
</html>