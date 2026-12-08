@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => cms('contact_page.title'), 'subtitle' => cms('contact_page.subtitle'), 'eyebrow' => 'Contact'])

@php
    // label (lower-case) → Tabler brand icon
    $brand = ['facebook' => 'brand-facebook', 'twitter' => 'brand-x', 'x' => 'brand-x', 'instagram' => 'brand-instagram', 'linkedin' => 'brand-linkedin',
              'youtube' => 'brand-youtube', 'whatsapp' => 'brand-whatsapp', 'telegram' => 'brand-telegram', 'tiktok' => 'brand-tiktok',
              'github' => 'brand-github', 'pinterest' => 'brand-pinterest'];
    $privacy = e((string) cms('contact_page.privacy_note'));
    $privacyUrl = e((string) href(cms('footer.privacy_url')));
    $privacy = preg_replace('/Privacy Policy/', '<a href="' . $privacyUrl . '">Privacy Policy</a>', $privacy, 1);
    $img = cms('contact_page.image');
@endphp

<section class="wrap block" style="padding-top:70px">
    <div class="talk reveal">
        <div class="talk-form">
            <h2>{{ cms('contact_page.form_title') }}</h2>
            @if(cms('contact_page.form_intro'))<p class="talk-intro">{{ cms('contact_page.form_intro') }}</p>@endif

            @if(session('sent'))<div class="flash" role="status">{{ cms('contact_page.success') }}</div>@endif

            <form class="form" method="POST" action="{{ route('contact.send') }}" novalidate>
                @csrf
                <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="two">
                    <div><label for="first_name">First Name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required>@error('first_name')<div class="err">{{ $message }}</div>@enderror</div>
                    <div><label for="last_name">Last Name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name">@error('last_name')<div class="err">{{ $message }}</div>@enderror</div>
                </div>
                <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
                <div><label for="message">Message</label><textarea id="message" name="message" placeholder="Type something…" required>{{ old('message') }}</textarea>@error('message')<div class="err">{{ $message }}</div>@enderror</div>

                @if(cms('contact_page.consent_marketing'))
                    <label class="check"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))><span>{{ cms('contact_page.consent_marketing') }}</span></label>
                @endif
                <div>
                    <label class="check"><input type="checkbox" name="consent_data" value="1" @checked(old('consent_data')) required><span>{{ cms('contact_page.consent_data') }}<b class="req" aria-hidden="true">*</b></span></label>
                    @error('consent_data')<div class="err">{{ $message }}</div>@enderror
                </div>

                @if(trim($privacy) !== '')<p class="talk-privacy">{!! $privacy !!}</p>@endif
                <button class="btn-blue" type="submit">{{ cms('contact_page.button') }}</button>
            </form>
        </div>

        <aside class="talk-side">
            <div class="talk-img"><img src="{{ $img ? img($img) : asset('img/contact.svg') }}" alt="" width="700" height="540" loading="lazy"></div>

            <ul class="talk-list">
                @if(cms('contact.email'))
                <li><span class="ic" aria-hidden="true"><x-icon name="mail" /></span>
                    <div><b>Quick Contact</b><a href="mailto:{{ cms('contact.email') }}">Email: {{ cms('contact.email') }}</a></div></li>
                @endif
                @if(cms('contact.phone'))
                <li><span class="ic" aria-hidden="true"><x-icon name="phone" /></span>
                    <div><b>Phone Number</b><a href="tel:{{ preg_replace('/[^+\d]/', '', cms('contact.phone')) }}">{{ cms('contact.phone') }}</a></div></li>
                @endif
                @if(cms('contact.address'))
                <li><span class="ic" aria-hidden="true"><x-icon name="map-pin" /></span>
                    <div><b>Our studio</b><span>{{ cms('contact.address') }}</span></div></li>
                @endif
                @if(cms('contact.hours'))
                <li><span class="ic" aria-hidden="true"><x-icon name="clock" /></span>
                    <div><b>Opening hours</b><span>{{ cms('contact.hours') }}</span></div></li>
                @endif
            </ul>

            @if($socials->count())
            <div class="talk-follow">
                <h3>{{ cms('footer.follow_label') ? \Illuminate\Support\Str::title(mb_strtolower(cms('footer.follow_label'))) : 'Follow us' }}</h3>
                <div class="soc">
                    @foreach($socials as $m)
                        @php $key = strtolower($m->label); @endphp
                        <a href="{{ $m->url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $m->label }}">
                            @if(isset($brand[$key]))<x-icon :name="$brand[$key]" />@else{{ mb_strtoupper(mb_substr($m->label, 0, 1)) }}@endif
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        </aside>
    </div>
    @if(cms('contact_page.map'))<div class="map reveal">{!! cms('contact_page.map') !!}</div>@endif
</section>
<div class="page-end"></div>
@endsection
