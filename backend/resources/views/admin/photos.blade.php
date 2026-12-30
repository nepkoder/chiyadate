<x-admin.layout title="Photo review">
    @if ($photos->isEmpty())
        <section class="card"><x-admin.empty title="All caught up" icon="image">New profile photos wait here until you approve them.</x-admin.empty></section>
    @else
        <p class="mb-3 text-soft">Approve clear photos of one adult. Reject other people's photos, contact details, and anything unsuitable.</p>
        <div class="grid content-start grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-3">
            @foreach ($photos as $photo)
                <article class="card overflow-hidden">
                    <img src="{{ $photo->url() }}" alt="Photo uploaded by {{ $photo->user->name }}" loading="lazy" class="aspect-square w-full bg-sunk object-cover">
                    <div class="grid gap-2 p-2.5">
                        <div><a href="{{ route('admin.users.show', $photo->user) }}"><b>{{ $photo->user->name }}</b></a><span class="text-soft">{{ $photo->user->profile ? ', '.$photo->user->profile->age() : '' }}</span></div>
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="post" action="{{ route('admin.photos.approve', $photo) }}">@csrf <button class="btn btn-sm btn-main">Approve</button></form>
                            <button class="btn btn-sm btn-bad" type="button" data-dialog="reject-{{ $photo->id }}">Reject</button>
                        </div>
                    </div>
                    <dialog id="reject-{{ $photo->id }}"><form method="post" action="{{ route('admin.photos.reject', $photo) }}">@csrf
                        <h2 class="mb-3">Why reject this photo?</h2>
                        <select name="reason" aria-label="Reason">@foreach (['Face is not clear', 'Not a photo of this person', 'More than one person', 'Contains contact details', 'Unsuitable content'] as $reason)<option>{{ $reason }}</option>@endforeach</select>
                        <div class="mt-4 flex justify-end gap-2"><button class="btn" type="button" data-close>Back</button><button class="btn btn-main" type="submit">Reject photo</button></div>
                    </form></dialog>
                </article>
            @endforeach
        </div>
        {{ $photos->links() }}
    @endif
</x-admin.layout>
