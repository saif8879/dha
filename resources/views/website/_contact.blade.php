<p>{{ config('company.name') }}<br>{{ config('company.address') }}<br>
Email: <!--email_off--><a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a><!--/email_off--><br>
Phone: <a href="tel:{{ str_replace(' ', '', config('company.phone')) }}">{{ config('company.phone') }}</a></p>
