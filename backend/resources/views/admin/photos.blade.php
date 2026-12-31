@use('App\Services\PhotoCheck')
<x-admin.layout title="Photo review">
    <x-slot:actions><nav class="tabs mb-0!" aria-label="Photos">
        <a href="{{ route('admin.photos.index') }}" @if (! $unfinished) aria-current="page" @endif>To review ({{ $counts['review'] }})</a>
        <a href="{{ route('admin.photos.index', ['show' => 'unfinished']) }}" @if ($unfinished) aria-current="page" @endif>No face scan yet ({{ $counts['unfinished'] }})</a>
    </nav></x-slot:actions>
    <div class="split">
        <div>
            @if ($photos->isEmpty())
                <section class="card xl:min-h-full"><x-admin.empty title="All caught up" icon="image">{{ $unfinished ? 'Everybody with a photo has scanned their face.' : 'Clear photos are approved by the photo check. Those it is not sure about wait here for you.' }}</x-admin.empty></section>
            @else
                <p class="mb-3 text-soft">{{ $unfinished ? 'These people added a photo but did not scan their face. You can wait for them, or decide yourself.' : 'Is it a clear photo of one adult, and the same person as on the live picture? Then approve.' }}</p>
                <div class="grid content-start grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-3">
                    @foreach ($photos as $photo)
                        @php
                            [$check, $face] = [PhotoCheck::from($photo->photo_check ?? ['verdict' => 'unchecked']), $photo->face_check ? PhotoCheck::from($photo->face_check) : null];
                            $hide = $check->verdict === 'unchecked' || in_array(\App\Enums\PhotoProblem::Nudity, $check->problems, true);
                            $match = $face?->scores['same'] ?? null;
                        @endphp
                        <article class="card flex flex-col overflow-hidden">
                            <div class="grid grid-cols-2 gap-px bg-line">
                                @foreach (array_filter(['Profile photo' => $photo->url(), 'Live picture' => $photo->selfie_path ? route('admin.photos.selfie', $photo) : null]) as $name => $src)
                                    <figure @class(['relative overflow-hidden bg-sunk', 'col-span-2' => ! $photo->selfie_path])>
                                        <img src="{{ $src }}" alt="{{ $name }} of {{ $photo->user->name }}" loading="lazy" @class(['w-full object-cover', 'aspect-square' => $photo->selfie_path, 'aspect-2/1' => ! $photo->selfie_path, 'blur-xl' => $hide && $loop->first])>
                                        @if ($hide && $loop->first)<button type="button" class="absolute inset-0 grid place-content-center justify-items-center gap-1 bg-black/35 font-semibold text-white" onclick="this.previousElementSibling.classList.remove('blur-xl'); this.remove()"><x-lucide-eye class="size-5" /> Show</button>@endif
                                        <figcaption class="absolute bottom-1.5 left-1.5 rounded-full bg-black/60 px-2 text-xs/5 text-white">{{ $name }}</figcaption>
                                    </figure>
                                @endforeach
                            </div>
                            <div class="flex flex-1 flex-col gap-2 p-3">
                                <div class="flex items-center gap-2"><a class="truncate" data-drawer href="{{ route('admin.users.show', $photo->user) }}"><b>{{ $photo->user->name }}</b></a><span class="text-soft">{{ $photo->user->profile?->age() }}</span>
                                    @if ($photo->user->isVerified())<span class="pill ml-auto">New photo</span>@endif</div>
                                <ul class="grid gap-1 text-[13px]">
                                    <li class="flex items-center justify-between gap-2"><span class="text-soft">Photo check</span><x-admin.check :check="$check" /></li>
                                    <li class="flex items-center justify-between gap-2"><span class="text-soft">Face scan</span>@if ($face)<x-admin.check :check="$face" />@else<span class="pill">Not done</span>@endif</li>
                                    @if ($match !== null)<li class="flex items-center justify-between gap-2"><span class="text-soft">Likeness of the faces</span><b class="tabular-nums" title="Below 0.30 it is somebody else, from 0.42 it is the same person">{{ number_format($match, 2) }}</b></li>@endif
                                </ul>
                                <div class="mt-auto flex gap-2 pt-1">
                                    <form class="flex-1" method="post" action="{{ route('admin.photos.approve', $photo) }}">@csrf <button class="btn btn-sm btn-main w-full justify-center"><x-lucide-check class="i" /> Approve</button></form>
                                    <button class="btn btn-sm btn-bad flex-1 justify-center" type="button" data-dialog="reject-{{ $photo->id }}">Reject</button>
                                </div>
                            </div>
                            <dialog id="reject-{{ $photo->id }}"><x-admin.reject-photo :photo="$photo" /></dialog>
                        </article>
                    @endforeach
                </div>
                {{ $photos->links() }}
            @endif
        </div>
        {{-- Loads by itself: the photos must not wait for the service. --}}
        <aside class="card max-xl:overflow-hidden aria-busy:opacity-60" aria-label="Photo check" data-panel="{{ route('admin.photos.safety') }}">
            <div role="status" aria-label="Loading the photo check" class="grid gap-3 p-3.5">
                <div class="bone h-6 w-32"></div><div class="bone h-14"></div>
                @for ($i = 0; $i < 2; $i++)<div class="grid grid-cols-3 gap-2">@for ($n = 0; $n < 3; $n++)<div class="bone h-14"></div>@endfor</div>@endfor
                <div class="bone h-24"></div><div class="bone h-36"></div>
            </div>
        </aside>
    </div>
</x-admin.layout>
