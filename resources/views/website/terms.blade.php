{{-- Text of the company's Terms of Service, version 1.0 (config/legal.php), plus the YouTube terms Google requires for YouTube publishing. --}}
<x-website-page title="Terms of Service" description="The agreement between you and Dhanode when you use our website, web panel and mobile app." lede="The agreement between you and Dhanode when you use our website, web panel and mobile app." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>By creating an account or using Dhanode, you agree to these terms. If you use Dhanode for a business, you confirm that you are allowed to accept them for that business. Please also read the <a href="{{ route('website.privacy') }}">Privacy Policy</a>, <a href="{{ route('website.acceptable-use') }}">Acceptable Use Policy</a> and <a href="{{ route('website.refunds') }}">Refund and Cancellation Policy</a>, which are part of these terms.</p>
    </div>

    <div class="simple">
        <strong>In simple words: use Dhanode fairly, pay for your plan, and we will run the service for you.</strong>
        <ul>
            <li>Dhanode helps your business capture leads, reply with trained AI, follow up and create marketing content.</li>
            <li>Your data stays yours. You are responsible for having permission to message the people you contact.</li>
            <li>AI can make mistakes. Check important replies, prices and creatives before you rely on them.</li>
            <li>Plans renew every month until you cancel. Credits have no cash value and work only inside Dhanode.</li>
            <li>Indian law applies, and disputes go to the courts in Pune.</li>
        </ul>
        <p>This is the short version. The full terms below are what apply.</p>
    </div>

    <h2 id="about">1. About these terms</h2>
    <p>These terms are an agreement between you and {{ config('company.name') }} (“Dhanode”, “we”, “us”), {{ config('company.address') }}. They apply to the Dhanode website, web panel and mobile app (together, the “service”).</p>
    <p>The following policies are part of these terms: the <a href="{{ route('website.privacy') }}">Privacy Policy</a>, <a href="{{ route('website.cookies') }}">Cookie Policy</a>, <a href="{{ route('website.acceptable-use') }}">Acceptable Use Policy</a>, <a href="{{ route('website.refunds') }}">Refund and Cancellation Policy</a>, <a href="{{ route('website.copyright') }}">Copyright and Content Takedown Policy</a>, and <a href="{{ route('website.grievance') }}">Grievance Redressal Policy</a>.</p>

    <h2 id="who">2. Who can use Dhanode</h2>
    <ul>
        <li>You must be at least 18 years old and able to enter a contract under Indian law.</li>
        <li>Dhanode is made for business use. If you sign up for a business, you confirm that you can accept these terms for it.</li>
        <li>You must give correct details and keep them up to date.</li>
    </ul>

    <h2 id="account">3. Your account and team</h2>
    <ul>
        <li>Keep your one-time codes private. Never share them, not even with someone who says they are from Dhanode.</li>
        <li>The account owner decides who joins the team and what each person can open. You are responsible for what your team does in your account.</li>
        <li>Tell us at once if you think someone else is using your account.</li>
    </ul>

    <h2 id="service">4. The service</h2>
    <p>Dhanode captures leads from your connected channels, replies with AI trained on your business, organises leads in a CRM, automates follow-ups and creates images and videos. Which features you get depends on your plan.</p>
    <ul>
        <li>Some features depend on other platforms, such as WhatsApp, Facebook and Instagram. Those platforms have their own rules, and they can change or limit their services at any time.</li>
        <li>Features marked “Coming soon” are not part of the service yet.</li>
        <li>We keep improving Dhanode, so features may change. If we remove a major feature you pay for, we will tell you in advance.</li>
    </ul>
    <h3 id="youtube">YouTube publishing</h3>
    <p>By using Dhanode’s YouTube publishing feature, you agree to be bound by the <a href="https://www.youtube.com/t/terms">YouTube Terms of Service</a>. Our <a href="{{ route('website.privacy') }}#google-data">Privacy Policy</a> explains how we use Google data and how to revoke access.</p>

    <h2 id="plans">5. Plans, credits and trial</h2>
    <div class="table"><table>
        <thead><tr><th>Topic</th><th>How it works</th></tr></thead>
        <tbody>
            <tr><td>Plans</td><td>Launch, Grow and Scale are bought online. Empire is offered only through a custom quote. The price, limits and included credits of each plan are shown before you pay.</td></tr>
            <tr><td>Currency</td><td>Customers in India pay in Indian rupees (INR). Customers outside India pay in US dollars (USD).</td></tr>
            <tr><td>Taxes</td><td>Prices are shown before GST and other taxes. Applicable taxes are added at checkout.</td></tr>
            <tr><td>Renewal</td><td>Plans renew every month until you cancel.</td></tr>
            <tr><td>Credits</td><td>AI replies and images use credits. Each plan includes a monthly credit allowance, and you can buy more. Included credits expire at renewal. Credits you buy carry forward.</td></tr>
            <tr><td>Credit value</td><td>Credits have no cash value. They cannot be transferred, sold or exchanged for money, and they work only inside Dhanode.</td></tr>
            <tr><td>Trial</td><td>A new account can get one free 14-day trial with 62.50 credits. One trial per business.</td></tr>
            <tr><td>Charges by others</td><td>Message charges from Meta and other platforms are separate and are shown separately.</td></tr>
        </tbody>
    </table></div>

    <h2 id="payments">6. Payments</h2>
    <ul>
        <li>Payments are made through our payment gateway. By paying, you also agree to the gateway’s terms.</li>
        <li>If a payment fails, we may pause paid features until it is cleared.</li>
        <li>If you think a charge is wrong, write to us within 7 days with the invoice or order number. The <a href="{{ route('website.refunds') }}">Refund and Cancellation Policy</a> explains refunds.</li>
    </ul>

    <h2 id="data">7. Your data and content</h2>
    <ul>
        <li>Everything you and your team put into Dhanode stays yours.</li>
        <li>You allow us to store, process and show it only to run the service for you, as the <a href="{{ route('website.privacy') }}">Privacy Policy</a> explains.</li>
        <li>You must have the right and, where needed, the consent to store people’s details and to message them.</li>
        <li>You are responsible for the content you upload and send, including product details, prices and offers.</li>
    </ul>

    <h2 id="ai">8. AI results</h2>
    <ul>
        <li>AI replies, images and videos are created by AI models and can contain mistakes.</li>
        <li>Check important replies, prices, offers and creatives before you send or publish them. You are responsible for what your business sends or publishes.</li>
        <li>The same prompt can give a different result each time, so sample images in our gallery may not repeat exactly.</li>
        <li>As between you and Dhanode, you may use the results you create for your business, subject to the law and to the terms of the AI provider.</li>
    </ul>

    <h2 id="fair-use">9. Fair use</h2>
    <p>You must follow the <a href="{{ route('website.acceptable-use') }}">Acceptable Use Policy</a>. In short: no spam, no messaging people who did not agree to it, no illegal or misleading content, and no attempts to break into the service or other businesses’ data.</p>

    <h2 id="our-rights">10. Our rights in Dhanode</h2>
    <p>Dhanode, its software, design, brand name and logo belong to us or our licensors. You get a limited, non-transferable right to use the service while your account is active. You may not copy, resell, reverse engineer or build a competing service from it, except where the law expressly allows.</p>

    <h2 id="closing">11. Suspension and closing an account</h2>
    <ul>
        <li>You can stop using Dhanode and ask to <a href="{{ route('website.account-deletion-request') }}">delete your account</a> at any time.</li>
        <li>We may suspend or close an account that breaks these terms, puts others at risk, or is not paid. Where we can, we will warn you first and give you a chance to fix the problem.</li>
        <li>After an account is closed, data is handled as the <a href="{{ route('website.privacy') }}">Privacy Policy</a> describes.</li>
    </ul>

    <h2 id="availability">12. Service availability</h2>
    <p>We work hard to keep Dhanode available and correct. But we cannot promise that it will always run without breaks or errors, or that it will bring you a certain number of leads or sales. We are not responsible for outages or changes in services run by others, such as Meta.</p>

    <h2 id="liability">13. Limits on our responsibility</h2>
    <p>As far as the law allows:</p>
    <ul>
        <li>We are not liable for indirect losses, such as lost profit, lost business or lost data that could have been backed up.</li>
        <li>Our total liability for any claim is limited to the amount you paid us in the 3 months before the claim.</li>
        <li>Nothing in these terms limits any right that the law does not allow us to limit.</li>
    </ul>

    <h2 id="indemnity">14. Your responsibility to us</h2>
    <p>If someone makes a claim against us because of content you uploaded or messages you sent in breach of these terms or the law, you agree to cover our reasonable losses and costs from that claim.</p>

    <h2 id="law">15. Law and disputes</h2>
    <p>These terms are governed by the laws of India. We will first try to settle any dispute by talking to you. If that fails, the courts in Pune, Maharashtra will have jurisdiction. This does not take away any right you have to approach a consumer forum.</p>

    <h2 id="changes">16. Changes and contact</h2>
    <p>When we change these terms, we publish the new version on this page with a new date. If the change is important, we will tell you by email or in the app before it applies to you. If you keep using Dhanode after that, the new terms apply.</p>
    @include('website._grievance-officer')
</x-website-page>
