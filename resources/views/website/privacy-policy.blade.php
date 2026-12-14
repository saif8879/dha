{{-- Every statement here describes what the product does today. Update this page when a provider or a retention period changes. --}}
@php
    $graceDays = max(1, (int) config('privacy.deletion_grace_days', 30));
    $exportDays = max(1, (int) config('privacy.export_link_days', 7));
@endphp
<x-website-page title="Privacy policy" description="What personal data Dhanode collects, why, who receives it and how to get or delete it." :updated="config('company.legal_updated_on')">
    <p>This policy explains how {{ config('company.name') }} (“Dhanode”, “we”) handles personal data on our website, in our web panel and in our mobile app.</p>

    <h2>Two kinds of data</h2>
    <ul>
        <li><strong>Your own data</strong>, when you visit our website, ask for a demo or have a Dhanode account. We decide how this data is used.</li>
        <li><strong>Your customers’ data</strong>, which a business stores in Dhanode, such as leads and chats. The business decides how it is used. We handle it only to run the service for that business. If you are a customer of such a business, please contact that business first.</li>
    </ul>

    <h2>Data we collect</h2>
    <ul>
        <li><strong>Account:</strong> name, email, mobile number, role and sign-in history with device and IP address.</li>
        <li><strong>Demo request:</strong> name, business name, mobile number and industry.</li>
        <li><strong>Business:</strong> business profile, branches, team members, products, prices and the answers and files you give to train the AI.</li>
        <li><strong>Leads and customers:</strong> names, contact details, enquiries, notes, follow-ups, feedback and WhatsApp messages with their media.</li>
        <li><strong>Connected accounts:</strong> the access details of the WhatsApp, Meta and social accounts you choose to connect.</li>
        <li><strong>Payments:</strong> orders, amounts and payment references. Card and bank details are entered with the payment provider and do not reach us.</li>
        <li><strong>AI use:</strong> prompts, generated text, images and videos, and the credits used.</li>
    </ul>
    <p>The mobile app asks for the microphone when you record a voice answer, and can use the fingerprint or face unlock of your phone. The fingerprint or face data stays on your phone.</p>

    <h2>Why we use it</h2>
    <ul>
        <li>To create your account, sign you in and keep the service secure.</li>
        <li>To capture leads, send and receive messages and prepare AI replies for your business.</li>
        <li>To take payments, keep tax records and give support.</li>
        <li>To contact you about the demo or the service you asked for.</li>
    </ul>
    <p>We do not sell personal data.</p>

    <h2>Who receives it</h2>
    <p>We share only what each service needs to do its work:</p>
    <ul>
        <li><strong>Meta</strong> (WhatsApp, Facebook, Instagram) and our WhatsApp messaging providers, for messages, leads and ads.</li>
        <li><strong>AI providers</strong>, such as Google, OpenAI and xAI, for replies, summaries, images and videos. They receive the message or prompt and the business information needed for the answer.</li>
        <li><strong>SMS, email and calling providers</strong>, for one-time codes, notices and calls.</li>
        <li><strong>Razorpay or Instamojo</strong>, for online payments.</li>
        <li><strong>Hosting providers</strong>, which store the data for us.</li>
        <li><strong>Authorities</strong>, when the law requires it.</li>
    </ul>
    <p>Some of these companies may process data outside India.</p>

    <h2>Cookies and the Meta Pixel</h2>
    <p>We use cookies that are needed to keep you signed in and to protect forms. Our public website also uses the Meta Pixel, which tells Meta that a page was visited so that we can measure our ads. You can block it in your browser or in your Facebook ad settings.</p>

    <h2>How long we keep it</h2>
    <p>We keep data while the account is active. When you ask us to delete your account, nothing is erased for {{ $graceDays }} days and you can cancel during that time. After that:</p>
    <ul>
        <li>your personal details are removed and the account is closed for good;</li>
        <li>a business that you own is deleted with its leads, customers, chats, files and AI content;</li>
        <li>orders, payments, invoices and credit entries are kept for tax law, without your name, email or phone number;</li>
        <li>security logs are kept without copies of your personal details.</li>
    </ul>

    <h2>Your choices and rights</h2>
    <ul>
        <li><strong>Get a copy:</strong> open Privacy &amp; Your Data in your account and ask for an export. The file can be downloaded for {{ $exportDays }} days.</li>
        <li><strong>Correct it:</strong> change your profile and business details at any time.</li>
        <li><strong>Delete it:</strong> use the <a href="{{ route('website.account-deletion-request') }}">account deletion page</a>.</li>
        <li><strong>Withdraw consent or complain:</strong> write to us at the address below.</li>
    </ul>

    <h2>Security</h2>
    <p>Each business sees only its own data. People sign in with one-time codes, the owner decides what each team member can open, and important changes are recorded. No online service can promise complete security. If a breach affects your data, we will inform you and the authorities as the law requires.</p>

    <h2>Children</h2>
    <p>Dhanode is made for businesses and is not meant for people under 18.</p>

    <h2>Changes</h2>
    <p>When we change this policy, we publish the new text here with a new date.</p>

    <h2>Contact for privacy questions and complaints</h2>
    @include('website._contact')
</x-website-page>
