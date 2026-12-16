{{-- Text of the company's Cookie Policy, version 1.0 (config/legal.php). The consent banner is public/assets/website/consent.js. --}}
<x-website-page title="Cookie Policy" description="Which cookies the Dhanode website uses, why, and how you can control them." lede="Which cookies the Dhanode website uses, why, and how you can control them." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>Cookies that keep the site working are always on. The Meta Pixel, which measures our ads, runs only if you say yes. You can change your choice at any time from the Cookie preferences link in the website footer.</p>
    </div>

    <div class="simple">
        <strong>In simple words: we use only a few cookies, and ad tracking runs only if you allow it.</strong>
        <ul>
            <li>A cookie is a small file a website saves in your browser.</li>
            <li>We use cookies to keep you signed in, protect forms from attacks, remember your display setting and block bots.</li>
            <li>We use the Meta Pixel to measure our own ads, but only after you allow it.</li>
            <li>You can change your choice any time from Cookie preferences in the footer.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="what">1. What cookies are</h2>
    <p>A cookie is a small text file that a website stores in your browser so that it can remember something, such as the fact that you are signed in. Some cookies are set by us. Others are set by companies whose tools we use; these are called third-party cookies. Similar tools, such as pixels, work in the same way and are covered by this policy too.</p>

    <h2 id="list">2. Cookies we use</h2>
    <div class="table"><table>
        <thead><tr><th>Name</th><th>Set by</th><th>Type</th><th>What it does</th><th>How long</th></tr></thead>
        <tbody>
            <tr><td>Session cookie</td><td>Dhanode</td><td>Strictly necessary</td><td>Keeps you signed in while you use the web panel</td><td>Until you sign out or close the browser</td></tr>
            <tr><td>XSRF-TOKEN</td><td>Dhanode</td><td>Strictly necessary</td><td>Protects our forms from fake requests sent by other websites</td><td>Session</td></tr>
            <tr><td>appearance</td><td>Dhanode</td><td>Functional</td><td>Remembers your light or dark display setting</td><td>Up to 1 year</td></tr>
            <tr><td>Cloudflare security cookies (such as __cf_bm)</td><td>Cloudflare</td><td>Strictly necessary</td><td>Tells real visitors from bots and protects the site from attacks</td><td>Up to 30 minutes</td></tr>
            <tr><td>Meta Pixel (such as _fbp)</td><td>Meta</td><td>Advertising</td><td>Tells Meta that a page was visited or a demo was booked, so that we can measure and improve our ads</td><td>Up to 90 days</td></tr>
        </tbody>
    </table></div>
    <p>Our website also uses Cloudflare Web Analytics to count visits. It does not use cookies.</p>

    <h2 id="choices">3. Your choices</h2>
    <div class="table"><table>
        <thead><tr><th>Type</th><th>Your choice</th></tr></thead>
        <tbody>
            <tr><td>Strictly necessary</td><td>Always on. Without them you cannot sign in or submit forms safely.</td></tr>
            <tr><td>Functional</td><td>On by default. You can clear it in your browser; the site will simply forget your display setting.</td></tr>
            <tr><td>Advertising (Meta Pixel)</td><td>Off until you allow it. You can say yes or no in the cookie banner and change it later from Cookie preferences in the footer.</td></tr>
        </tbody>
    </table></div>
    <p><button type="button" class="btn-prefs" data-cookie-preferences>Change my cookie choice</button></p>
    <p>You can also block or delete cookies in your browser settings, and you can control ads from Meta in your Facebook ad settings. If you block strictly necessary cookies, parts of the site will not work.</p>

    <h2 id="app">4. The mobile app</h2>
    <p>The Dhanode mobile app does not use browser cookies. It keeps your sign-in on your phone in secure app storage, which is removed when you sign out or uninstall the app.</p>

    <h2 id="contact">5. Changes and contact</h2>
    <p>If we add or change a cookie, we update this page and the date at the top. Questions about cookies can go to our Grievance Officer:</p>
    @include('website._grievance-officer')
</x-website-page>
