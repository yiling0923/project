{{--
    Layout for the starter-kit settings pages (Profile, Security / 2FA). They use Flux components,
    so this loads Tailwind + Flux inside the mock's shell (see resources/css/app.css).
--}}
@php $home = auth()->user()->isClient() ? ['portal', 'Dashboard'] : ['overview', 'Overview']; @endphp
<x-pms.shell flux :title="'My profile'" current="profile">
    <x-slot:crumb><a class="link" href="{{ route($home[0]) }}">{{ $home[1] }}</a> / My Profile</x-slot:crumb>
    <section class="card pad">
        {{ $slot }}
    </section>
</x-pms.shell>
