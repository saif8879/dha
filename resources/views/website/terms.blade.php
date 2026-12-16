<x-website-page title="Terms of service" description="The rules for using Dhanode." :updated="config('company.legal_updated_on')">
    <p>These terms are an agreement between you and {{ config('company.name') }} (“Dhanode”, “we”). They apply when you use our website, web panel or mobile app. If you use Dhanode for a business, you confirm that you may accept these terms for it.</p>

    <h2>The service</h2>
    <p>Dhanode helps businesses capture leads, answer customers with trained AI, manage follow-ups and create marketing content. Some features depend on your plan, on accounts that you connect and on other companies, such as Meta. Features marked “Coming soon” are not part of the service yet.</p>

    <h2>YouTube publishing</h2>
    <p>By using Dhanode’s YouTube publishing feature, you agree to be bound by the <a href="https://www.youtube.com/t/terms">YouTube Terms of Service</a>. Our <a href="{{ route('website.privacy') }}#google-data">privacy policy</a> explains how we use Google data and how to revoke access.</p>

    <h2>Your account</h2>
    <ul>
        <li>Give correct details and keep them up to date. You must be at least 18 years old.</li>
        <li>Keep your one-time codes private. You are responsible for what your team does in your business.</li>
        <li>Tell us at once if you think that someone else is using your account.</li>
    </ul>

    <h2>Your data and your customers</h2>
    <p>Your data stays yours. You allow us to store and process it to run the service, as our <a href="{{ route('website.privacy') }}">privacy policy</a> explains. You must have the right and, where needed, the consent to store people’s details and to message or call them.</p>

    <h2>What is not allowed</h2>
    <ul>
        <li>Spam, or messages and calls to people who did not agree to them.</li>
        <li>Illegal, misleading, hateful or sexual content, or content that copies someone else’s work or identity.</li>
        <li>Breaking the rules of WhatsApp, Meta or another connected service.</li>
        <li>Trying to open another business’s data, to disturb the service or to get around its limits.</li>
    </ul>

    <h2>AI results</h2>
    <p>AI can make mistakes. Check important replies, prices, offers and generated images or videos before you rely on them. You are responsible for what your business sends or publishes.</p>

    <h2>Plans, credits and payments</h2>
    <ul>
        <li>The price, the period and the included credits are shown before you pay.</li>
        <li>Some actions, such as AI images and bulk campaigns, use credits. Credits have no cash value and can be used only in Dhanode.</li>
        <li>If you think that a charge is wrong, write to us with the order number and we will check it.</li>
    </ul>

    <h2>Stopping the service</h2>
    <p>You can stop using Dhanode and ask for <a href="{{ route('website.account-deletion-request') }}">account deletion</a> at any time. We may suspend an account that breaks these terms, puts others at risk or is not paid.</p>

    <h2>Responsibility</h2>
    <p>We work to keep Dhanode available and correct, but we cannot promise that it is always free of interruptions or errors, or that it brings a certain number of leads or sales. As far as the law allows, we are not liable for indirect losses, such as lost profit, or for problems caused by connected services. Nothing in these terms limits rights that the law does not allow us to limit.</p>

    <h2>Changes and law</h2>
    <p>When we change these terms, we publish the new text here with a new date. Indian law applies. Disputes go to the courts in Pune, Maharashtra.</p>

    <h2>Contact</h2>
    @include('website._contact')
</x-website-page>
