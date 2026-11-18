@props(['user', 'size' => 44])
@php($pixels = max(24,min(80,(int)$size)))
@if($user->file_path && preg_match('#^profile_images/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp)$#iD', $user->file_path))
<img src="{{ asset('storage/'.$user->file_path) }}" alt="Profile photo of {{ $user->name }}" class="rounded-circle" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy">
@else
<span class="rounded-circle bg-light text-primary d-inline-flex align-items-center justify-content-center border" style="width:{{ $pixels }}px;height:{{ $pixels }}px" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name ?? 'U',0,1)) }}</span>
@endif
