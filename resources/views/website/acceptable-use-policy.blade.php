{{-- Text of the company's Acceptable Use Policy, version 1.0 (config/legal.php). --}}
<x-website-page title="Acceptable Use Policy" description="What you may and may not do with Dhanode, so that the service stays safe, legal and trusted." lede="What you may and may not do with Dhanode, so that the service stays safe, legal and trusted." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>Dhanode is built to help businesses talk to people who want to hear from them. It is not a spam tool. Breaking these rules can lead to removal of content, suspension or closing of your account, and where the law requires, a report to the authorities.</p>
    </div>

    <div class="simple">
        <strong>In simple words: message only people who agreed, tell the truth, and respect other people’s rights.</strong>
        <ul>
            <li>Message only people who gave you their number and agreed to hear from you. Stop when they ask you to.</li>
            <li>Follow the rules of WhatsApp, Meta and every platform you connect.</li>
            <li>Do not create or send anything illegal, false, sexual, hateful or copied.</li>
            <li>Do not use AI to fake a real person, a review or an endorsement.</li>
            <li>Do not try to break into Dhanode or another business’s data.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="messaging">1. Messaging rules</h2>
    <ul>
        <li>Message only people who gave you their number and agreed to receive messages from your business.</li>
        <li>Every marketing message must make it easy to stop receiving messages. Honour every opt-out at once.</li>
        <li>Do not buy, rent or scrape contact lists and upload them to Dhanode.</li>
        <li>Follow the WhatsApp Business Messaging Policy, Meta’s Commerce Policies and the rules of every platform you connect.</li>
        <li>For SMS, follow TRAI rules, including registered sender IDs and approved templates.</li>
        <li>Bulk campaigns are for your own customers and leads. They are not for cold mass messaging.</li>
    </ul>

    <h2 id="content">2. Content you must not create, store or send</h2>
    <p>This list follows the Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021. Do not use Dhanode for content that:</p>
    <ul>
        <li>belongs to someone else and you have no right to use it;</li>
        <li>is obscene or pornographic, or invades someone’s bodily privacy;</li>
        <li>sexually exploits or harms children in any way;</li>
        <li>is defamatory, harassing, or hateful on the basis of religion, caste, gender, race or ethnicity;</li>
        <li>infringes a copyright, trademark, patent or other right;</li>
        <li>is false or misleading, including fake offers, fake prices or fake urgency;</li>
        <li>pretends to be another person, business or government body;</li>
        <li>threatens the unity, security or sovereignty of India, public order, or relations with other countries;</li>
        <li>contains viruses or harmful code;</li>
        <li>promotes illegal betting, gambling, drugs, weapons or any other illegal goods or services;</li>
        <li>breaks any law in force in India.</li>
    </ul>

    <h2 id="ai">3. Using AI responsibly</h2>
    <ul>
        <li>Do not use AI images or videos to copy or imitate a real person’s face or voice without their written permission.</li>
        <li>AI brand ambassadors are fictional faces. Do not present them as real customers, doctors, experts or celebrities.</li>
        <li>Do not create fake reviews, testimonials, screenshots or endorsements.</li>
        <li>Do not upload other people’s logos, photos or designs as references unless you have the right to use them.</li>
        <li>Check AI replies about prices, medical, legal or financial matters before they go out.</li>
    </ul>

    <h2 id="service">4. Protecting the service</h2>
    <ul>
        <li>Do not try to open another business’s data, test our security without written permission, or get around plan limits.</li>
        <li>Do not copy, scrape, reverse engineer or overload the service.</li>
        <li>Do not share one-time codes or sell access to your account.</li>
        <li>Do not open several accounts to take more free trials or offers.</li>
        <li>Do not resell Dhanode without a written agreement with us.</li>
    </ul>

    <h2 id="breaches">5. What we do when rules are broken</h2>
    <div class="table"><table>
        <thead><tr><th>Step</th><th>What happens</th></tr></thead>
        <tbody>
            <tr><td>Warning</td><td>For a first or small breach, we tell you what to fix.</td></tr>
            <tr><td>Content removal</td><td>We remove or block the content or campaign.</td></tr>
            <tr><td>Suspension</td><td>We pause sending, AI features or the whole account.</td></tr>
            <tr><td>Account closure</td><td>For serious or repeated breaches, we close the account.</td></tr>
            <tr><td>Report</td><td>Where the law requires, we report to the authorities and keep records as the law asks.</td></tr>
        </tbody>
    </table></div>
    <p>For complaints about content showing a person in a sexual act, nudity or a morphed image, we act within 24 hours, as the IT Rules require.</p>

    <h2 id="report">6. Reporting misuse and appeals</h2>
    <p>To report misuse, or to appeal a decision we made about your account, write to our Grievance Officer. Tell us the account, the content and why you think the decision is wrong. The <a href="{{ route('website.grievance') }}">Grievance Redressal Policy</a> explains what happens next.</p>
    @include('website._grievance-officer')
</x-website-page>
