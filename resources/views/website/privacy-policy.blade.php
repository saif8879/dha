{{-- Text of the company's Privacy Policy, version 1.0 (config/legal.php), plus the Google data section Google requires for its API review.
     Every statement here describes what the product does today. Update this page when a provider or a retention period changes. --}}
@php
    $graceDays = max(1, (int) config('privacy.deletion_grace_days', 30));
    $exportDays = max(1, (int) config('privacy.export_link_days', 7));
@endphp
<x-website-page title="Privacy Policy" description="How Dhanode collects, uses, shares and protects personal data, and the rights you have over it." lede="How Dhanode collects, uses, shares and protects personal data, and the rights you have over it." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>This policy is written for the Digital Personal Data Protection Act, 2023, the DPDP Rules, 2025, and the Information Technology Act, 2000 and its rules. If anything here is unclear, write to our Grievance Officer. Details are in <a href="#contact">Section 13</a>.</p>
    </div>

    <div class="simple">
        <strong>In simple words: we use your data only to run Dhanode for you, and we never sell it.</strong>
        <ul>
            <li>We collect what we need to give you the service: your account details, your business details, your leads and chats, and payment records.</li>
            <li>A business that uses Dhanode owns its customers’ data. We only process it on that business’s instructions.</li>
            <li>We share data only with the companies that help us run the service, such as Meta for WhatsApp, AI providers for replies and images, and payment and hosting providers.</li>
            <li>You can see, correct, export or delete your data. If you ask us to delete your account, we wait {{ $graceDays }} days in case you change your mind, then delete it.</li>
            <li>Dhanode is for businesses and for people aged 18 or over.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="who">1. Who we are and what this policy covers</h2>
    <p>{{ config('company.name') }} (“Dhanode”, “we”, “us”) runs the Dhanode website, web panel and mobile app. We are based in {{ config('company.address') }}.</p>
    <p>Dhanode handles personal data in two different roles. Which role applies depends on whose data it is:</p>
    <div class="table"><table>
        <thead><tr><th>Whose data</th><th>Examples</th><th>Our role</th></tr></thead>
        <tbody>
            <tr><td>Your own data</td><td>You visit our website, ask for a demo, create an account or join a business as a team member.</td><td>We decide how this data is used. Under the DPDP Act we are the Data Fiduciary.</td></tr>
            <tr><td>Your customers’ data</td><td>The leads, chats, contacts and files a business stores in Dhanode.</td><td>The business decides how it is used. We process it only to run the service for that business, as its Data Processor.</td></tr>
        </tbody>
    </table></div>
    <p>If you are a customer of a business that uses Dhanode, please contact that business first about your data. We will help the business answer you.</p>

    <h2 id="collect">2. Data we collect</h2>
    <div class="table"><table>
        <thead><tr><th>Type of data</th><th>What it includes</th><th>Where it comes from</th></tr></thead>
        <tbody>
            <tr><td>Account</td><td>Name, email, mobile number, role, sign-in history, device details and IP address</td><td>You</td></tr>
            <tr><td>Website visit</td><td>IP address and estimated country for pricing</td><td>Your network and our IP geolocation providers</td></tr>
            <tr><td>Demo request</td><td>Name, business name, mobile number and industry</td><td>You</td></tr>
            <tr><td>Business</td><td>Business profile, branches, team members, products, prices, and the answers and files you give to train the AI</td><td>You and your team</td></tr>
            <tr><td>Leads and customers</td><td>Names, phone numbers, enquiries, notes, follow-ups, and WhatsApp, Instagram and Messenger messages with their media</td><td>Your connected channels, forms, imports and your team</td></tr>
            <tr><td>Connected accounts</td><td>Access tokens and IDs for the WhatsApp, Meta and social accounts you choose to connect</td><td>The connected platform, after you approve</td></tr>
            <tr><td>Payments</td><td>Plan, amounts, invoices, GST details and payment references. Card, UPI and bank details are entered with the payment gateway and do not reach us.</td><td>You and our payment gateway</td></tr>
            <tr><td>AI use</td><td>Prompts, AI replies, summaries, generated images and videos, and the credits used</td><td>Your use of the service</td></tr>
            <tr><td>Device and security</td><td>Sign-in codes, device type, app version, error logs and the activity log of your account</td><td>Your device and our systems</td></tr>
        </tbody>
    </table></div>
    <p>The mobile app asks for microphone access only when you record a voice answer. If you turn on fingerprint or face unlock, that check happens on your phone and the biometric data never reaches us.</p>

    <h2 id="why">3. Why we use it</h2>
    <div class="table"><table>
        <thead><tr><th>Purpose</th><th>Data used</th></tr></thead>
        <tbody>
            <tr><td>Create your account, sign you in and keep it secure</td><td>Account, device and security data</td></tr>
            <tr><td>Capture leads, send and receive messages, and prepare AI replies for your business</td><td>Business, leads, connected accounts, AI use</td></tr>
            <tr><td>Generate images, videos and captions you ask for, and post them where you choose</td><td>Business, AI use, connected accounts</td></tr>
            <tr><td>Take payments, issue invoices and keep tax records</td><td>Payments, account</td></tr>
            <tr><td>Display prices in the currency for your location</td><td>Estimated country</td></tr>
            <tr><td>Reply to your demo request and give support</td><td>Demo request, account</td></tr>
            <tr><td>Find and stop fraud, spam and misuse</td><td>Account, device and security data</td></tr>
            <tr><td>Follow the law and answer lawful requests from authorities</td><td>Only what the request needs</td></tr>
        </tbody>
    </table></div>
    <p>We use your data with your consent, or for a purpose for which you gave us the data yourself, or where the law requires us to. We do not sell personal data and we do not rent it to anyone.</p>
    <p>We may send you messages about your account, billing and security. We send marketing messages only if you agreed, and every marketing message tells you how to stop them.</p>

    <h2 id="customers">4. Your customers’ data</h2>
    <p>When a business stores its leads and customers in Dhanode:</p>
    <ul>
        <li>The business is responsible for having the right, and where needed the consent, to store these details and to message the people.</li>
        <li>We use this data only to run the service for that business. We do not use it to contact those people for our own purposes.</li>
        <li>Other businesses on Dhanode cannot see it.</li>
        <li>If the business closes its account, the data is deleted as described in <a href="#retention">Section 7</a>.</li>
    </ul>

    <h2 id="recipients">5. Who receives your data</h2>
    <p>We share only what each provider needs to do its job, and we expect each one to protect it.</p>
    <div class="table"><table>
        <thead><tr><th>Who</th><th>Why</th></tr></thead>
        <tbody>
            <tr><td>Meta (WhatsApp, Facebook, Instagram, Messenger) and our WhatsApp messaging partners</td><td>To send and receive messages, capture leads and run ads you ask for</td></tr>
            <tr><td>AI model providers, currently Google, OpenAI, xAI, MiniMax and ByteDance (Seedance), and APIMart, which passes image and video requests to the model makers you choose, such as Kling</td><td>To write replies and summaries and to create images and videos. They receive the message or prompt and the business details needed for that answer.</td></tr>
            <tr><td>SMS and email providers</td><td>To send one-time codes, alerts and notices</td></tr>
            <tr><td>Our payment gateway, currently Razorpay</td><td>To take payments. Card, UPI and bank details stay with the gateway.</td></tr>
            <tr><td>Hosting and security providers, including DigitalOcean and Cloudflare</td><td>To store the service and protect it from attacks</td></tr>
            <tr><td>Cloudflare and ipapi.co</td><td>To estimate your country from your IP address for pricing</td></tr>
            <tr><td>Government bodies and courts</td><td>Only when the law requires it</td></tr>
        </tbody>
    </table></div>
    <p>Our main servers are in India. Some of the providers above may process data outside India. Where they do, we use them only as the law allows.</p>

    <h3 id="google-data">How we use Google data</h3>
    <p>You choose which Google features to use. Google shows the permissions each feature requests. We do not receive your Google password.</p>
    <ul>
        <li><strong>Sign in with Google.</strong> We use your Google account identifier and verified email address to match you to your Dhanode account. Dhanode may also ask for a one-time code.</li>
        <li><strong>Google Sheets.</strong> Read-only access covers spreadsheets you can view. We read headings and rows from the spreadsheet and tab you specify. You map columns to contact fields and can run or schedule imports into your business CRM. We do not edit the sheet.</li>
        <li><strong>Google Calendar and Meet.</strong> The permission lets us view, create, change and delete events on calendars you own. To offer demo times, we check the host’s primary calendar for conflicts using event times, status and availability. Visitors see available slots. When a visitor confirms a booking, we save the booking details and send the time and attendee details to Google to create the event, Meet link and invitation.</li>
        <li><strong>Visitor reminders.</strong> A visitor can separately authorize a private ten-minute follow-up reminder on their own Google Calendar. This creates an event without inviting the demo host or other guests.</li>
        @if(config('google.ads_enabled'))
            <li><strong>Google Ads.</strong> We use account and manager IDs to identify the customer account you select. We read campaign performance for reports and lead form responses for CRM imports. Authorized users can pause or resume campaigns from Dhanode.</li>
        @else
            <li><strong>Google Ads.</strong> This integration is paused. If you previously connected Google Ads, your saved connection, import settings, campaign reports and imported leads remain subject to the retention rules in Section 7. You can still disconnect your account in Google imports.</li>
        @endif
        <li><strong>YouTube.</strong> We use YouTube API Services to read your channel name and ID so you can see the upload destination. When you confirm an upload, we send your selected video, title, description, audience, visibility, disclosure settings and any scheduled publication time to YouTube. We keep the channel details, upload status and returned video ID so you can track and open the upload.</li>
    </ul>
    <p><strong>Storage and sharing.</strong> We encrypt stored Google connection tokens. Authorized members of your business can see imported records according to their roles. Our service providers process the information needed to host these records or carry out actions you enable, such as sending a WhatsApp follow-up to a contact who opted in. Google handles the requests described above under its <a href="https://policies.google.com/privacy">Privacy Policy</a>. Our use and transfer of information received from Google APIs is subject to the <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>, including its Limited Use requirements.</p>
    <p><strong>Revoke access or delete data.</strong> Disconnect a linked service in its Dhanode settings or remove Dhanode from your <a href="https://myaccount.google.com/connections">Google Account connections</a> to revoke access. Disconnecting does not erase past imports or bookings. We keep those records under the retention rules in Section 7. To request deletion, contact the business that holds your record or use the contact in Section 13 for data Dhanode controls. You can remove existing events in Google Calendar and uploaded videos in YouTube.</p>

    <h2 id="ai">6. AI features</h2>
    <ul>
        <li>AI replies, images and videos are created by the AI providers named in Section 5.</li>
        <li>We send them only what is needed for the result you asked for.</li>
        <li>AI can make mistakes. You can see and edit what the AI is trained on at any time in the AI Training section of your account.</li>
    </ul>

    <h2 id="retention">7. How long we keep data</h2>
    <div class="table"><table>
        <thead><tr><th>Data</th><th>How long</th></tr></thead>
        <tbody>
            <tr><td>Account, business, leads and chats</td><td>While your account is active</td></tr>
            <tr><td>After you ask for account deletion</td><td>Nothing is changed for {{ $graceDays }} days, and you can cancel the request in that time. After {{ $graceDays }} days we delete your personal details and your business data, including leads, chats, files and AI content.</td></tr>
            <tr><td>Invoices, payments and credit records</td><td>As long as tax and accounting laws require. We remove your name, email and phone number from these records where the law allows.</td></tr>
            <tr><td>Security and activity logs</td><td>Only as long as needed for security and the law</td></tr>
            <tr><td>Data export file</td><td>You can download it for {{ $exportDays }} days, then it is removed</td></tr>
        </tbody>
    </table></div>

    <h2 id="security">8. How we protect data</h2>
    <ul>
        <li>Each business can see only its own data.</li>
        <li>Sign-in uses one-time codes. You can also add an authenticator app.</li>
        <li>The account owner decides what each team member can open. Important changes are recorded in an activity log.</li>
        <li>Data travels over encrypted connections.</li>
    </ul>
    <p>No online service can promise complete security. If a personal data breach affects you, we will tell you and the Data Protection Board of India as the law requires.</p>

    <h2 id="rights">9. Your rights</h2>
    <div class="table"><table>
        <thead><tr><th>Right</th><th>How to use it</th></tr></thead>
        <tbody>
            <tr><td>See your data and how it is used</td><td>Open Privacy &amp; Your Data in your account and request an export, or write to us</td></tr>
            <tr><td>Correct or update it</td><td>Edit your profile and business details at any time, or write to us</td></tr>
            <tr><td>Delete it</td><td>Use the <a href="{{ route('website.account-deletion-request') }}">account deletion option</a> in the app, or write to us</td></tr>
            <tr><td>Withdraw your consent</td><td>Write to us. It is as easy as giving it. Withdrawing does not undo what was done before.</td></tr>
            <tr><td>Nominate a person</td><td>Tell us who may use your rights if you die or cannot act yourself</td></tr>
            <tr><td>Complain</td><td>Write to our Grievance Officer (Section 13). If you are not satisfied with our answer, you can complain to the Data Protection Board of India.</td></tr>
        </tbody>
    </table></div>
    <p>We may ask you to confirm your identity before we act on a request.</p>

    <h2 id="children">10. Children</h2>
    <p>Dhanode is made for businesses and is not meant for anyone under 18. We do not knowingly collect data from children. If you think a child has given us data, write to us and we will delete it.</p>

    <h2 id="cookies">11. Cookies</h2>
    <p>Our website uses a few cookies to keep you signed in, protect forms and, with your permission, measure our ads with the Meta Pixel. The <a href="{{ route('website.cookies') }}">Cookie Policy</a> explains each one and how to control them.</p>

    <h2 id="changes">12. Changes to this policy</h2>
    <p>When we change this policy, we publish the new version on this page with a new date. If a change is important, we will also tell you by email or in the app.</p>

    <h2 id="contact">13. Contact and Grievance Officer</h2>
    <p>For any question, request or complaint about your personal data, contact our Grievance Officer:</p>
    @include('website._grievance-officer')
    <p>We acknowledge complaints within 24 hours and aim to resolve them within 15 days. The <a href="{{ route('website.grievance') }}">Grievance Redressal Policy</a> explains the full process.</p>
</x-website-page>
