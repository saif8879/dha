{{-- "Continue with Google" for sign-in and sign-up. A new account is created straight away, so the button
     carries the same confirmation as the sign-up checkbox (GoogleSignIn records it as google_oauth). --}}
@if(\App\Services\Auth\GoogleOAuth::configured('login'))
    <a href="{{ route('google.redirect', absolute: false) }}" class="entry-google" aria-describedby="google-consent">
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 48 48">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.52-4.18 7.09-10.36 7.09-17.65Z"/>
            <path fill="#FBBC05" d="M10.54 28.59a14.45 14.45 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56Z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.8l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
        </svg>
        Continue with Google
    </a>
    <p class="entry-google-note" id="google-consent">New to Dhanode? Continuing with Google creates your account. By continuing, you confirm you are 18 or older and agree to the <a href="{{ route('website.terms') }}" target="_blank" rel="noopener">Terms of Service</a>, <a href="{{ route('website.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a> and <a href="{{ route('website.acceptable-use') }}" target="_blank" rel="noopener">Acceptable Use Policy</a>.</p>
@endif
