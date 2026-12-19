{{-- Text of the company's Copyright and Content Takedown Policy, version 1.0 (config/legal.php). --}}
@php($officer = config('legal.grievance_officer'))
<x-website-page title="Copyright and Content Takedown Policy" description="How rights owners can ask Dhanode to remove content, and how users can respond." lede="How rights owners can ask us to remove content, and how users can respond." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>This policy follows the Copyright Act, 1957 (Section 52(1)(c)), Rule 75 of the Copyright Rules, 2013, and the Information Technology Act, 2000 and its Intermediary Rules, 2021.</p>
    </div>

    <div class="simple">
        <strong>In simple words: upload only what you have the right to use. Owners can ask us to take content down.</strong>
        <ul>
            <li>Upload and create only content you own or have permission to use.</li>
            <li>If you own a copyright and find it misused on Dhanode, send us a notice with the details in Section 3.</li>
            <li>After a valid notice, we block the content within 36 hours and keep it blocked for 21 days, or longer if you bring a court order.</li>
            <li>Users who repeatedly break copyright lose their accounts.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="approach">1. Our approach</h2>
    <p>We respect the rights of creators and brand owners. Users may upload, generate and send only content they own or have permission to use. This includes images, videos, music, logos, product photos and text, and also the reference images used for AI generation.</p>

    <h2 id="users">2. Your responsibility as a user</h2>
    <ul>
        <li>You confirm that you own, or have permission to use, everything you upload or ask the AI to use.</li>
        <li>Do not ask the AI to copy a known character, logo, artwork or a real person’s face.</li>
        <li>Content created with AI can still copy someone else’s work. Check before you publish it.</li>
    </ul>

    <h2 id="notice">3. How to send a copyright notice</h2>
    <p>Write to our Grievance Officer at <!--email_off--><a href="mailto:{{ $officer['email'] }}?subject=Copyright%20notice">{{ $officer['email'] }}</a><!--/email_off--> with the subject “Copyright notice”. To be valid, your notice must include:</p>
    <div class="table"><table>
        <thead><tr><th>#</th><th>What to include</th></tr></thead>
        <tbody>
            <tr><td>1</td><td>A description of the work, with enough detail to identify it</td></tr>
            <tr><td>2</td><td>Proof that you own the copyright or are its exclusive licensee</td></tr>
            <tr><td>3</td><td>Why the content on Dhanode is an infringing copy, and why the use is not allowed under Section 52 or any other provision of the Copyright Act</td></tr>
            <tr><td>4</td><td>Where the content is: the account name, link or screenshot</td></tr>
            <tr><td>5</td><td>The name and address of the person you believe stored the content, if you know it</td></tr>
            <tr><td>6</td><td>A written promise that you will start court proceedings and send us the court order within 21 days</td></tr>
        </tbody>
    </table></div>
    <p>Your notice must be true. Sending a false notice can make you legally responsible.</p>

    <h2 id="after">4. What we do after a valid notice</h2>
    <div class="table"><table>
        <thead><tr><th>Step</th><th>Timeline</th></tr></thead>
        <tbody>
            <tr><td>We acknowledge your notice</td><td>Within 24 hours</td></tr>
            <tr><td>We block access to the content, and show a notice in its place explaining why</td><td>Within 36 hours</td></tr>
            <tr><td>We keep it blocked</td><td>For 21 days, or until a court order is received</td></tr>
            <tr><td>If no court order arrives in 21 days</td><td>We may restore the content. We are not required to act on a repeat notice about the same work at the same place.</td></tr>
            <tr><td>If a court order arrives</td><td>We follow the order</td></tr>
        </tbody>
    </table></div>
    <p>We tell the user whose content was blocked, so that they can respond.</p>

    <h2 id="blocked">5. If your content was blocked</h2>
    <p>If you believe your content was blocked by mistake, or that you have the right to use it, write to the Grievance Officer with your account details, the content, and proof of your right. We will share your reply with the person who complained. We will restore the content only as the law and any court order allow.</p>

    <h2 id="other-rights">6. Trademarks and other rights</h2>
    <p>For a trademark, privacy or impersonation complaint, write to the Grievance Officer with the details. We handle it under the IT Rules, 2021: we acknowledge within 24 hours and resolve within 15 days. We act on court orders and lawful government orders within the time the law sets.</p>

    <h2 id="repeat">7. Repeat infringers</h2>
    <p>We close the accounts of users who repeatedly upload or create infringing content.</p>

    <h2 id="contact">8. Contact</h2>
    @include('website._grievance-officer')
</x-website-page>
