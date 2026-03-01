@extends('layouts.guest')
@section('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endsection

@section('content')
<div id="container" 
    style="background-color: white;             
            border-radius: 24px;             
            padding: 30px;             
            width: 700px;             
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);             
            text-align: center;
            margin: 0 auto;">
            
    <div class="title" style="font-size: 20px; font-weight: bold; margin-bottom: 30px; text-align: center; padding: 10px; border-bottom: 1px solid #ddd;">Register Page</div>
    <div class="icon" 
        style="width: 100px;             
            height: 100px;             
            background-color: transparent;             
            border-radius: 8px;             
            margin: 0 auto 20px;             
            display: flex;             
            align-items: center;             
            justify-content: center;">
        <img src="{{ asset('images/logo.png') }}" alt="Company Logo" 
            style="max-width: 100%; max-height: 100%; object-fit: contain;">
    </div> 

        @if (session('success'))
            <div class="bg-green-500 text-white p-2 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-500 text-white p-2 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif
        
        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                <div style="flex: 1; text-align: left;">
                    <label for="first_name" style="display: block; margin-bottom: 5px; font-size: 14px;">First Name</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required 
                        placeholder="First Name" 
                        style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                </div>
                <div style="flex: 1; text-align: left;">
                    <label for="last_name" style="display: block; margin-bottom: 5px; font-size: 14px;">Last Name</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required 
                        placeholder="Last Name" 
                        style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                </div>
              
            </div>

            <div style="margin-bottom: 15px; text-align: left;">
                <label for="email" style="display: block; margin-bottom: 5px; font-size: 14px;">Email</label>
                <input type="email" id="email" required placeholder="Email Address" name="email"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="email-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>                          

            <div style="margin-bottom: 15px; text-align: left;">
                <label for="password" style="display: block; margin-bottom: 5px; font-size: 14px;">Password</label>
                <input type="password" id="password" required placeholder="Password" name="password"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="password-requirements" 
                    style="background-color: #f7f7f7; border-radius: 6px; padding: 10px; margin-top: 5px; font-size: 12px; text-align: left;">
                    <div id="length" style="margin-bottom: 5px;">● Minimum 9 characters</div>
                    <div id="uppercase" style="margin-bottom: 5px;">● At least 1 uppercase letter</div>
                    <div id="special" style="margin-bottom: 5px;">● At least 1 special character (@, #, $, !, %, etc)</div>
                    <div id="numbers" style="margin-bottom: 5px;">● At least 2 numbers</div>
                </div>
                <div id="password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div> 
            
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="confirm-password" style="display: block; margin-bottom: 5px; font-size: 14px;">Confirm Password</label>
                <input type="password" id="confirm-password" required placeholder="Confirm Password" name="password_confirmation"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="confirm-password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>    

            <div class="form-group" style="margin-bottom: 15px; text-align: left;">
                <label for="phone" id="phoneLabel" style="display: block; margin-bottom: 5px; font-size: 14px;">Phone Number</label>
                <div class="phone-container" style="display: flex;">
                    <select class="country-code" id="country_code" name="country_code" 
                        style="width: 150px; padding: 10px; border: 1px solid #ddd; border-radius: 4px 0 0 4px; background-color: #f7f7f7;">
                        <option value="+1" data-country-code="us">US +1</option>
                        <option value="+1" data-country-code="ca">CA +1</option>
                        <option value="+7" data-country-code="ru">RU +7</option>
                        <option value="+20" data-country-code="eg">EG +20</option>
                        <option value="+27" data-country-code="za">ZA +27</option>
                        <option value="+30" data-country-code="gr">GR +30</option>
                        <option value="+31" data-country-code="nl">NL +31</option>
                        <option value="+32" data-country-code="be">BE +32</option>
                        <option value="+33" data-country-code="fr">FR +33</option>
                        <option value="+34" data-country-code="es">ES +34</option>
                        <option value="+36" data-country-code="hu">HU +36</option>
                        <option value="+39" data-country-code="it">IT +39</option>
                        <option value="+40" data-country-code="ro">RO +40</option>
                        <option value="+41" data-country-code="ch">CH +41</option>
                        <option value="+43" data-country-code="at">AT +43</option>
                        <option value="+44" data-country-code="gb">GB +44</option>
                        <option value="+45" data-country-code="dk">DK +45</option>
                        <option value="+46" data-country-code="se">SE +46</option>
                        <option value="+47" data-country-code="no">NO +47</option>
                        <option value="+48" data-country-code="pl">PL +48</option>
                        <option value="+49" data-country-code="de">DE +49</option>
                        <option value="+51" data-country-code="pe">PE +51</option>
                        <option value="+52" data-country-code="mx">MX +52</option>
                        <option value="+54" data-country-code="ar">AR +54</option>
                        <option value="+55" data-country-code="br">BR +55</option>
                        <option value="+56" data-country-code="cl">CL +56</option>
                        <option value="+57" data-country-code="co">CO +57</option>
                        <option value="+58" data-country-code="ve">VE +58</option>
                        <option value="+60" data-country-code="my" selected>MY +60</option>
                        <option value="+61" data-country-code="au">AU +61</option>
                        <option value="+62" data-country-code="id">ID +62</option>
                        <option value="+63" data-country-code="ph">PH +63</option>
                        <option value="+64" data-country-code="nz">NZ +64</option>
                        <option value="+65" data-country-code="sg">SG +65</option>
                        <option value="+66" data-country-code="th">TH +66</option>
                        <option value="+81" data-country-code="jp">JP +81</option>
                        <option value="+82" data-country-code="kr">KR +82</option>
                        <option value="+84" data-country-code="vn">VN +84</option>
                        <option value="+86" data-country-code="cn">CN +86</option>
                        <option value="+90" data-country-code="tr">TR +90</option>
                        <option value="+91" data-country-code="in">IN +91</option>
                        <option value="+92" data-country-code="pk">PK +92</option>
                        <option value="+93" data-country-code="af">AF +93</option>
                        <option value="+94" data-country-code="lk">LK +94</option>
                        <option value="+95" data-country-code="mm">MM +95</option>
                        <option value="+98" data-country-code="ir">IR +98</option>
                        <option value="+212" data-country-code="ma">MA +212</option>
                        <option value="+213" data-country-code="dz">DZ +213</option>
                        <option value="+216" data-country-code="tn">TN +216</option>
                        <option value="+218" data-country-code="ly">LY +218</option>
                        <option value="+220" data-country-code="gm">GM +220</option>
                        <option value="+221" data-country-code="sn">SN +221</option>
                        <option value="+222" data-country-code="mr">MR +222</option>
                        <option value="+223" data-country-code="ml">ML +223</option>
                        <option value="+234" data-country-code="ng">NG +234</option>
                        <option value="+250" data-country-code="rw">RW +250</option>
                        <option value="+251" data-country-code="et">ET +251</option>
                        <option value="+254" data-country-code="ke">KE +254</option>
                        <option value="+255" data-country-code="tz">TZ +255</option>
                        <option value="+256" data-country-code="ug">UG +256</option>
                        <option value="+260" data-country-code="zm">ZM +260</option>
                        <option value="+263" data-country-code="zw">ZW +263</option>
                        <option value="+351" data-country-code="pt">PT +351</option>
                        <option value="+352" data-country-code="lu">LU +352</option>
                        <option value="+353" data-country-code="ie">IE +353</option>
                        <option value="+354" data-country-code="is">IS +354</option>
                        <option value="+355" data-country-code="al">AL +355</option>
                        <option value="+358" data-country-code="fi">FI +358</option>
                        <option value="+359" data-country-code="bg">BG +359</option>
                        <option value="+370" data-country-code="lt">LT +370</option>
                        <option value="+371" data-country-code="lv">LV +371</option>
                        <option value="+372" data-country-code="ee">EE +372</option>
                        <option value="+380" data-country-code="ua">UA +380</option>
                        <option value="+420" data-country-code="cz">CZ +420</option>
                        <option value="+421" data-country-code="sk">SK +421</option>
                        <option value="+502" data-country-code="gt">GT +502</option>
                        <option value="+503" data-country-code="sv">SV +503</option>
                        <option value="+504" data-country-code="hn">HN +504</option>
                        <option value="+505" data-country-code="ni">NI +505</option>
                        <option value="+506" data-country-code="cr">CR +506</option>
                        <option value="+507" data-country-code="pa">PA +507</option>
                        <option value="+591" data-country-code="bo">BO +591</option>
                        <option value="+593" data-country-code="ec">EC +593</option>
                        <option value="+595" data-country-code="py">PY +595</option>
                        <option value="+598" data-country-code="uy">UY +598</option>
                        <option value="+673" data-country-code="bn">BN +673</option>
                        <option value="+852" data-country-code="hk">HK +852</option>
                        <option value="+853" data-country-code="mo">MO +853</option>
                        <option value="+855" data-country-code="kh">KH +855</option>
                        <option value="+880" data-country-code="bd">BD +880</option>
                        <option value="+886" data-country-code="tw">TW +886</option>
                        <option value="+960" data-country-code="mv">MV +960</option>
                        <option value="+961" data-country-code="lb">LB +961</option>
                        <option value="+962" data-country-code="jo">JO +962</option>
                        <option value="+963" data-country-code="sy">SY +963</option>
                        <option value="+964" data-country-code="iq">IQ +964</option>
                        <option value="+965" data-country-code="kw">KW +965</option>
                        <option value="+966" data-country-code="sa">SA +966</option>
                        <option value="+967" data-country-code="ye">YE +967</option>
                        <option value="+968" data-country-code="om">OM +968</option>
                        <option value="+970" data-country-code="ps">PS +970</option>
                        <option value="+971" data-country-code="ae">AE +971</option>
                        <option value="+972" data-country-code="il">IL +972</option>
                        <option value="+973" data-country-code="bh">BH +973</option>
                        <option value="+974" data-country-code="qa">QA +974</option>
                        <option value="+975" data-country-code="bt">BT +975</option>
                        <option value="+976" data-country-code="mn">MN +976</option>
                        <option value="+977" data-country-code="np">NP +977</option>
                        <option value="+992" data-country-code="tj">TJ +992</option>
                        <option value="+994" data-country-code="az">AZ +994</option>
                        <option value="+995" data-country-code="ge">GE +995</option>
                        <option value="+998" data-country-code="uz">UZ +998</option>
                    </select>
                    <input type="tel" id="phone_number" class="phone-input" name="phone_number" 
                        placeholder="Phone Number" required 
                        style="flex-grow: 1; padding: 10px; border: 1px solid #ddd; border-radius: 0 4px 4px 0; border-left: none; background-color: #f7f7f7;">
                </div>
            </div>
                   
            
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="company_name" style="display: block; margin-bottom: 5px; font-size: 14px;">Company Name</label>
                <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required 
                    placeholder="Company Name" 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
            </div>

            <!-- Role -->
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="roles" style="display: block; margin-bottom: 5px; font-size: 14px;">Role</label>
                <input type="text" id="roles" name="roles" value="{{ old('roles') }}" required 
                    placeholder="Role" 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
            </div>

            <button type="submit" id="register-btn" style="background-color: #e6e6e6; color: #661414; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer;">Register Account</button>
            {{-- <button type="button" id="login-btn" style="background-color: #e6e6e6; color: #333; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer; margin-top: 10px; margin-bottom: 10px;" onclick= "location.href='{{ route('login') }}'"  >Go to Login Page</button> --}}
            <div class="log in">
                <a href="{{ route('login') }}" 
                   style="text-decoration: underline; 
                          color: #050404; 
                          transition: color 0.3s ease, text-decoration 0.3s ease;
                          display: inline-block;
                          padding: 4px 8px;
                          border-radius: 4px;"
                   onmouseover="this.style.color='#661414'; this.style.backgroundColor='#f8f8f8';" 
                   onmouseout="this.style.color='#050404'; this.style.backgroundColor='transparent';">
                    Already have an account? Login here.
                </a>
            </div>
        </form>
    {{-- </div> --}}
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const registerBtn = document.getElementById('register-btn');

    const emailError = document.getElementById('email-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;
    
    let emailCheckTimeout;
    
    async function validateEmail() {
        const email = emailInput.value.trim();
        
        // Basic validation first
        if (!email) {
            emailError.textContent = "Email is required";
            emailError.style.color = "#ff3860";
            return false;
        }
        
        if (!emailRegex.test(email)) {
            emailError.textContent = "Please enter a valid email address";
            emailError.style.color = "#ff3860";
            return false;
        }

        // Check email availability with debouncing
        clearTimeout(emailCheckTimeout);
        emailCheckTimeout = setTimeout(async () => {
            try {
                emailError.textContent = "Checking email...";
                emailError.style.color = "#666";
                
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (!csrfToken) {
                    console.error('CSRF token not found');
                    emailError.textContent = "Configuration error";
                    emailError.style.color = "#ff3860";
                    return false;
                }

                const response = await fetch(`/check-email?email=${encodeURIComponent(email)}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken.getAttribute('content')
                    }
                });

                if (!response.ok) {
                    console.error(`HTTP error! status: ${response.status}`);
                    const errorText = await response.text();
                    console.error('Response text:', errorText);
                    
                    emailError.textContent = "Unable to verify email availability";
                    emailError.style.color = "#ff3860";
                    return true; // Allow form submission even if check fails
                }

                const data = await response.json();
                
                if (data.exists) {
                    emailError.textContent = "Email already registered";
                    emailError.style.color = "#ff3860";
                    return false;
                } else {
                    emailError.textContent = "Email is available";
                    emailError.style.color = "#4BB543";
                    return true;
                }

            } catch (error) {
                console.error("Error checking email:", error);
                emailError.textContent = "Unable to verify email - continuing anyway";
                emailError.style.color = "#ffa500";
                return true; // Allow form submission even if check fails
            }
        }, 500); // Debounce for 500ms

        return true; // Return true immediately for basic validation
    }

    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
            } else {
                element.style.color = "#ff3860";
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        passwordError.textContent = isValid ? "" : "Password does not meet the requirements";
        return isValid;
    }

    function validateConfirmPassword() {
        const isValid = confirmPasswordInput.value === passwordInput.value;
        confirmPasswordError.textContent = isValid ? "" : "Passwords do not match";
        return isValid;
    }

    function checkFormValidity() {
        const isPasswordValid = validatePassword();
        const isConfirmPasswordValid = validateConfirmPassword();
        const hasEmail = emailInput.value.trim() && emailRegex.test(emailInput.value.trim());
        
        const isValid = hasEmail && isPasswordValid && isConfirmPasswordValid;
        
        registerBtn.disabled = !isValid;
        registerBtn.classList.toggle('cursor-not-allowed', !isValid);
        
        if (isValid) {
            registerBtn.style.backgroundColor = "#661414";
            registerBtn.style.color = "white";
        } else {
            registerBtn.style.backgroundColor = "#e6e6e6";
            registerBtn.style.color = "#999";
        }
    }

    // Event listeners
    emailInput.addEventListener('input', () => {
        validateEmail();
        checkFormValidity();
    });
    
    passwordInput.addEventListener('input', () => {
        validatePassword();
        checkFormValidity();
    });
    
    confirmPasswordInput.addEventListener('input', () => {
        validateConfirmPassword();
        checkFormValidity();
    });

    // Initial check
    checkFormValidity();
});
</script>
@endsection



{{-- @extends('layouts.app')

@section('content')
<div id="container" 
    style="background-color: white;             
            border-radius: 24px;             
            padding: 30px;             
            width: 520px;             
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);             
            text-align: center;">
    <div class="container bg-white shadow-lg rounded-lg p-8 w-96 text-center">
        <div id="title" style="font-size: 18px; font-weight: bold; margin-bottom: 20px;    ">Register Page</div>
         <div class="icon" 
            style=" width: 50px;             
                    height: 50px;             
                    background-color: #f0f0f0;             
                    border-radius: 8px;             
                    margin: 0 auto 20px;             
                    display: flex;             
                    align-items: center;             
                    justify-content: center;">             
            <div class="computer-icon">💻</div>         
        </div> 
        <form method="POST" action="{{ route('register') }}">
    @csrf
    <div style="margin-bottom: 15px; text-align: left;">
        <label for="email" style="display: block; margin-bottom: 5px; font-size: 14px;">Email</label>
        <input type="email" id="email" required placeholder="Email Address" name="email"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="email-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>                          

    <div style="margin-bottom: 15px; text-align: left;">
        <label for="password" style="display: block; margin-bottom: 5px; font-size: 14px;">Password</label>
        <input type="password" id="password" required placeholder="Password" name="password"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="password-requirements" 
            style="background-color: #f7f7f7; border-radius: 6px; padding: 10px; margin-top: 5px; font-size: 12px; text-align: left;">
            <div  id="length" style="margin-bottom: 5px; ">● Minimum 9 characters</div>
            <div  id="uppercase" style="margin-bottom: 5px;">● At least 1 uppercase letter</div>
            <div  id="special" style="margin-bottom: 5px;">● At least 1 special character (@, #, $, !,$,%,etc)</div>
            <div  id="numbers" style="margin-bottom: 5px;">● At least 2 numbers</div>
        </div>
        <div  id="password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>                          

    <div style="margin-bottom: 15px; text-align: left;">
        <label for="confirm-password" style="display: block; margin-bottom: 5px; font-size: 14px;">Confirm Password</label>
        <input type="password" id="confirm-password" required placeholder="Confirm Password" name="confirm-password"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="confirm-password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>           

    <button type="submit" id="register-btn" style=" background-color: #e6e6e6;color: #661414;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;">Register Account </button>
    <button type="button" id="login-btn" style="background-color: #e6e6e6;color: #333;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;margin-top: 10px;margin-bottom: 10px;"  onclick="location.href='{{ route('login') }}'">Go to Login Page</button>
           
</form>
  
    </div>
</div>

<script>
   document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const registerBtn = document.getElementById('register-btn');

    const emailError = document.getElementById('email-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;

    function validateEmail() {
        const isValid = emailRegex.test(emailInput.value);
        emailError.textContent = isValid ? "" : "Please enter a valid email address";
        return isValid;
    }

    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
            } else {
                element.style.color = "#ff3860";
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        passwordError.textContent = isValid ? "" : "Password does not meet the requirements";
        return isValid;
    }

    function validateConfirmPassword() {
        const isValid = confirmPasswordInput.value === passwordInput.value;
        confirmPasswordError.textContent = isValid ? "" : "Passwords do not match";
        return isValid;
    }

    function checkFormValidity() {
        const isValid = validateEmail() && validatePassword() && validateConfirmPassword();
        // registerBtn.disabled = !isValid;
        // registerBtn.classList.toggle('cursor-not-allowed', !isValid);
        // registerBtn.classList.toggle('bg-blue-600', isValid);
        // registerBtn.classList.toggle('bg-gray-400', !isValid);
        if(isValid)
           
    }

    emailInput.addEventListener('input', checkFormValidity);
    passwordInput.addEventListener('input', () => {
        validatePassword();
        checkFormValidity();
    });
    confirmPasswordInput.addEventListener('input', checkFormValidity);
});
</script>
@endsection --}}


{{-- @extends('layouts.guest')

@section('content')
<div id="container" 
    style="background-color: white;             
            border-radius: 24px;             
            padding: 30px;             
            width: 520px;             
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);             
            text-align: center;">
    <div class="container bg-white shadow-lg rounded-lg p-8 w-96 text-center">
        @if (session('success'))
            <div class="bg-green-500 text-white p-2 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-500 text-white p-2 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif
        
        <!-- Display validation errors from Laravel -->
        @if ($errors->any())
            <div class="bg-red-500 text-white p-2 rounded mb-4">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <div id="title" style="font-size: 18px; font-weight: bold; margin-bottom: 20px;">Register Page</div>
        <div class="icon" 
            style=" width: 50px;             
                    height: 50px;             
                    background-color: #f0f0f0;             
                    border-radius: 8px;             
                    margin: 0 auto 20px;             
                    display: flex;             
                    align-items: center;             
                    justify-content: center;">
            
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="max-width: 100%; max-height: 100%; border-radius: 8px;">
        </div> 
        <form method="POST" action="{{ route('register') }}" id="registration-form">
            @csrf
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="email" style="display: block; margin-bottom: 5px; font-size: 14px;">Email</label>
                <input type="email" id="email" required placeholder="Email Address" name="email" value="{{ old('email') }}"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="email-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>                          

            <div style="margin-bottom: 15px; text-align: left;">
                <label for="password" style="display: block; margin-bottom: 5px; font-size: 14px;">Password</label>
                <input type="password" id="password" required placeholder="Password" name="password"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="password-requirements" 
                    style="background-color: #f7f7f7; border-radius: 6px; padding: 10px; margin-top: 5px; font-size: 12px; text-align: left;">
                    <div id="length" style="margin-bottom: 5px;">● Minimum 9 characters</div>
                    <div id="uppercase" style="margin-bottom: 5px;">● At least 1 uppercase letter</div>
                    <div id="special" style="margin-bottom: 5px;">● At least 1 special character (@, #, $, !, %, etc)</div>
                    <div id="numbers" style="margin-bottom: 5px;">● At least 2 numbers</div>
                </div>
                <div id="password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>                          

            <div style="margin-bottom: 15px; text-align: left;">
                <label for="confirm-password" style="display: block; margin-bottom: 5px; font-size: 14px;">Confirm Password</label>
                <input type="password" id="confirm-password" required placeholder="Confirm Password" name="password_confirmation"
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="confirm-password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>           

            <button type="submit" id="register-btn" 
                style="background-color: #b5d8f3; color: white; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer; transition: all 0.3s ease;">
                Register Account
            </button>
            <button type="button" id="login-btn" 
                style="background-color: #e6e6e6; color: #333; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer; margin-top: 10px; margin-bottom: 10px;" 
                onclick="location.href='{{ route('login') }}'">
                Go to Login Page
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registration-form');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const registerBtn = document.getElementById('register-btn');

    const emailError = document.getElementById('email-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;
    
    // Initial validation on page load
    validatePassword();
    
    // Form submit handler
    form.addEventListener('submit', function(e) {
        // Prevent form submission if validation fails
        if (!validateEmail() || !validatePassword() || !validateConfirmPassword()) {
            e.preventDefault();
            updateButtonState(false);
        } else {
            updateButtonState(true);
        }
    });

    function validateEmail() {
        const email = emailInput.value.trim();
        if (!email) {
            emailError.textContent = "Email is required";
            emailError.style.color = "#ff3860";
            return false;
        }
        
        if (!emailRegex.test(email)) {
            emailError.textContent = "Please enter a valid email address";
            emailError.style.color = "#ff3860";
            return false;
        }
        
        // Don't clear error message here as the blur event will check for existence
        return true;
    }

    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
            } else {
                element.style.color = "#ff3860";
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        passwordError.textContent = isValid ? "" : "Password does not meet all requirements";
        return isValid;
    }

    function validateConfirmPassword() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        if (!confirmPassword) {
            confirmPasswordError.textContent = "Please confirm your password";
            return false;
        }
        
        const isValid = confirmPassword === password;
        confirmPasswordError.textContent = isValid ? "" : "Passwords do not match";
        return isValid;
    }

    function updateButtonState(isValid) {
        if (isValid) {
            registerBtn.style.backgroundColor = "#661414";
            registerBtn.style.color = "white";
            registerBtn.style.cursor = "pointer";
        } else {
            registerBtn.style.backgroundColor = "#e6e6e6";
            registerBtn.style.color = "#999";
            registerBtn.style.cursor = "not-allowed";
        }
    }

    function checkFormValidity() {
        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();
        const isConfirmPasswordValid = validateConfirmPassword();
        const isValid = isEmailValid && isPasswordValid && isConfirmPasswordValid;
        
        updateButtonState(isValid);
        return isValid;
    }

    // Add real-time validation
    emailInput.addEventListener('input', function() {
        validateEmail();
        checkFormValidity();
    });
    
    passwordInput.addEventListener('input', function() {
        validatePassword();
        if (confirmPasswordInput.value) {
            validateConfirmPassword();
        }
        checkFormValidity();
    });
    
    confirmPasswordInput.addEventListener('input', function() {
        validateConfirmPassword();
        checkFormValidity();
    });
    
    emailInput.addEventListener('blur', function() {
    const email = emailInput.value.trim();
    if (validateEmail() && email) {
        emailError.textContent = "Checking email...";
        emailError.style.color = "#666";
        
        fetch(`/check-email?email=${encodeURIComponent(email)}`, {
    headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
   })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.exists) {
                emailError.textContent = "Email already registered";
                emailError.style.color = "#ff3860";
                updateButtonState(false);
            } else {
                emailError.textContent = "Email is available";
                emailError.style.color = "#4BB543";
                checkFormValidity();
            }
        })
        .catch(error => {
            console.error("Error checking email:", error);
            emailError.textContent = "Email verification service unavailable";
            emailError.style.color = "#ff3860";
            // Allow form submission even if check fails (optional)
            checkFormValidity();
        });
    }
});
});
</script>
@endsection --}}

{{-- @extends('layouts.guest')

@section('content')
<div id="container" 
    style="background-color: white;             
            border-radius: 24px;             
            padding: 30px;             
            width: 520px;             
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);             
            text-align: center;">
    <div class="container bg-white shadow-lg rounded-lg p-8 w-96 text-center">
        <!-- Success and Error Messages -->
        @if (session('success'))
            <div class="bg-green-500 text-white p-2 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-500 text-white p-2 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <!-- Validation Errors -->
        @if ($errors->any())
            <div class="bg-red-500 text-white p-2 rounded mb-4">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Title -->
        <div id="title" style="font-size: 18px; font-weight: bold; margin-bottom: 20px;">Register Page</div>

        <!-- Logo -->
        <div class="icon" 
            style="width: 50px;             
                   height: 50px;             
                   background-color: #f0f0f0;             
                   border-radius: 8px;             
                   margin: 0 auto 20px;             
                   display: flex;             
                   align-items: center;             
                   justify-content: center;">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="max-width: 100%; max-height: 100%; border-radius: 8px;">
        </div> 

        <!-- Registration Form -->
        <form method="POST" action="{{ route('register') }}" id="registration-form">
            @csrf

            <!-- Email Input -->
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="email" style="display: block; margin-bottom: 5px; font-size: 14px;">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required 
                    placeholder="Email Address" 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="email-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>

            <!-- Password Input -->
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="password" style="display: block; margin-bottom: 5px; font-size: 14px;">Password</label>
                <input type="password" id="password" name="password" required 
                    placeholder="Password" 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="password-requirements" 
                    style="background-color: #f7f7f7; border-radius: 6px; padding: 10px; margin-top: 5px; font-size: 12px; text-align: left;">
                    <div id="length" style="margin-bottom: 5px;">● Minimum 9 characters</div>
                    <div id="uppercase" style="margin-bottom: 5px;">● At least 1 uppercase letter</div>
                    <div id="special" style="margin-bottom: 5px;">● At least 1 special character (@, #, $, !, %, etc)</div>
                    <div id="numbers" style="margin-bottom: 5px;">● At least 2 numbers</div>
                </div>
                <div id="password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>

            <!-- Confirm Password Input -->
            <div style="margin-bottom: 15px; text-align: left;">
                <label for="confirm-password" style="display: block; margin-bottom: 5px; font-size: 14px;">Confirm Password</label>
                <input type="password" id="confirm-password" name="password_confirmation" required 
                    placeholder="Confirm Password" 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
                <div id="confirm-password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="register-btn" 
                style="background-color: #b5d8f3; color: white; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer; transition: all 0.3s ease;">
                Register Account
            </button>

            <!-- Go to Login Button -->
            <button type="button" id="login-btn" 
                style="background-color: #e6e6e6; color: #333; border: none; border-radius: 20px; padding: 12px; width: 100%; font-size: 16px; cursor: pointer; margin-top: 10px; margin-bottom: 10px;" 
                onclick="location.href='{{ route('login') }}'">
                Go to Login Page
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registration-form');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const registerBtn = document.getElementById('register-btn');

    const emailError = document.getElementById('email-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;

    function validateEmail() {
        const email = emailInput.value.trim();
        if (!email) {
            emailError.textContent = "Email is required";
            emailError.style.color = "#ff3860";
            return false;
        }
        if (!emailRegex.test(email)) {
            emailError.textContent = "Please enter a valid email address";
            emailError.style.color = "#ff3860";
            return false;
        }
        return true;
    }

    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
            } else {
                element.style.color = "#ff3860";
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        passwordError.textContent = isValid ? "" : "Password does not meet all requirements";
        return isValid;
    }

    function validateConfirmPassword() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;

        if (!confirmPassword) {
            confirmPasswordError.textContent = "Please confirm your password";
            return false;
        }

        const isValid = confirmPassword === password;
        confirmPasswordError.textContent = isValid ? "" : "Passwords do not match";
        return isValid;
    }

    function checkFormValidity() {
        const isValid = validateEmail() && validatePassword() && validateConfirmPassword();
        registerBtn.disabled = !isValid;
        return isValid;
    }

    emailInput.addEventListener('input', checkFormValidity);
    passwordInput.addEventListener('input', () => {
        validatePassword();
        checkFormValidity();
    });
    confirmPasswordInput.addEventListener('input', checkFormValidity);
});
</script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
<div id="container" 
    style="background-color: white;             
            border-radius: 24px;             
            padding: 30px;             
            width: 520px;             
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);             
            text-align: center;">
    <div class="container bg-white shadow-lg rounded-lg p-8 w-96 text-center">
        <div id="title" style="font-size: 18px; font-weight: bold; margin-bottom: 20px;    ">Register Page</div>
         <div class="icon" 
            style=" width: 50px;             
                    height: 50px;             
                    background-color: #f0f0f0;             
                    border-radius: 8px;             
                    margin: 0 auto 20px;             
                    display: flex;             
                    align-items: center;             
                    justify-content: center;">             
            <div class="computer-icon">💻</div>         
        </div> 
        <form method="POST" action="{{ route('register') }}">
    @csrf
    <div style="margin-bottom: 15px; text-align: left;">
        <label for="email" style="display: block; margin-bottom: 5px; font-size: 14px;">Email</label>
        <input type="email" id="email" required placeholder="Email Address" name="email"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="email-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>                          

    <div style="margin-bottom: 15px; text-align: left;">
        <label for="password" style="display: block; margin-bottom: 5px; font-size: 14px;">Password</label>
        <input type="password" id="password" required placeholder="Password" name="password"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="password-requirements" 
            style="background-color: #f7f7f7; border-radius: 6px; padding: 10px; margin-top: 5px; font-size: 12px; text-align: left;">
            <div  id="length" style="margin-bottom: 5px; ">● Minimum 9 characters</div>
            <div  id="uppercase" style="margin-bottom: 5px;">● At least 1 uppercase letter</div>
            <div  id="special" style="margin-bottom: 5px;">● At least 1 special character (@, #, $, !,$,%,etc)</div>
            <div  id="numbers" style="margin-bottom: 5px;">● At least 2 numbers</div>
        </div>
        <div  id="password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>                          

    <div style="margin-bottom: 15px; text-align: left;">
        <label for="confirm-password" style="display: block; margin-bottom: 5px; font-size: 14px;">Confirm Password</label>
        <input type="password" id="confirm-password" required placeholder="Confirm Password" name="confirm-password"
            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background-color: #f7f7f7;">
        <div id="confirm-password-error" style="color: #ff3860; font-size: 12px; height: 20px; margin-top: 5px;"></div>
    </div>           

    <button type="submit" id="register-btn" style=" background-color: #e6e6e6;color: #661414;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;">Register Account </button>
    <button type="button" id="login-btn" style="background-color: #e6e6e6;color: #333;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;margin-top: 10px;margin-bottom: 10px;"  onclick="location.href='{{ route('login') }}'">Go to Login Page</button>
           
</form>
  
    </div>
</div>

<script>
   document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const registerBtn = document.getElementById('register-btn');

    const emailError = document.getElementById('email-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;

    function validateEmail() {
        const isValid = emailRegex.test(emailInput.value);
        emailError.textContent = isValid ? "" : "Please enter a valid email address";
        return isValid;
    }

    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
            } else {
                element.style.color = "#ff3860";
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        passwordError.textContent = isValid ? "" : "Password does not meet the requirements";
        return isValid;
    }

    function validateConfirmPassword() {
        const isValid = confirmPasswordInput.value === passwordInput.value;
        confirmPasswordError.textContent = isValid ? "" : "Passwords do not match";
        return isValid;
    }

    function checkFormValidity() {
        const isValid = validateEmail() && validatePassword() && validateConfirmPassword();
        // registerBtn.disabled = !isValid;
        // registerBtn.classList.toggle('cursor-not-allowed', !isValid);
        // registerBtn.classList.toggle('bg-blue-600', isValid);
        // registerBtn.classList.toggle('bg-gray-400', !isValid);
        if(isValid)
           
    }

    emailInput.addEventListener('input', checkFormValidity);
    passwordInput.addEventListener('input', () => {
        validatePassword();
        checkFormValidity();
    });
    confirmPasswordInput.addEventListener('input', checkFormValidity);
});
</script>
@endsection --}}