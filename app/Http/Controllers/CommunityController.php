<?php

namespace App\Http\Controllers;

use App\Models\Community;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function publicIndex(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:80'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
        ]);

        $searchTerm = trim($validated['q'] ?? '');
        $category = trim($validated['category'] ?? '');
        $kecamatan = trim($validated['kecamatan'] ?? '');

        $communities = Community::query()
            ->approved()
            ->with('creator')
            ->withCount(['articles' => fn (Builder $query) => $query->where('status', 'published')])
            ->when($category !== '', fn (Builder $query) => $query->where('category', $category))
            ->when($kecamatan !== '', fn (Builder $query) => $query->where('kecamatan', $kecamatan))
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm) {
                $like = '%'.$searchTerm.'%';
                $query->where(function (Builder $sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('short_description', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('kecamatan', 'like', $like);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $totalApproved = Community::approved()->count();
        $categories = collect(Community::CATEGORIES)
            ->merge(Community::approved()->distinct()->pluck('category'))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $districts = collect(config('kecamatan', []))
            ->merge(Community::approved()->whereNotNull('kecamatan')->distinct()->pluck('kecamatan'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return view('komunitas.index', compact(
            'communities',
            'searchTerm',
            'category',
            'kecamatan',
            'categories',
            'districts',
            'totalApproved',
        ));
    }

    public function show(Community $community): View
    {
        abort_unless($community->status === 'approved', 404);

        $community->load('creator');

        $communityArticles = $community->articles()
            ->where('status', 'published')
            ->withCount(['likes', 'comments'])
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate(6);

        return view('komunitas.show', compact('community', 'communityArticles'));
    }

    public function writerIndex(): View
    {
        $communities = Community::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $categories = Community::CATEGORIES;
        $districts = config('kecamatan', []);
        $notifikasiPenulis = collect();

        return view('penulis.komunitas', compact('communities', 'categories', 'districts', 'notifikasiPenulis'));
    }

    public function manageIndex(Request $request): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) {
            $status = 'all';
        }

        $search = trim((string) $request->query('search', ''));

        $communities = Community::query()
            ->with(['creator', 'reviewer'])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function (Builder $sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('kecamatan', 'like', $like);
                });
            })
            ->latest()
            ->get();

        $pendingCount = Community::where('status', 'pending')->count();
        $approvedCount = Community::where('status', 'approved')->count();
        $rejectedCount = Community::where('status', 'rejected')->count();
        $categories = Community::CATEGORIES;
        $districts = config('kecamatan', []);

        return view('admin.komunitas', compact(
            'communities',
            'status',
            'search',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'categories',
            'districts',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(Community::CATEGORIES)],
            'custom_category' => ['nullable', 'required_if:category,Lainnya', 'string', 'max:80'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'custom_kecamatan' => ['nullable', 'string', 'max:100'],
            'short_description' => ['required', 'string', 'max:280'],
            'description' => ['required', 'string', 'max:5000'],
            'contact_info' => ['nullable', 'string', 'max:150'],
            'external_link' => ['nullable', 'url:http,https', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $finalCategory = $validated['category'] === 'Lainnya'
            ? trim((string) ($validated['custom_category'] ?? ''))
            : $validated['category'];

        $finalKecamatan = null;
        if (($validated['kecamatan'] ?? '') === '__custom__') {
            $customKecamatan = trim((string) ($validated['custom_kecamatan'] ?? ''));
            $finalKecamatan = $customKecamatan !== '' ? $customKecamatan : 'Lintas Kecamatan / Umum';
        } elseif (! empty($validated['kecamatan'])) {
            $finalKecamatan = $validated['kecamatan'];
        }

        $baseSlug = Str::slug($validated['name']) ?: 'komunitas';
        $slug = $baseSlug;
        $suffix = 2;
        while (Community::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('communities', 'public');
        }

        $isStaff = in_array(auth()->user()->role, ['admin', 'editor'], true);

        Community::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'slug' => $slug,
            'category' => $finalCategory,
            'kecamatan' => $finalKecamatan,
            'short_description' => $validated['short_description'],
            'description' => $validated['description'],
            'logo_path' => $logoPath,
            'contact_info' => $validated['contact_info'] ?? null,
            'external_link' => $validated['external_link'] ?? null,
            'status' => $isStaff ? 'approved' : 'pending',
            'reviewed_by' => $isStaff ? auth()->id() : null,
            'reviewed_at' => $isStaff ? now() : null,
        ]);

        $message = $isStaff
            ? 'Komunitas berhasil ditambahkan dan langsung ditayangkan.'
            : 'Pengajuan komunitas berhasil dikirim dan sedang menunggu tinjauan Editor/Admin.';

        return back()->with('success', $message);
    }

    public function approve(Community $community): RedirectResponse
    {
        $community->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Komunitas \"{$community->name}\" berhasil disetujui dan ditayangkan.");
    }

    public function reject(Request $request, Community $community): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $community->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Pengajuan komunitas \"{$community->name}\" ditolak.");
    }

    public function destroy(Community $community): RedirectResponse
    {
        $user = auth()->user();
        $isStaff = in_array($user->role, ['admin', 'editor'], true);
        $isOwnerEditable = $community->user_id === $user->id && $community->status !== 'approved';

        abort_unless($isStaff || $isOwnerEditable, 403);

        if ($community->logo_path) {
            Storage::disk('public')->delete($community->logo_path);
        }

        $community->delete();

        return back()->with('success', 'Data komunitas berhasil dihapus.');
    }
}
