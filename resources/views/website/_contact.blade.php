<p>{{ config('company.name') }}<br>{{ config('company.address') }}<br>
Email: <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a><br>
Phone: <a href="tel:{{ str_replace(' ', '', config('company.phone')) }}">{{ config('company.phone') }}</a></p>
