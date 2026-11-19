<x-page-layout :title="$form->title" :links="[['label'=>$form->title]]">
<section class="container py-5">@if($preview??false)<div class="alert alert-info">Saved form preview. Submissions are disabled.</div>@endif
<h1>{{ $form->title }}</h1><p>{{ $form->public_description }}</p>
@include('forms.widget',['embedded'=>false,'preview'=>$preview??false])
</section>
</x-page-layout>
