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

        /* Full screen layout - remove centering, use full height */
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding: 0;
            background-color: #f8f9fa;
        }

        /* Profile content container - centers the form */
        .profile-content {
            flex-grow: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .form-container {
            width: 100%;
            max-width: 600px;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            background-color: #fff;
        }

        .form-title {
            font-size: 32px;
            margin-bottom: 30px;
            text-align: center;
            color: #333;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 4px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            color: #495057;
            background-color: #fff;
            transition: all 0.3s ease;
            min-height: 50px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #17a2b8;
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
            background-color: #fff;
        }

        /* Error state styling */
        .form-group input.error,
        .form-group select.error {
            border-color: #dc3545;
            background-color: #fff5f5;
        }

        .form-group input.error:focus,
        .form-group select.error:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }

        /* Success state styling */
        .form-group input.success,
        .form-group select.success {
            border-color: #28a745;
            background-color: #f8fff8;
        }

        .phone-container {
            display: flex;
            gap: 0;
        }

        .country-code {
            width: 150px;
            border-radius: 8px 0 0 8px;
            border-right: none;
            background-color: #f7f7f7;
            font-weight: 600;
            padding: 15px 10px;
            border: 1px solid #ddd;
        }

        .phone-input {
            flex-grow: 1;
            border-radius: 0 8px 8px 0;
            border-left: 1px solid #e9ecef;
        }

        .button-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 40px;
        }

        .save-btn,
        .cancel-btn {
            padding: 15px 40px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .save-btn {
            background-color: #28a745;
            color: white;
        }

        .save-btn:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .save-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .cancel-btn {
            background-color: #6c757d;
            color: white;
        }

        .cancel-btn:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.3);
        }

        /* Error message styling */
        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-top: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            animation: fadeIn 0.3s ease-in;
        }

        .error-message::before {
            content: "⚠️";
            margin-right: 6px;
            font-size: 12px;
        }

        .success-message {
            color: #28a745;
            font-size: 14px;
            margin-top: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            animation: fadeIn 0.3s ease-in;
        }

        .success-message::before {
            content: "✓";
            margin-right: 6px;
            font-size: 12px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Alert messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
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

        .alert::before {
            margin-right: 10px;
            font-size: 16px;
        }

        .alert-success::before {
            content: "✅";
        }

        .alert-error::before {
            content: "❌";
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .profile-content {
                padding: 20px 15px;
            }

            .form-container {
                padding: 30px 20px;
                margin: 10px;
            }

            .form-title {
                font-size: 24px;
                margin-bottom: 25px;
            }

            .phone-container {
                flex-direction: column;
                gap: 10px;
            }

            .country-code {
                width: 100%;
                border-radius: 8px;
                border-right: 1px solid #e9ecef;
            }

            .phone-input {
                border-radius: 8px;
                border-left: 1px solid #e9ecef;
            }

            .button-group {
                flex-direction: column;
                gap: 10px;
            }

            .save-btn,
            .cancel-btn {
                width: 100%;
            }
        }
    </style>

    <!-- Profile content container to match the layout -->
    <div class="profile-content">
        <div class="form-container">
            <!-- Show any session messages -->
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

            <h2 class="form-title">Edit Profile</h2>
            
            <form method="POST" action="{{ route('profile.update') }}" id="profileForm" novalidate>
                @csrf
                @method('PUT')
                
                <div class="form-group">
                    <label for="first_name">First Name: <span class="required">*</span></label>
                    <input type="text" id="first_name" name="first_name" 
                           value="{{ old('first_name', auth()->user()->first_name) }}" 
                           placeholder="Enter your first name" required>
                    @error('first_name')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="first_name_error" style="display: none;"></div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name: <span class="required">*</span></label>
                    <input type="text" id="last_name" name="last_name" 
                           value="{{ old('last_name', auth()->user()->last_name) }}" 
                           placeholder="Enter your last name" required>
                    @error('last_name')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="last_name_error" style="display: none;"></div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">Email: <span class="required">*</span></label>
                    <input type="email" id="email" name="email" 
                           value="{{ old('email', auth()->user()->email) }}" 
                           placeholder="Enter your email address" required>
                    @error('email')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="email_error" style="display: none;"></div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number: <span class="required">*</span></label>
                    <div class="phone-container">
                        <select class="country-code" id="country_code" name="country_code" required>
                            @php
                                $currentPhone = auth()->user()->phone_number ?? '';
                                $currentCountryCode = '+60'; // default
                                $phoneWithoutCountryCode = '';
                                
                                // Extract country code and phone number properly
                                if (!empty($currentPhone)) {
                                    // Common country codes and their patterns
                                    $countryCodes = [
                                        '+1', '+7', '+20', '+27', '+30', '+31', '+32', '+33', '+34', '+36', '+39', '+40', 
                                        '+41', '+43', '+44', '+45', '+46', '+47', '+48', '+49', '+51', '+52', '+54', '+55', 
                                        '+56', '+57', '+58', '+60', '+61', '+62', '+63', '+64', '+65', '+66', '+81', '+82', 
                                        '+84', '+86', '+90', '+91', '+92', '+93', '+94', '+95', '+98', '+212', '+213', '+216', 
                                        '+218', '+220', '+221', '+222', '+223', '+234', '+250', '+251', '+254', '+255', '+256', 
                                        '+260', '+263', '+351', '+352', '+353', '+354', '+355', '+358', '+359', '+370', '+371', 
                                        '+372', '+380', '+420', '+421', '+502', '+503', '+504', '+505', '+506', '+507', '+591', 
                                        '+593', '+595', '+598', '+673', '+852', '+853', '+855', '+880', '+886', '+960', '+961', 
                                        '+962', '+963', '+964', '+965', '+966', '+967', '+968', '+970', '+971', '+972', '+973', 
                                        '+974', '+975', '+976', '+977', '+992', '+994', '+995', '+998'
                                    ];
                                    
                                    foreach ($countryCodes as $code) {
                                        if (strpos($currentPhone, $code) === 0) {
                                            $currentCountryCode = $code;
                                            $phoneWithoutCountryCode = substr($currentPhone, strlen($code));
                                            break;
                                        }
                                    }
                                    
                                    // If no match found, try to extract using regex
                                    if (empty($phoneWithoutCountryCode)) {
                                        if (preg_match('/^(\+\d{1,4})(.*)$/', $currentPhone, $matches)) {
                                            $currentCountryCode = $matches[1];
                                            $phoneWithoutCountryCode = $matches[2];
                                        }
                                    }
                                }
                            @endphp
                            <option value="+1" data-country-code="us" {{ $currentCountryCode == '+1' ? 'selected' : '' }}>US +1</option>
                            <option value="+1" data-country-code="ca" {{ $currentCountryCode == '+1' ? 'selected' : '' }}>CA +1</option>
                            <option value="+7" data-country-code="ru" {{ $currentCountryCode == '+7' ? 'selected' : '' }}>RU +7</option>
                            <option value="+20" data-country-code="eg" {{ $currentCountryCode == '+20' ? 'selected' : '' }}>EG +20</option>
                            <option value="+27" data-country-code="za" {{ $currentCountryCode == '+27' ? 'selected' : '' }}>ZA +27</option>
                            <option value="+30" data-country-code="gr" {{ $currentCountryCode == '+30' ? 'selected' : '' }}>GR +30</option>
                            <option value="+31" data-country-code="nl" {{ $currentCountryCode == '+31' ? 'selected' : '' }}>NL +31</option>
                            <option value="+32" data-country-code="be" {{ $currentCountryCode == '+32' ? 'selected' : '' }}>BE +32</option>
                            <option value="+33" data-country-code="fr" {{ $currentCountryCode == '+33' ? 'selected' : '' }}>FR +33</option>
                            <option value="+34" data-country-code="es" {{ $currentCountryCode == '+34' ? 'selected' : '' }}>ES +34</option>
                            <option value="+36" data-country-code="hu" {{ $currentCountryCode == '+36' ? 'selected' : '' }}>HU +36</option>
                            <option value="+39" data-country-code="it" {{ $currentCountryCode == '+39' ? 'selected' : '' }}>IT +39</option>
                            <option value="+40" data-country-code="ro" {{ $currentCountryCode == '+40' ? 'selected' : '' }}>RO +40</option>
                            <option value="+41" data-country-code="ch" {{ $currentCountryCode == '+41' ? 'selected' : '' }}>CH +41</option>
                            <option value="+43" data-country-code="at" {{ $currentCountryCode == '+43' ? 'selected' : '' }}>AT +43</option>
                            <option value="+44" data-country-code="gb" {{ $currentCountryCode == '+44' ? 'selected' : '' }}>GB +44</option>
                            <option value="+45" data-country-code="dk" {{ $currentCountryCode == '+45' ? 'selected' : '' }}>DK +45</option>
                            <option value="+46" data-country-code="se" {{ $currentCountryCode == '+46' ? 'selected' : '' }}>SE +46</option>
                            <option value="+47" data-country-code="no" {{ $currentCountryCode == '+47' ? 'selected' : '' }}>NO +47</option>
                            <option value="+48" data-country-code="pl" {{ $currentCountryCode == '+48' ? 'selected' : '' }}>PL +48</option>
                            <option value="+49" data-country-code="de" {{ $currentCountryCode == '+49' ? 'selected' : '' }}>DE +49</option>
                            <option value="+51" data-country-code="pe" {{ $currentCountryCode == '+51' ? 'selected' : '' }}>PE +51</option>
                            <option value="+52" data-country-code="mx" {{ $currentCountryCode == '+52' ? 'selected' : '' }}>MX +52</option>
                            <option value="+54" data-country-code="ar" {{ $currentCountryCode == '+54' ? 'selected' : '' }}>AR +54</option>
                            <option value="+55" data-country-code="br" {{ $currentCountryCode == '+55' ? 'selected' : '' }}>BR +55</option>
                            <option value="+56" data-country-code="cl" {{ $currentCountryCode == '+56' ? 'selected' : '' }}>CL +56</option>
                            <option value="+57" data-country-code="co" {{ $currentCountryCode == '+57' ? 'selected' : '' }}>CO +57</option>
                            <option value="+58" data-country-code="ve" {{ $currentCountryCode == '+58' ? 'selected' : '' }}>VE +58</option>
                            <option value="+60" data-country-code="my" {{ $currentCountryCode == '+60' ? 'selected' : '' }}>MY +60</option>
                            <option value="+61" data-country-code="au" {{ $currentCountryCode == '+61' ? 'selected' : '' }}>AU +61</option>
                            <option value="+62" data-country-code="id" {{ $currentCountryCode == '+62' ? 'selected' : '' }}>ID +62</option>
                            <option value="+63" data-country-code="ph" {{ $currentCountryCode == '+63' ? 'selected' : '' }}>PH +63</option>
                            <option value="+64" data-country-code="nz" {{ $currentCountryCode == '+64' ? 'selected' : '' }}>NZ +64</option>
                            <option value="+65" data-country-code="sg" {{ $currentCountryCode == '+65' ? 'selected' : '' }}>SG +65</option>
                            <option value="+66" data-country-code="th" {{ $currentCountryCode == '+66' ? 'selected' : '' }}>TH +66</option>
                            <option value="+81" data-country-code="jp" {{ $currentCountryCode == '+81' ? 'selected' : '' }}>JP +81</option>
                            <option value="+82" data-country-code="kr" {{ $currentCountryCode == '+82' ? 'selected' : '' }}>KR +82</option>
                            <option value="+84" data-country-code="vn" {{ $currentCountryCode == '+84' ? 'selected' : '' }}>VN +84</option>
                            <option value="+86" data-country-code="cn" {{ $currentCountryCode == '+86' ? 'selected' : '' }}>CN +86</option>
                            <option value="+90" data-country-code="tr" {{ $currentCountryCode == '+90' ? 'selected' : '' }}>TR +90</option>
                            <option value="+91" data-country-code="in" {{ $currentCountryCode == '+91' ? 'selected' : '' }}>IN +91</option>
                            <option value="+92" data-country-code="pk" {{ $currentCountryCode == '+92' ? 'selected' : '' }}>PK +92</option>
                            <option value="+93" data-country-code="af" {{ $currentCountryCode == '+93' ? 'selected' : '' }}>AF +93</option>
                            <option value="+94" data-country-code="lk" {{ $currentCountryCode == '+94' ? 'selected' : '' }}>LK +94</option>
                            <option value="+95" data-country-code="mm" {{ $currentCountryCode == '+95' ? 'selected' : '' }}>MM +95</option>
                            <option value="+98" data-country-code="ir" {{ $currentCountryCode == '+98' ? 'selected' : '' }}>IR +98</option>
                            <option value="+212" data-country-code="ma" {{ $currentCountryCode == '+212' ? 'selected' : '' }}>MA +212</option>
                            <option value="+213" data-country-code="dz" {{ $currentCountryCode == '+213' ? 'selected' : '' }}>DZ +213</option>
                            <option value="+216" data-country-code="tn" {{ $currentCountryCode == '+216' ? 'selected' : '' }}>TN +216</option>
                            <option value="+218" data-country-code="ly" {{ $currentCountryCode == '+218' ? 'selected' : '' }}>LY +218</option>
                            <option value="+220" data-country-code="gm" {{ $currentCountryCode == '+220' ? 'selected' : '' }}>GM +220</option>
                            <option value="+221" data-country-code="sn" {{ $currentCountryCode == '+221' ? 'selected' : '' }}>SN +221</option>
                            <option value="+222" data-country-code="mr" {{ $currentCountryCode == '+222' ? 'selected' : '' }}>MR +222</option>
                            <option value="+223" data-country-code="ml" {{ $currentCountryCode == '+223' ? 'selected' : '' }}>ML +223</option>
                            <option value="+234" data-country-code="ng" {{ $currentCountryCode == '+234' ? 'selected' : '' }}>NG +234</option>
                            <option value="+250" data-country-code="rw" {{ $currentCountryCode == '+250' ? 'selected' : '' }}>RW +250</option>
                            <option value="+251" data-country-code="et" {{ $currentCountryCode == '+251' ? 'selected' : '' }}>ET +251</option>
                            <option value="+254" data-country-code="ke" {{ $currentCountryCode == '+254' ? 'selected' : '' }}>KE +254</option>
                            <option value="+255" data-country-code="tz" {{ $currentCountryCode == '+255' ? 'selected' : '' }}>TZ +255</option>
                            <option value="+256" data-country-code="ug" {{ $currentCountryCode == '+256' ? 'selected' : '' }}>UG +256</option>
                            <option value="+260" data-country-code="zm" {{ $currentCountryCode == '+260' ? 'selected' : '' }}>ZM +260</option>
                            <option value="+263" data-country-code="zw" {{ $currentCountryCode == '+263' ? 'selected' : '' }}>ZW +263</option>
                            <option value="+351" data-country-code="pt" {{ $currentCountryCode == '+351' ? 'selected' : '' }}>PT +351</option>
                            <option value="+352" data-country-code="lu" {{ $currentCountryCode == '+352' ? 'selected' : '' }}>LU +352</option>
                            <option value="+353" data-country-code="ie" {{ $currentCountryCode == '+353' ? 'selected' : '' }}>IE +353</option>
                            <option value="+354" data-country-code="is" {{ $currentCountryCode == '+354' ? 'selected' : '' }}>IS +354</option>
                            <option value="+355" data-country-code="al" {{ $currentCountryCode == '+355' ? 'selected' : '' }}>AL +355</option>
                            <option value="+358" data-country-code="fi" {{ $currentCountryCode == '+358' ? 'selected' : '' }}>FI +358</option>
                            <option value="+359" data-country-code="bg" {{ $currentCountryCode == '+359' ? 'selected' : '' }}>BG +359</option>
                            <option value="+370" data-country-code="lt" {{ $currentCountryCode == '+370' ? 'selected' : '' }}>LT +370</option>
                            <option value="+371" data-country-code="lv" {{ $currentCountryCode == '+371' ? 'selected' : '' }}>LV +371</option>
                            <option value="+372" data-country-code="ee" {{ $currentCountryCode == '+372' ? 'selected' : '' }}>EE +372</option>
                            <option value="+380" data-country-code="ua" {{ $currentCountryCode == '+380' ? 'selected' : '' }}>UA +380</option>
                            <option value="+420" data-country-code="cz" {{ $currentCountryCode == '+420' ? 'selected' : '' }}>CZ +420</option>
                            <option value="+421" data-country-code="sk" {{ $currentCountryCode == '+421' ? 'selected' : '' }}>SK +421</option>
                            <option value="+502" data-country-code="gt" {{ $currentCountryCode == '+502' ? 'selected' : '' }}>GT +502</option>
                            <option value="+503" data-country-code="sv" {{ $currentCountryCode == '+503' ? 'selected' : '' }}>SV +503</option>
                            <option value="+504" data-country-code="hn" {{ $currentCountryCode == '+504' ? 'selected' : '' }}>HN +504</option>
                            <option value="+505" data-country-code="ni" {{ $currentCountryCode == '+505' ? 'selected' : '' }}>NI +505</option>
                            <option value="+506" data-country-code="cr" {{ $currentCountryCode == '+506' ? 'selected' : '' }}>CR +506</option>
                            <option value="+507" data-country-code="pa" {{ $currentCountryCode == '+507' ? 'selected' : '' }}>PA +507</option>
                            <option value="+591" data-country-code="bo" {{ $currentCountryCode == '+591' ? 'selected' : '' }}>BO +591</option>
                            <option value="+593" data-country-code="ec" {{ $currentCountryCode == '+593' ? 'selected' : '' }}>EC +593</option>
                            <option value="+595" data-country-code="py" {{ $currentCountryCode == '+595' ? 'selected' : '' }}>PY +595</option>
                            <option value="+598" data-country-code="uy" {{ $currentCountryCode == '+598' ? 'selected' : '' }}>UY +598</option>
                            <option value="+673" data-country-code="bn" {{ $currentCountryCode == '+673' ? 'selected' : '' }}>BN +673</option>
                            <option value="+852" data-country-code="hk" {{ $currentCountryCode == '+852' ? 'selected' : '' }}>HK +852</option>
                            <option value="+853" data-country-code="mo" {{ $currentCountryCode == '+853' ? 'selected' : '' }}>MO +853</option>
                            <option value="+855" data-country-code="kh" {{ $currentCountryCode == '+855' ? 'selected' : '' }}>KH +855</option>
                            <option value="+880" data-country-code="bd" {{ $currentCountryCode == '+880' ? 'selected' : '' }}>BD +880</option>
                            <option value="+886" data-country-code="tw" {{ $currentCountryCode == '+886' ? 'selected' : '' }}>TW +886</option>
                            <option value="+960" data-country-code="mv" {{ $currentCountryCode == '+960' ? 'selected' : '' }}>MV +960</option>
                            <option value="+961" data-country-code="lb" {{ $currentCountryCode == '+961' ? 'selected' : '' }}>LB +961</option>
                            <option value="+962" data-country-code="jo" {{ $currentCountryCode == '+962' ? 'selected' : '' }}>JO +962</option>
                            <option value="+963" data-country-code="sy" {{ $currentCountryCode == '+963' ? 'selected' : '' }}>SY +963</option>
                            <option value="+964" data-country-code="iq" {{ $currentCountryCode == '+964' ? 'selected' : '' }}>IQ +964</option>
                            <option value="+965" data-country-code="kw" {{ $currentCountryCode == '+965' ? 'selected' : '' }}>KW +965</option>
                            <option value="+966" data-country-code="sa" {{ $currentCountryCode == '+966' ? 'selected' : '' }}>SA +966</option>
                            <option value="+967" data-country-code="ye" {{ $currentCountryCode == '+967' ? 'selected' : '' }}>YE +967</option>
                            <option value="+968" data-country-code="om" {{ $currentCountryCode == '+968' ? 'selected' : '' }}>OM +968</option>
                            <option value="+970" data-country-code="ps" {{ $currentCountryCode == '+970' ? 'selected' : '' }}>PS +970</option>
                            <option value="+971" data-country-code="ae" {{ $currentCountryCode == '+971' ? 'selected' : '' }}>AE +971</option>
                            <option value="+972" data-country-code="il" {{ $currentCountryCode == '+972' ? 'selected' : '' }}>IL +972</option>
                            <option value="+973" data-country-code="bh" {{ $currentCountryCode == '+973' ? 'selected' : '' }}>BH +973</option>
                            <option value="+974" data-country-code="qa" {{ $currentCountryCode == '+974' ? 'selected' : '' }}>QA +974</option>
                            <option value="+975" data-country-code="bt" {{ $currentCountryCode == '+975' ? 'selected' : '' }}>BT +975</option>
                            <option value="+976" data-country-code="mn" {{ $currentCountryCode == '+976' ? 'selected' : '' }}>MN +976</option>
                            <option value="+977" data-country-code="np" {{ $currentCountryCode == '+977' ? 'selected' : '' }}>NP +977</option>
                            <option value="+992" data-country-code="tj" {{ $currentCountryCode == '+992' ? 'selected' : '' }}>TJ +992</option>
                            <option value="+994" data-country-code="az" {{ $currentCountryCode == '+994' ? 'selected' : '' }}>AZ +994</option>
                            <option value="+995" data-country-code="ge" {{ $currentCountryCode == '+995' ? 'selected' : '' }}>GE +995</option>
                            <option value="+998" data-country-code="uz" {{ $currentCountryCode == '+998' ? 'selected' : '' }}>UZ +998</option>
                        </select>
                        <input type="tel" id="phone_number" class="phone-input" name="phone_number" 
                               value="{{ old('phone_number', $phoneWithoutCountryCode) }}" 
                               placeholder="Enter phone number" required>
                    </div>
                    @error('phone_number')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="phone_error" style="display: none;"></div>
                    @enderror
                    @error('country_code')
                        <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="company_name">Company Name: <span class="required">*</span></label>
                    <input type="text" id="company_name" name="company_name" 
                           value="{{ old('company_name', auth()->user()->company_name) }}" 
                           placeholder="Enter your company name" required>
                    @error('company_name')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="company_name_error" style="display: none;"></div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="roles">Role: <span class="required">*</span></label>
                    <input type="text" id="roles" name="roles" 
                           value="{{ old('roles', auth()->user()->roles) }}" 
                           placeholder="Enter your role/position" required>
                    @error('roles')
                        <div class="error-message">{{ $message }}</div>
                    @else
                        <div class="error-message" id="roles_error" style="display: none;"></div>
                    @enderror
                </div>

                <div class="button-group">
                    <a href="{{ route('profile.show') }}" class="cancel-btn">Cancel</a>
                    <button type="submit" class="save-btn" id="submitBtn">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Comprehensive form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('profileForm');
            const submitBtn = document.getElementById('submitBtn');
            
            // All required form fields
            const formFields = {
                'first_name': {
                    element: document.getElementById('first_name'),
                    errorElement: document.getElementById('first_name_error'),
                    name: 'First Name',
                    minLength: 2
                },
                'last_name': {
                    element: document.getElementById('last_name'),
                    errorElement: document.getElementById('last_name_error'),
                    name: 'Last Name',
                    minLength: 2
                },
                'email': {
                    element: document.getElementById('email'),
                    errorElement: document.getElementById('email_error'),
                    name: 'Email',
                    isEmail: true
                },
                'phone_number': {
                    element: document.getElementById('phone_number'),
                    errorElement: document.getElementById('phone_error'),
                    name: 'Phone Number',
                    minLength: 6
                },
                'company_name': {
                    element: document.getElementById('company_name'),
                    errorElement: document.getElementById('company_name_error'),
                    name: 'Company Name',
                    minLength: 2
                },
                'roles': {
                    element: document.getElementById('roles'),
                    errorElement: document.getElementById('roles_error'),
                    name: 'Role',
                    minLength: 2
                }
            };

            // Validation functions
            function showError(fieldName, message) {
                const field = formFields[fieldName];
                if (field && field.errorElement) {
                    field.element.classList.add('error');
                    field.element.classList.remove('success');
                    field.errorElement.textContent = message;
                    field.errorElement.style.display = 'block';
                }
            }

            function showSuccess(fieldName) {
                const field = formFields[fieldName];
                if (field && field.errorElement) {
                    field.element.classList.remove('error');
                    field.element.classList.add('success');
                    field.errorElement.style.display = 'none';
                }
            }

            function validateField(fieldName) {
                const field = formFields[fieldName];
                if (!field) return true;

                const value = field.element.value.trim();
                
                // Check if field is empty
                if (value === '') {
                    showError(fieldName, `${field.name} is required.`);
                    return false;
                }

                // Check minimum length
                if (field.minLength && value.length < field.minLength) {
                    showError(fieldName, `${field.name} must be at least ${field.minLength} characters long.`);
                    return false;
                }

                // Email validation
                if (field.isEmail) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(value)) {
                        showError(fieldName, 'Please enter a valid email address.');
                        return false;
                    }
                }

                // Phone number validation
                if (fieldName === 'phone_number') {
                    const phoneRegex = /^[\d\s\-\+\(\)]+$/;
                    if (!phoneRegex.test(value)) {
                        showError(fieldName, 'Please enter a valid phone number.');
                        return false;
                    }
                    if (value.replace(/\D/g, '').length < 6) {
                        showError(fieldName, 'Phone number must be at least 6 digits long.');
                        return false;
                    }
                }

                showSuccess(fieldName);
                return true;
            }

            function validateForm() {
                let isValid = true;
                
                // Validate all fields
                Object.keys(formFields).forEach(fieldName => {
                    if (!validateField(fieldName)) {
                        isValid = false;
                    }
                });

                return isValid;
            }

            // Real-time validation on input
            Object.keys(formFields).forEach(fieldName => {
                const field = formFields[fieldName];
                if (field.element) {
                    // Validate on blur (when user leaves the field)
                    field.element.addEventListener('blur', function() {
                        validateField(fieldName);
                    });

                    // Clear error state on input
                    field.element.addEventListener('input', function() {
                        if (this.classList.contains('error')) {
                            this.classList.remove('error');
                            if (field.errorElement) {
                                field.errorElement.style.display = 'none';
                            }
                        }
                    });

                    // Validate on keyup for immediate feedback
                    field.element.addEventListener('keyup', function() {
                        if (this.value.trim() !== '') {
                            setTimeout(() => validateField(fieldName), 500); // Debounce
                        }
                    });
                }
            });

            // Form submission validation
            form.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                    
                    // Scroll to first error field
                    const firstErrorField = document.querySelector('.error');
                    if (firstErrorField) {
                        firstErrorField.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'center' 
                        });
                        firstErrorField.focus();
                    }
                    
                    // Show general error message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-error';
                    alertDiv.innerHTML = 'Please correct the errors below before submitting.';
                    
                    const formContainer = document.querySelector('.form-container');
                    const existingAlert = formContainer.querySelector('.alert-error');
                    if (existingAlert) {
                        existingAlert.remove();
                    }
                    
                    formContainer.insertBefore(alertDiv, formContainer.firstChild);
                    
                    // Remove alert after 5 seconds
                    setTimeout(() => {
                        if (alertDiv.parentNode) {
                            alertDiv.remove();
                        }
                    }, 5000);
                    
                    return false;
                } else {
                    // Show loading state
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = 'Updating...';
                    
                    // Re-enable button after 3 seconds in case of issues
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Update';
                    }, 3000);
                }
            });

            // Enhanced country code search functionality
            const countrySelect = document.getElementById('country_code');
            
            // Set the correct country code on page load
            const currentCountryCode = '{{ $currentCountryCode }}';
            if (currentCountryCode && countrySelect) {
                countrySelect.value = currentCountryCode;
            }

            // Enhanced search functionality for country codes
            countrySelect.addEventListener('keydown', function(e) {
                if (e.key.length === 1) { // Only handle single character keys
                    const searchTerm = e.key.toLowerCase();
                    const options = this.options;
                    
                    // Find first option that matches the typed character
                    for (let i = 0; i < options.length; i++) {
                        const countryCode = options[i].getAttribute('data-country-code');
                        if (countryCode && countryCode.toLowerCase().startsWith(searchTerm)) {
                            this.selectedIndex = i;
                            e.preventDefault(); // Prevent default select behavior
                            break;
                        }
                    }
                }
            });

            // Allow typing country codes for quick selection
            let searchBuffer = '';
            let searchTimeout;

            countrySelect.addEventListener('keypress', function(e) {
                clearTimeout(searchTimeout);
                searchBuffer += e.key.toLowerCase();
                
                // Find matching country code
                const options = this.options;
                for (let i = 0; i < options.length; i++) {
                    const countryCode = options[i].getAttribute('data-country-code');
                    if (countryCode && countryCode.toLowerCase().startsWith(searchBuffer)) {
                        this.selectedIndex = i;
                        break;
                    }
                }
                
                // Clear search buffer after 1 second
                searchTimeout = setTimeout(() => {
                    searchBuffer = '';
                }, 1000);
                
                e.preventDefault();
            });

            // Phone number formatting
            const phoneInput = document.getElementById('phone_number');
            phoneInput.addEventListener('input', function(e) {
                // Remove non-numeric characters except spaces and hyphens
                let value = e.target.value.replace(/[^\d\s-]/g, '');
                e.target.value = value;
            });
        });
    </script>
@endsection