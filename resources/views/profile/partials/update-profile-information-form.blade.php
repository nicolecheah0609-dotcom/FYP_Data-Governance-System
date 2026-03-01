<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Information</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            display: flex;
            height: 100vh;
        }
        .sidebar {
            width: 200px;
            background-color: #111;
            color: white;
            padding: 20px 0;
            display: flex;
            flex-direction: column;
        }
        .logo-container {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .logo {
            background-color: white;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .logo img {
            width: 60px;
            height: 60px;
        }
        .menu-items {
            flex-grow: 1;
        }
        .menu-item {
            padding: 15px 20px;
            cursor: pointer;
        }
        .menu-item:hover {
            background-color: #222;
        }
        .bottom-menu {
            margin-top: auto;
            padding-bottom: 20px;
        }
        .bottom-menu .menu-item {
            display: flex;
            align-items: center;
        }
        .bottom-menu .menu-item img {
            width: 20px;
            height: 20px;
            margin-right: 10px;
        }
        .main-content {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 500px;
        }
        .form-title {
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .save-btn {
            background-color: #ffcccb;
            color: #333;
            padding: 10px 20px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            width: 100px;
            display: block;
            margin: 0 auto;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .save-btn:hover {
            background-color: #ffb6b6;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <img src="https://via.placeholder.com/60x60" alt="Logo">
            </div>
        </div>
        <div class="menu-items">
            <div class="menu-item">Home</div>
            <div class="menu-item">Add Policy</div>
            <div class="menu-item">Data Catalog</div>
            <div class="menu-item">Data Lineage</div>
            <div class="menu-item">Data Analysis & Quality</div>
        </div>
        <div class="bottom-menu">
            <div class="menu-item">
                <img src="https://via.placeholder.com/20x20" alt="Audit Log"> Audit Log
            </div>
            <div class="menu-item">
                <img src="https://via.placeholder.com/20x20" alt="Setting"> Setting
            </div>
            <div class="menu-item">
                <img src="https://via.placeholder.com/20x20" alt="Database Connection"> Database Connection
            </div>
        </div>
    </div>
    <div class="main-content">
        <div class="form-container">
            <h2 class="form-title">Update Profile Information</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('patch')

                <div class="form-group">
                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="form-group">
                    <p class="text-sm text-gray-800">Your email address is unverified.</p>
                    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                        @csrf
                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900">
                            Click here to re-send the verification email.
                        </button>
                    </form>

                    @if (session('status') === 'verification-link-sent')
                    <p class="text-sm text-green-600">A new verification link has been sent to your email address.</p>
                    @endif
                </div>
                @endif

                <div class="form-group">
                    <button type="submit" class="save-btn">Save</button>
                </div>

                @if (session('status') === 'profile-updated')
                <p class="text-sm text-gray-600" x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)">
                    Saved.
                </p>
                @endif
            </form>
        </div>
    </div>
</body>
</html>