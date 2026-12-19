{{-- Text of the company's Grievance Redressal Policy, version 1.0 (config/legal.php). --}}
@php($officer = config('legal.grievance_officer'))
<x-website-page title="Grievance Redressal Policy" description="How to raise a complaint with Dhanode, who handles it, and how fast you will get an answer." lede="How to raise a complaint with Dhanode, who handles it, and how fast you will get an answer." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>Indian law requires us to name a Grievance Officer and answer complaints within fixed times. This page tells you exactly how to reach that officer and what happens after you complain.</p>
    </div>

    <div class="simple">
        <strong>In simple words: tell us what went wrong. We reply within 24 hours and resolve it within 15 days.</strong>
        <ul>
            <li>Email, call, or raise a support ticket in the app.</li>
            <li>We acknowledge your complaint within 24 hours and resolve it within 15 days.</li>
            <li>Complaints about intimate or morphed images of a person are acted on within 24 hours.</li>
            <li>If you are not satisfied, you can go to the authorities named in Section 6.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="officer">1. Grievance Officer</h2>
    <p>This policy follows the Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021, the Consumer Protection (E-Commerce) Rules, 2020, and the Digital Personal Data Protection Act, 2023.</p>
    @include('website._grievance-officer')

    <h2 id="topics">2. What you can complain about</h2>
    <ul>
        <li>The service, your account, plans, billing, credits or refunds</li>
        <li>Your personal data and privacy</li>
        <li>Content on Dhanode that you believe is illegal, harmful or infringes your rights</li>
        <li>A decision we made about your content or account</li>
        <li>Any breach of our terms or policies</li>
    </ul>

    <h2 id="how">3. How to complain</h2>
    <div class="table"><table>
        <thead><tr><th>Channel</th><th>How</th></tr></thead>
        <tbody>
            <tr><td>Email</td><td>Write to <!--email_off--><a href="mailto:{{ $officer['email'] }}">{{ $officer['email'] }}</a><!--/email_off-->. This is the fastest way.</td></tr>
            <tr><td>Phone</td><td>Call <a href="tel:{{ str_replace(' ', '', $officer['phone']) }}">{{ $officer['phone'] }}</a> on working days.</td></tr>
            <tr><td>In the app</td><td>Signed-in users can open Help &amp; Support and raise a ticket.</td></tr>
        </tbody>
    </table></div>
    <p>Please include your name, registered mobile number or email, what happened, the date, and any screenshots, links or invoice numbers. If someone complains on your behalf, they need your written permission.</p>

    <h2 id="timelines">4. Timelines</h2>
    <div class="table"><table>
        <thead><tr><th>Type of complaint</th><th>We acknowledge</th><th>We resolve</th></tr></thead>
        <tbody>
            <tr><td>All complaints</td><td>Within 24 hours</td><td>Within 15 days</td></tr>
            <tr><td>Content showing a person in a sexual act, nudity, or a morphed image of them</td><td>Within 24 hours</td><td>We remove or block it within 24 hours</td></tr>
            <tr><td>Requests to remove content that breaks the content rules in our <a href="{{ route('website.acceptable-use') }}">Acceptable Use Policy</a></td><td>Within 24 hours</td><td>We act as fast as possible, and within 72 hours</td></tr>
            <tr><td>Copyright notices</td><td>Within 24 hours</td><td>As the <a href="{{ route('website.copyright') }}">Copyright and Content Takedown Policy</a> describes</td></tr>
            <tr><td>Refund requests</td><td>Within 48 hours</td><td>A decision within 7 working days</td></tr>
        </tbody>
    </table></div>
    <p>If we need more information from you, the time stops until you reply. We will always tell you the outcome and the reason for it.</p>

    <h2 id="end-customers">5. Customers of businesses on Dhanode</h2>
    <p>If a business that uses Dhanode messaged you or stores your details, please contact that business first, because it decides how your data is used. You can also write to us. We will pass your complaint to the business, and we will act ourselves if the business breaks our policies.</p>

    <h2 id="next">6. If you are not satisfied</h2>
    <div class="table"><table>
        <thead><tr><th>Topic</th><th>Where to go next</th></tr></thead>
        <tbody>
            <tr><td>Content decisions under the IT Rules</td><td>Grievance Appellate Committee at <a href="https://www.gac.gov.in">www.gac.gov.in</a>, within 30 days of our decision, or if we do not reply in time</td></tr>
            <tr><td>Personal data</td><td>Data Protection Board of India, after you have used this process</td></tr>
            <tr><td>Consumer matters</td><td>National Consumer Helpline: call 1915 or 1800-11-4000, or visit <a href="https://consumerhelpline.gov.in">consumerhelpline.gov.in</a>. You can also approach the consumer commission.</td></tr>
        </tbody>
    </table></div>
</x-website-page>
