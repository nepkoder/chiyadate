<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogueItem;
use App\Models\GuffTopic;
use App\Models\Interest;
use App\Models\Tea;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** One screen for all the short lists the app offers. */
class CatalogueController extends Controller
{
    public function __construct(private readonly PhotoService $photos) {}

    /** list => [model, title, has description] */
    public const LISTS = [
        'teas' => [Tea::class, 'Teas', true],
        'topics' => [GuffTopic::class, 'Guff topics', true],
        'interests' => [Interest::class, 'Interests', false],
    ];

    /** list => where people meet it in the app */
    private const SHOWN_IN = [
        'teas' => 'Shown in Explore, and as the favourite Chiya on profiles', 'topics' => 'Shown in Explore, to help people start talking',
        'interests' => 'People pick these for their profile, and can filter by them',
    ];

    /** list => relations worth counting, and their column titles */
    private const USED_BY = [
        'teas' => ['favouriteOf', 'secondOf', 'triedBy'], 'topics' => [], 'interests' => ['users'],
    ];

    private const USED_LABELS = [
        'teas' => ['Favourite of', 'Second for', 'Want to try'], 'topics' => [], 'interests' => ['People'],
    ];

    public function index(Request $request, string $list): View
    {
        [$model, $title, $described] = $this->list($list);

        return view('admin.catalogue', [
            'list' => $list,
            'title' => $title,
            'described' => $described,
            'shownIn' => self::SHOWN_IN[$list],
            'items' => $model::query()->withCount(self::USED_BY[$list])->orderBy('sort_order')->orderBy('name')->get(),
            'counts' => array_combine(self::USED_BY[$list], self::USED_LABELS[$list]),
            'editing' => $request->integer('edit') ? $model::query()->find($request->integer('edit')) : null,
        ]);
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        [$model] = $this->list($list);

        return $this->save($request, $list, new $model);
    }

    public function update(Request $request, string $list, int $id): RedirectResponse
    {
        [$model] = $this->list($list);

        return $this->save($request, $list, $model::query()->findOrFail($id));
    }

    public function destroy(string $list, int $id): RedirectResponse
    {
        [$model] = $this->list($list);
        $item = $model::query()->findOrFail($id);
        $item->delete();
        if ($item instanceof Tea && $item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }

        return redirect()->route('admin.catalogue.index', $list)->with('done', 'Removed.');
    }

    private function save(Request $request, string $list, CatalogueItem $item): RedirectResponse
    {
        [, , $described] = $this->list($list);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique($item->getTable())->ignore($item->getKey())],
            'name_ne' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ] + ($described ? [
            'description' => ['nullable', 'string', 'max:160'],
            'description_ne' => ['nullable', 'string', 'max:160'],
        ] : []) + ($item instanceof Tea ? ['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']] : []));
        $item->fill(Arr::except($data, 'photo') + ['is_active' => $request->boolean('is_active')]);
        $old = $item instanceof Tea ? $item->photo_path : null;
        if ($item instanceof Tea && $request->hasFile('photo')) {
            $item->photo_path = $this->photos->store($request->file('photo'), 'teas', 1000);
        } elseif ($old && $request->boolean('remove_photo')) {
            $item->photo_path = null;
        }
        $item->save();
        if ($old && $old !== $item->photo_path) {
            Storage::disk('public')->delete($old);
        }

        return redirect()->route('admin.catalogue.index', $list)->with('done', "{$item->name} saved.");
    }

    /** @return array{0: class-string<CatalogueItem>, 1: string, 2: bool} */
    private function list(string $list): array
    {
        return self::LISTS[$list] ?? abort(404);
    }
}
