{{-- Shown at the address of a file blocked under the Copyright and Content Takedown Policy (HTTP 451). --}}
<x-website-page title="Content blocked" description="This content has been blocked after a legal notice.">
    <p>This content is not available. It was blocked after a copyright notice, a court order or a report of unlawful content, under our <a href="{{ route('website.copyright') }}">Copyright and Content Takedown Policy</a>.</p>
    <p>If this is your content and you have the right to use it, write to our Grievance Officer with your account details and proof of your right.</p>
    @include('website._grievance-officer')
</x-website-page>
