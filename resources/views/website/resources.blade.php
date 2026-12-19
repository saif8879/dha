{{-- /resources: the website's help page. Only real pages and steps are listed here; add a guide once it is written. --}}
@php
    $trialDays = \App\Services\Billing\MonthlyBundle::trialDays();
    $phone = config('company.phone');
    $email = config('company.email');
@endphp
<x-website-page title="Help and resources" description="How Dhanode works, a simple set-up guide, answers to common questions, how to get help, and our policies." lede="How Dhanode works, how to set it up, answers to common questions, how to reach us, and our policies. All in one place.">
    <h2 id="start">Learn how Dhanode works</h2>
    <ul>
        <li><a href="/#how">How it works</a>: how a lead is caught, answered by AI, handed to your team and followed up.</li>
        <li><a href="/#product">Product tour</a>: real screens of the inbox, pipeline, leads and reports, shown with sample data.</li>
        <li><a href="/#features">Features</a>: AI replies, CRM, follow-ups, campaigns, social posting and reports.</li>
        <li><a href="/#industries">Industries</a>: how real estate, clinics, spas, coaching, shops and agencies use Dhanode.</li>
        <li><a href="/pricing">Packages and prices</a>: Launch, Grow, Scale and Empire, and the credit price of every AI action.</li>
    </ul>
    <div class="simple">
        <strong>See it on leads like yours</strong>
        <p><a href="/#demo">Book a free demo</a> and we will show you Dhanode working for your business, or <a href="/admin/registration-onboarding/registration-start?plan=trial">start a free {{ $trialDays }}-day trial</a>.</p>
    </div>

    <h2 id="set-up">Set up Dhanode in six steps</h2>
    <p>A simple order to follow in your first week. Each step is in the app's menu after you sign in.</p>
    <ol>
        <li><strong>Add your business.</strong> Sign up, then add your business name and your branches.</li>
        <li><strong>Connect your WhatsApp number.</strong> Customer chats then come into one shared inbox.</li>
        <li><strong>Train your AI.</strong> Answer questions about your products, prices and policies. The AI talks to customers only after its training reaches 100%.</li>
        <li><strong>Connect where your leads come from.</strong> For example Meta lead ads, Google Ads lead forms, your website forms, IndiaMART or Justdial, so every lead lands in your CRM.</li>
        <li><strong>Add your team.</strong> Invite each person and give them a role, so they open only the parts they need.</li>
        <li><strong>Choose a package.</strong> Open Billing to start your free trial or pick Launch, Grow or Scale.</li>
    </ol>

    <h2 id="questions">Common questions</h2>
    <ul>
        <li><a href="/#faq">Questions about Dhanode</a>: what it does, how the AI is trained, languages, team access and data safety.</li>
        <li><a href="/pricing#pricing-faq">Questions about prices and credits</a>: what credits are, unused credits, top-ups, dollar prices and add-ons.</li>
    </ul>

    <h2 id="help">Get help</h2>
    <ul>
        <li><strong>Already a customer?</strong> <a href="/support">Sign in and open Support</a> to create a ticket. You can follow the answer there.</li>
        <li><strong>Questions before you buy?</strong> <a href="{{ route('website.contact-us') }}">Send us a message</a> or <a href="/#demo">book a free demo</a>.</li>
        <li><strong>Call or write to us:</strong> <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a> or <!--email_off--><a href="mailto:{{ $email }}">{{ $email }}</a><!--/email_off-->.</li>
        <li><strong>Not happy with an answer?</strong> The <a href="{{ route('website.grievance') }}">Grievance Redressal Policy</a> explains how to complain and how fast we reply.</li>
    </ul>

    <h2 id="your-data">Your account and data</h2>
    <ul>
        <li><a href="{{ route('website.privacy') }}">How we handle your data</a> (Privacy Policy).</li>
        <li><a href="{{ route('website.account-deletion-request') }}">Ask us to delete your account</a>.</li>
    </ul>
    <p><button type="button" class="btn-prefs" data-cookie-preferences>Change cookie choices</button></p>

    <h2 id="policies">Our policies</h2>
    <ul>
        @foreach (config('legal.policies') as $route => $name)
            <li><a href="{{ route($route) }}">{{ $name }}</a></li>
        @endforeach
    </ul>
</x-website-page>
