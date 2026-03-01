@extends('layouts.dash')

@section('content')
    <style>
        /* Your existing CSS styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        /* Full screen layout */
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding: 0;
            background-color: #f8f9fa;
        }

        /* Top header with search and user icon */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #fff;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }


        /* Profile content container */
        .profile-content {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .profile-container {
            width: 100%;
            max-width: 700px;
            padding: 50px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            background-color: #fff;
        }

        .profile-title {
            font-size: 32px;
            margin-bottom: 40px;
            text-align: center;
            color: #333;
            font-weight: 600;
        }

        .profile-field {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
        }

        .profile-field label {
            font-weight: 600;
            color: #333;
            min-width: 160px;
            margin-right: 25px;
            font-size: 16px;
        }

        .profile-value {
            flex-grow: 1;
            padding: 15px 20px;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            color: #495057;
            min-height: 50px;
            display: flex;
            align-items: center;
        }

        .edit-btn {
            background-color: #17a2b8;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: block;
            margin: 40px auto 0;
            text-decoration: none;
            text-align: center;
        }

        .edit-btn:hover {
            background-color: #138496;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(23, 162, 184, 0.3);
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 40px;
            color: white;
            font-size: 42px;
            font-weight: 600;
        }

        /* Alert messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-top: 25px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .top-header {
                padding: 10px 15px;
                flex-direction: column;
                gap: 15px;
            }

            .search-container {
                max-width: 100%;
                order: 2;
            }

            .user-icon-container {
                order: 1;
                align-self: flex-end;
            }

            .profile-container {
                padding: 30px 20px;
                margin: 10px;
            }

            .profile-field {
                flex-direction: column;
                align-items: flex-start;
            }

            .profile-field label {
                margin-bottom: 10px;
                min-width: auto;
            }

            .profile-value {
                width: 100%;
            }

            .profile-title {
                font-size: 24px;
                margin-bottom: 30px;
            }

            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 32px;
                margin-bottom: 30px;
            }
        }

        @media (max-width: 480px) {
            .profile-container {
                padding: 20px 15px;
            }

            .top-header {
                padding: 8px 10px;
            }

            .profile-content {
                padding: 20px 10px;
            }
        }
    </style>

    <div class="main-content">

        <!-- Profile Content -->
        <div class="profile-content">
            <div class="profile-container">
                <!-- Profile Avatar -->
                <div class="profile-avatar">
                    {{ strtoupper(substr(auth()->user()->first_name ?? 'U', 0, 1) . substr(auth()->user()->last_name ?? 'S', 0, 1)) }}
                </div>

                <h2 class="profile-title">Profile Information</h2>

                <!-- Display current user information -->
                <div class="profile-field">
                    <label>Name:</label>
                    <div class="profile-value">
                        {{ (auth()->user()->first_name ?? 'Not set') . ' ' . (auth()->user()->last_name ?? '') }}
                    </div>
                </div>

                <div class="profile-field">
                    <label>Email:</label>
                    <div class="profile-value">
                        {{ auth()->user()->email ?? 'Not set' }}
                    </div>
                </div>

                <div class="profile-field">
                    <label>Company Name:</label>
                    <div class="profile-value">
                        {{ auth()->user()->company_name ?? 'Not set' }}
                    </div>
                </div>

                <div class="profile-field">
                    <label>Phone Number:</label>
                    <div class="profile-value">
                        {{ auth()->user()->phone_number ?? 'Not set' }}
                    </div>
                </div>

                <div class="profile-field">
                    <label>Role:</label>
                    <div class="profile-value">
                        {{ auth()->user()->roles ?? 'Not set' }}
                    </div>
                </div>

                <!-- Edit Button -->
                <a href="{{ route('profile.edit') }}" class="edit-btn">Edit</a>

                @if (session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-error">
                        {{ session('error') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Add FontAwesome for icons if not already included -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script>
        // Add search functionality if needed
        document.addEventListener('DOMContentLoaded', function() {
            const searchBar = document.querySelector('.search-bar');
            
            searchBar.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    // Handle search functionality here
                    console.log('Search query:', this.value);
                    // You can redirect to a search results page or filter content
                }
            });

            // Optional: Add user icon click functionality
            const userIcon = document.querySelector('.user-icon');
            userIcon.addEventListener('click', function() {
                // You could show a dropdown menu or redirect to profile
                console.log('User icon clicked');
                // Example: show dropdown menu or redirect
                // window.location.href = '{{ route("profile.show") }}';
            });
        });
    </script>
@endsection