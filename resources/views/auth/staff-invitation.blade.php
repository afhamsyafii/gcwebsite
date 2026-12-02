<x-guest-layout>
    <x-slot:title>{{ __('Staff invitation') }} | Gold-Cheers</x-slot:title>

<h1 class="text-xl font-semibold mb-3">Join the Gold-Cheers staff portal</h1><p class="text-sm text-gray-600 mb-4">Enter the invited email address and choose a password. Your administrator has already reviewed the account roles.</p>
<noscript><p>JavaScript is required to securely read the private invitation link. Enable it and reopen your email.</p></noscript>
<form method="post" action="{{ route('staff.invitation.accept',$invitation) }}" x-data="{ token: '', busy: false, errors: [], readToken() { const incoming=new URLSearchParams(location.hash.slice(1)).get('token'); if(incoming) { this.token=incoming; this.errors=[]; } history.replaceState(null,'',location.pathname); }, async accept(event) { this.busy=true; this.errors=[]; try { let response=await fetch(event.target.action,{method:'POST',headers:{'Accept':'application/json'},body:new FormData(event.target)}); let data=await response.json(); if(response.ok){ window.location.assign(data.redirect); } else { this.errors=Object.values(data.errors || {invitation:['Unable to accept this invitation. Reopen your email or ask your administrator.']}).flat(); } } catch(error) { this.errors=['Unable to connect. Please try again.']; } finally { this.busy=false; event.target.dispatchEvent(new Event('captcha:reset')); } } }" x-init="readToken()" @hashchange.window="readToken()" @submit.prevent="accept($event)">
@csrf <input type="hidden" name="invitation_token" x-model="token">
<div role="alert" class="text-red-600 text-sm mb-3"><template x-for="error in errors"><p x-text="error"></p></template></div>
<div class="mb-4"><x-input-label for="invitation-email" value="Invited email address"/><x-text-input id="invitation-email" name="email" type="email" class="block mt-1 w-full" required autocomplete="email"/></div>
<div class="mb-4"><x-input-label for="invitation-password" value="New password (at least 12 characters)"/><x-text-input id="invitation-password" name="password" type="password" class="block mt-1 w-full" required minlength="12" autocomplete="new-password"/></div>
<div class="mb-4"><x-input-label for="invitation-confirmation" value="Confirm password"/><x-text-input id="invitation-confirmation" name="password_confirmation" type="password" class="block mt-1 w-full" required minlength="12" autocomplete="new-password"/></div>
<x-security.recaptcha scope="staff_invitation" />
<x-primary-button x-bind:disabled="busy"><span x-show="!busy">Activate staff account</span><span x-show="busy" x-cloak>Activating…</span></x-primary-button>
<p class="text-xs text-gray-500 mt-4">Expired or replaced links cannot be reused. Tokens are never shown in administrator screens.</p>
</form></x-guest-layout>
