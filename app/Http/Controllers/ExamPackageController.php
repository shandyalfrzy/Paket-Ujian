<?php

namespace App\Http\Controllers;

use App\Models\ExamPackage;
use App\Models\ExamQuestion;
use App\Services\MapelProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ExamPackageController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $request->user()->id;

        $recentPackages = ExamPackage::where('user_id', $userId)
            ->latest()
            ->take(5)
            ->get();

        $totalPackages = ExamPackage::where('user_id', $userId)->count();
        $activeCount = ExamPackage::where('user_id', $userId)
            ->whereIn('status', ['queued', 'processing', 'review_ready'])
            ->count();
        $completedCount = ExamPackage::where('user_id', $userId)
            ->where('status', 'completed')
            ->count();

        return Inertia::render('Dashboard', [
            'recentPackages' => $recentPackages,
            'stats' => [
                'total' => $totalPackages,
                'active' => $activeCount,
                'completed' => $completedCount,
            ],
        ]);
    }

    public function index(Request $request): Response
    {
        $query = ExamPackage::where('user_id', $request->user()->id);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('source_filename', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'title') {
            $query->orderBy('title');
        } else {
            $query->latest();
        }

        $packages = $query->paginate(10)->withQueryString();

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'filters' => [
                'search' => (string) $request->input('search', ''),
                'status' => (string) $request->input('status', 'all'),
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Packages/Create', [
            'mapelOptions' => MapelProfile::opsiUntukForm(),
            'mapelHitungWarning' => config('mapel.peringatan_hitung'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:100'],
            'version_count' => ['required', 'integer', 'in:2,3'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'title.required' => 'Judul paket ujian wajib diisi.',
            'version_count.in' => 'Jumlah versi paket harus 2 atau 3.',
            'pdf_file.required' => 'Berkas PDF bank soal wajib diunggah.',
            'pdf_file.mimes' => 'Format berkas harus berupa PDF.',
            'pdf_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $file = $request->file('pdf_file');
        $rawContent = file_get_contents($file->getRealPath());

        if ($rawContent === false || !str_starts_with($rawContent, '%PDF-')) {
            return back()->withErrors([
                'pdf_file' => 'Berkas tidak terbaca sebagai dokumen PDF yang valid.',
            ]);
        }

        $hasTextMarkers = str_contains($rawContent, '/Font')
            || str_contains($rawContent, 'BT')
            || str_contains($rawContent, '/Type /Page');

        if (!$hasTextMarkers) {
            return back()->withErrors([
                'pdf_file' => 'PDF tampak kosong atau tidak memiliki struktur halaman teks yang dapat diproses.',
            ]);
        }

        $storedPath = $file->store('packages/' . $request->user()->id, 'local');

        $package = ExamPackage::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'subject' => $validated['subject'] ?: null,
            'version_count' => (int) $validated['version_count'],
            'source_filename' => $file->getClientOriginalName(),
            'source_path' => $storedPath,
            'source_size' => $file->getSize() ?? 0,
            'status' => 'queued',
        ]);

        return redirect()->route('packages.show', $package);
    }

    public function show(Request $request, ExamPackage $package): Response
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $package->loadCount('questions');

        return Inertia::render('Packages/Process', [
            'examPackage' => $package,
        ]);
    }

    public function review(Request $request, ExamPackage $package): Response
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        $questions = $package->questions()->get();

        return Inertia::render('Packages/Review', [
            'examPackage' => $package,
            'questions' => $questions,
        ]);
    }

    public function reviewQuestion(Request $request, ExamPackage $package, ExamQuestion $question): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);
        abort_if($question->exam_package_id !== $package->id, 404);

        $validated = $request->validate([
            'review_status' => ['required', 'string', 'in:approved,rejected,pending'],
        ]);

        $question->update([
            'review_status' => $validated['review_status'],
        ]);

        return back();
    }

    public function cancel(Request $request, ExamPackage $package): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        if (in_array($package->status, ['queued', 'processing'], true)) {
            $package->update(['status' => 'cancelled']);
        }

        return back();
    }

    public function destroy(Request $request, ExamPackage $package): RedirectResponse
    {
        abort_if($package->user_id !== $request->user()->id, 403);

        if ($package->source_path && Storage::disk('local')->exists($package->source_path)) {
            Storage::disk('local')->delete($package->source_path);
        }

        $package->delete();

        return redirect()->route('packages.index');
    }
}
