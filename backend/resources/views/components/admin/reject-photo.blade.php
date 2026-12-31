@props(['photo'])
<form method="post" action="{{ route('admin.photos.reject', $photo) }}">@csrf
    <h2>Why reject this photo?</h2><p class="mb-3 text-soft">The profile is hidden until a new photo and face scan pass.</p>
    <select name="reason" aria-label="Reason">@foreach (['Face is not clear', 'Not a photo of this person', 'More than one person', 'Contains contact details', 'Unsuitable content'] as $reason)<option>{{ $reason }}</option>@endforeach</select>
    <div class="mt-4 flex justify-end gap-2"><button class="btn" type="button" data-close>Back</button><button class="btn btn-main" type="submit">Reject photo</button></div>
</form>
