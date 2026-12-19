{{-- "Return to Dhanode" after a sign-in started in the app. The address is an Android App Link to the
     integration screen; without the app it opens the same page on the website. --}}
@if (! empty($appReturn))
    <p style="margin:20px 0 4px">
        <a href="{{ $appReturn }}" style="display:inline-block;padding:12px 22px;border-radius:10px;background:#1769f5;color:#fff;font-weight:600;text-decoration:none">Return to Dhanode</a>
    </p>
@endif
